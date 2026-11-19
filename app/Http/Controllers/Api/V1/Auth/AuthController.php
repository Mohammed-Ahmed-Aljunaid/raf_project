<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\LoginAction;
use App\Actions\Auth\RegisterCustomerAction;
use App\Actions\Auth\SendPharmacyOtpAction;
use App\Actions\Auth\VerifyOtpAction;
use App\Actions\Auth\VerifyPharmacyOtpAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\PharmacyResource;
use App\Http\Resources\UserResource;
use App\Jobs\SendOtpJob;
use App\Models\Pharmacy;
use App\Models\User;
use App\Services\AuthService;
use App\Services\OtpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controller لعمليات Auth.
 *
 * المسؤولية الوحيدة:
 * - استقبال الطلب
 * - تمريره للـ Action المناسب
 * - إرجاع ApiResponse
 *
 * لا يوجد أي منطق أعمال هنا (Clean Code)
 */
class AuthController extends Controller
{
    /**
     * تسجيل عميل جديد.
     *
     * POST /api/v1/auth/register
     */
    public function register(
        RegisterRequest $request,
        RegisterCustomerAction $action
    ): JsonResponse {
        $result = $action->execute($request->validated());

        $data = [
            'user' => new UserResource($result['user']),
            'otp_expires_at' => $result['user']->otp_expires_at?->toIso8601String(),
        ];

        // في بيئة التطوير (debug=true) نعيد OTP للمطور
        // في الإنتاج (debug=false) لن يظهر هنا (سيُرسل عبر SMS)
        if (config('app.debug')) {
            $data['dev_otp'] = $result['otp'];
        } else {
            // في الإنتاج، أرسل OTP عبر SMS بشكل غير متزامن
            SendOtpJob::dispatch($result['user']->id, $result['otp']);
        }

        return ApiResponse::success($data, 'تم إنشاء الحساب. أدخل رمز التحقق المُرسل لهاتفك.', 201);
    }

    /**
     * التحقق من OTP الموحد (يدعم كلاً من المستخدمين والصيدليات).
     *
     * POST /api/v1/auth/verify-otp
     */
    public function verifyOtp(
        VerifyOtpRequest $request,
        VerifyOtpAction $action,
        VerifyPharmacyOtpAction $pharmacyAction
    ): JsonResponse {
        $phone = $request->validated('phone');
        $otpCode = $request->validated('otp_code');

        // 1. فحص جدول المستخدمين أولاً (عميل، كابتن، إدارة)
        $user = User::query()->where('phone', $phone)->first();
        if ($user) {
            $action->execute($user, $otpCode);
            $token = $user->createToken('mobile-app')->plainTextToken;

            return ApiResponse::success(
                [
                    'token' => $token,
                    'user' => new UserResource($user->fresh()),
                ],
                'تم التحقق من رقم الهاتف بنجاح.'
            );
        }

        // 2. فحص جدول الصيدليات
        $pharmacy = Pharmacy::query()->where('phone', $phone)->first();
        if ($pharmacy) {
            $pharmacyAction->execute($phone, $otpCode);
            $token = $pharmacy->createToken('pharmacy-token')->plainTextToken;

            return ApiResponse::success(
                [
                    'token' => $token,
                    'user' => [
                        'id' => $pharmacy->id,
                        'name' => $pharmacy->name,
                        'phone' => $pharmacy->phone,
                        'role' => 'pharmacy',
                        'pharmacy_id' => $pharmacy->id,
                        'governorate' => $pharmacy->governorate,
                        'district' => $pharmacy->district,
                    ],
                    'pharmacy' => new PharmacyResource($pharmacy->fresh()),
                ],
                'تم التحقق من رقم هاتف الصيدلية بنجاح.'
            );
        }

        return ApiResponse::notFound('لم يتم العثور على حساب مرتبط بهذا الرقم.');
    }

