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
use App\Support\YemenPhone;
use Carbon\Carbon;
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

    private function findActorByPhone(string $phone): User|Pharmacy|null
    {
        $variants = LoginAction::generatePhoneVariants(YemenPhone::normalize($phone));

        return User::query()->whereIn('phone', $variants)->first()
            ?? Pharmacy::query()->whereIn('phone', $variants)->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPharmacyAuthPayload(Pharmacy $pharmacy, ?string $token = null): array
    {
        $payload = [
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
        ];

        if ($token !== null) {
            $payload = ['token' => $token] + $payload;
        }

        return $payload;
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
        $actor = $this->findActorByPhone($phone);

        if ($actor instanceof User) {
            $action->execute($actor, $otpCode);
            $token = $actor->createToken('mobile-app')->plainTextToken;

            return ApiResponse::success(
                [
                    'token' => $token,
                    'user' => new UserResource($actor->fresh()),
                ],
                'تم التحقق من رقم الهاتف بنجاح.'
            );
        }

        if ($actor instanceof Pharmacy) {
            $pharmacyAction->execute($actor->phone, $otpCode);
            $token = $actor->createToken('pharmacy-token')->plainTextToken;

            return ApiResponse::success(
                $this->formatPharmacyAuthPayload($actor, $token),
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

        $phone = YemenPhone::normalize((string) $request->input('phone'));
        $actor = $this->findActorByPhone($phone);

        if ($actor instanceof User) {
            $otpData = $otpService->generate();
            $actor->update([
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
                SendOtpJob::dispatch($actor->id, $otpData['otp']);
            }

            return ApiResponse::success($data, 'تمت إعادة إرسال رمز التحقق بنجاح.');
        }

        if ($actor instanceof Pharmacy) {
            $result = $pharmacyOtpAction->execute($actor->phone);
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
     * إرسال رابط أو رمز استعادة كلمة المرور (عبر البريد الإلكتروني أو رمز OTP للهاتف).
     *
     * POST /api/v1/auth/forgot-password
     */
    public function forgotPassword(
        ForgotPasswordRequest $request,
        AuthService $authService,
        OtpService $otpService
    ): JsonResponse {
        if ($request->filled('phone')) {
            $actor = $this->findActorByPhone((string) $request->validated('phone'));
            $data = [
                'message' => 'إذا كان الرقم مسجلاً لدينا، فقد تم إرسال رمز التحقق لاستعادة كلمة المرور.',
            ];

            if ($actor !== null) {
                $otpData = $otpService->generate();
                $actor->forceFill([
                    'otp_code_hash' => $otpData['hash'],
                    'otp_expires_at' => $otpData['expiresAt'],
                ])->save();

                if ($actor instanceof User && ! config('app.debug')) {
                    SendOtpJob::dispatch($actor->id, $otpData['otp']);
                }

                if (config('app.debug')) {
                    $data['dev_otp'] = $otpData['otp'];
                }
            }

            return ApiResponse::success($data, 'تم إرسال رمز استعادة كلمة المرور بنجاح.');
        }

        $email = (string) $request->validated('email');
        $authService->sendResetLink($email);

        return ApiResponse::success(
            ['message' => 'إذا كان البريد الإلكتروني موجودًا، فقد تم إرسال رابط إعادة التعيين إليه.'],
            'تم معالجة الطلب.'
        );
    }

    /**
     * إعادة تعيين كلمة المرور عبر البريد الإلكتروني أو رقم الهاتف + رمز OTP.
     *
     * POST /api/v1/auth/reset-password
     */
    public function resetPassword(
        ResetPasswordRequest $request,
        AuthService $authService,
        OtpService $otpService
    ): JsonResponse {
        $validated = $request->validated();

        if ($request->filled('phone')) {
            $actor = $this->findActorByPhone((string) $validated['phone']);
            $otp = (string) $validated['otp'];
            $expiresAt = $actor?->otp_expires_at ? Carbon::parse($actor->otp_expires_at) : null;

            if (! $actor || ! $otpService->isValid($otp, $actor->otp_code_hash, $expiresAt)) {
                return ApiResponse::validationError([
                    'otp' => ['رمز التحقق غير صحيح أو منتهي الصلاحية.'],
                ]);
            }

            $actor->forceFill([
                'password' => $validated['password'],
                'otp_code_hash' => null,
                'otp_expires_at' => null,
                'phone_verified_at' => $actor->phone_verified_at ?? now(),
            ])->save();

            $actor->tokens()->delete();

            return ApiResponse::success(
                ['message' => 'تم إعادة تعيين كلمة المرور بنجاح.'],
                'تم تحديث كلمة المرور بنجاح.'
            );
        }

        $email = (string) $validated['email'];
        $token = (string) $validated['token'];
        $password = (string) $validated['password'];

        if ($authService->reset($email, $token, $password)) {
            $user = User::query()->where('email', $email)->first();
            $user?->tokens()->delete();

            return ApiResponse::success(
                ['message' => 'تم إعادة تعيين كلمة المرور بنجاح.'],
                'كلمة المرور تم تحديثها.'
            );
        }

        return ApiResponse::validationError([
            'token' => ['الرمز غير صالح أو منتهي الصلاحية.'],
        ]);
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

        if ($result instanceof Pharmacy) {
            $token = $result->createToken('pharmacy-token')->plainTextToken;

            return ApiResponse::success(
                $this->formatPharmacyAuthPayload($result, $token),
                'تم تسجيل الدخول بنجاح.'
            );
        }

        $user = $result;
        $token = $user->createToken('mobile-app')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'user' => new UserResource($user),
        ], 'تم تسجيل الدخول بنجاح.');
    }

    /**
     * جلب بيانات الحساب المسجل حالياً (يدعم العميل والكابتن والصيدلية والإدارة).
     *
     * GET /api/v1/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        $actor = $request->user();

        if ($actor instanceof Pharmacy) {
            return ApiResponse::success(
                $this->formatPharmacyAuthPayload($actor),
                'تم جلب بيانات الصيدلية بنجاح.'
            );
        }

        if ($actor instanceof User) {
            return ApiResponse::success([
                'user' => new UserResource($actor->fresh()),
            ], 'تم جلب بيانات الحساب بنجاح.');
        }

        return ApiResponse::unauthorized('المستخدم غير مصرح له بالوصول.');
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
