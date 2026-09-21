<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\LoginAction;
use App\Actions\Auth\RegisterCustomerAction;
use App\Actions\Auth\VerifyOtpAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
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
            'user'           => new UserResource($result['user']),
            'otp_expires_at' => $result['user']->otp_expires_at?->toIso8601String(),
        ];

        // في بيئة التطوير (debug=true) نعيد OTP للمطور
        // في الإنتاج (debug=false) لن يظهر هنا (سيُرسل عبر SMS)
        if (config('app.debug')) {
            $data['dev_otp'] = $result['otp'];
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
            ['user' => new UserResource($user->fresh())],
            'تم التحقق من رقم الهاتف بنجاح. يمكنك الآن تسجيل الدخول.'
        );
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
            'user'  => new UserResource($user),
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
        // حذف التوكن الحالي فقط (وليس كل توكنات المستخدم)
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(null, 'تم تسجيل الخروج بنجاح.');
    }
}