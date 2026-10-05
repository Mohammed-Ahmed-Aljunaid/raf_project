<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\LoginAction;
use App\Actions\Auth\RegisterCustomerAction;
use App\Actions\Auth\VerifyOtpAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Jobs\SendOtpJob;
use App\Models\User;
use App\Services\AuthService;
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
            'customer' => new UserResource($result['user']),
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
     * التحقق من OTP.
     *
     * POST /api/v1/auth/verify-otp
     */
    public function verifyOtp(
        VerifyOtpRequest $request,
        VerifyOtpAction $action
    ): JsonResponse {
        $user = User::query()
            ->where('phone', $request->validated('phone'))
            ->firstOrFail();

        $action->execute($user, $request->validated('otp_code'));

        return ApiResponse::success(
            [
                'user' => new UserResource($user->fresh()),
                'customer' => new UserResource($user->fresh()),
            ],
            'تم التحقق من رقم الهاتف بنجاح. يمكنك الآن تسجيل الدخول.'
        );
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
        $user = $action->execute(
            $request->validated('phone'),
            $request->validated('password')
        );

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