    /**
     * إعادة إرسال رمز التحقق OTP (يدعم كلاً من المستخدمين والصيدليات).
     *
     * POST /api/v1/auth/resend-otp
     */
    public function resendOtp(
        Request $request,
        OtpService $otpService,
        SendPharmacyOtpAction $pharmacyOtpAction
    ): JsonResponse {
        $request->validate([
            'phone' => ['required', 'string'],
        ]);

        $phone = (string) $request->input('phone');

        // 1. فحص جدول المستخدمين
        $user = User::query()->where('phone', $phone)->first();
        if ($user) {
            $otpData = $otpService->generate();
            $user->update([
                'otp_code_hash' => $otpData['hash'],
                'otp_expires_at' => $otpData['expiresAt'],
            ]);

            $data = [
                'otp_expires_at' => $otpData['expiresAt']->toIso8601String(),
            ];

            if (config('app.debug')) {
                $data['dev_otp'] = $otpData['otp'];
                $data['otp'] = $otpData['otp'];
            } else {
                SendOtpJob::dispatch($user->id, $otpData['otp']);
            }

            return ApiResponse::success($data, 'تمت إعادة إرسال رمز التحقق بنجاح.');
        }

        // 2. فحص جدول الصيدليات
        $pharmacy = Pharmacy::query()->where('phone', $phone)->first();
        if ($pharmacy) {
            $result = $pharmacyOtpAction->execute($phone);
            $data = [
                'message' => $result['message'],
            ];

            if (isset($result['otp']) && config('app.debug')) {
                $data['dev_otp'] = $result['otp'];
                $data['otp'] = $result['otp'];
            }

            return ApiResponse::success($data, 'تمت إعادة إرسال رمز التحقق بنجاح.');
        }

        return ApiResponse::notFound('لم يتم العثور على حساب مرتبط بهذا الرقم.');
    }

    /**
     * إرسال رابط إعادة تعيين كلمة المرور.
     *
     * POST /api/v1/auth/forgot-password
     */
    public function forgotPassword(
        ForgotPasswordRequest $request,
        AuthService $authService
    ): JsonResponse {
        $email = $request->validated('email');
        $token = $authService->sendResetLink($email);

        // Always return success to prevent email enumeration
        // In a real implementation, we would send the token via email here
        // For API context, we just confirm that if the email exists, a reset link has been sent
        return ApiResponse::success(
            ['message' => 'إذا كان البريد الإلكتروني موجودًا، فقد تم إرسال رابط إعادة التعيين إليه.'],
            'تم معالجة الطلب.'
        );
    }

    /**
     * إعادة تعيين كلمة المرور.
     *
     * POST /api/v1/auth/reset-password
     */
    public function resetPassword(
        ResetPasswordRequest $request,
        AuthService $authService
    ): JsonResponse {
        $validated = $request->validated();
        $email = $validated['email'];
        $token = $validated['token'];
        $password = $validated['password'];

        $success = $authService->reset($email, $token, $password);

        if ($success) {
            return ApiResponse::success(
                ['message' => 'تم إعادة تعيين كلمة المرور بنجاح.'],
                'كلمة المرور تم تحديثها.'
            );
        } else {
            // Return invalid token error
            return ApiResponse::validationError([
                'token' => ['الرمز غير صالح أو منتهي الصلاحية.'],
            ]);
        }
    }

    /**
     * تسجيل الدخول.
     *
     * POST /api/v1/auth/login
     */
    public function login(
        LoginRequest $request,
        LoginAction $action
    ): JsonResponse {
        $result = $action->execute(
            $request->validated('phone'),
            $request->validated('password')
        );

        if ($result instanceof \App\Models\Pharmacy) {
            $token = $result->createToken('pharmacy-token')->plainTextToken;

            return ApiResponse::success([
                'token' => $token,
                'user' => [
                    'id' => $result->id,
                    'name' => $result->name,
                    'phone' => $result->phone,
                    'role' => 'pharmacy',
                    'pharmacy_id' => $result->id,
                    'governorate' => $result->governorate,
                    'district' => $result->district,
                ],
                'pharmacy' => new \App\Http\Resources\PharmacyResource($result),
            ], 'تم تسجيل الدخول بنجاح.');
        }

        $user = $result;
        // إنشاء Token من Sanctum
        $token = $user->createToken('mobile-app')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => new UserResource($user),
        ], 'تم تسجيل الدخول بنجاح.');
    }

    /**
     * تسجيل الخروج.
     *
     * POST /api/v1/auth/logout
     * يتطلب: Authorization: Bearer {token}
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            $user->currentAccessToken()?->delete();
        }

        auth()->forgetGuards();

        return ApiResponse::success(null, 'تم الخروج بنجاح.');
    }
}
