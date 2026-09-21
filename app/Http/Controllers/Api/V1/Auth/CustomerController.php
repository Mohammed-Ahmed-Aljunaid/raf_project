<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterCustomerRequest;
use App\Http\Requests\Auth\VerifyCustomerOtpRequest;
use App\Actions\Auth\RegisterCustomerAction;
use App\Actions\Auth\VerifyCustomerOtpAction;
use App\Http\Resources\CustomerResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CustomerController handles HTTP requests for customer registration and verification.
 * It is thin: delegates to Action and returns responses via Resource.
 */
class CustomerController extends Controller
{
    /**
     * Register a new customer.
     *
     * POST /api/v1/auth/customer/register
     */
    public function register(
        RegisterCustomerRequest $request,
        RegisterCustomerAction $action
    ): JsonResponse
    {
        // Action returns array with user and plain OTP
        $result = $action->execute($request->validated());

        // Prepare response data
        $data = [
            'customer'           => new CustomerResource($result['user']),
            'otp_expires_at'     => $result['user']->otp_expires_at?->toIso8601String(),
        ];

        // In debug mode, return OTP for developer convenience (never in production!)
        if (config('app.debug')) {
            $data['dev_otp'] = $result['otp'];
        }

        // Use ApiResponse for consistent structure: {success, data, message, code}
        return ApiResponse::success(
            $data,
            'تم إنشاء الحساب. أدخل رمز التحقق المُرسل لهاتفك.',
            201
        );
    }

    /**
     * Verify OTP for customer registration.
     *
     * POST /api/v1/auth/customer/verify-otp
     */
    public function verifyOtp(
        VerifyCustomerOtpRequest $request,
        VerifyCustomerOtpAction $action
    ): JsonResponse
    {
        // Find customer by phone number
        $user = \App\Models\User::query()
            ->where('phone', $request->validated('phone'))
            ->where('role', 'customer') // Ensure we only verify customers
            ->firstOrFail();

        // Execute verification action
        $action->execute($user, $request->validated('otp_code'));

        return ApiResponse::success(
            ['customer' => new CustomerResource($user->fresh())],
            'تم التحقق من رقم الهاتف بنجاح. يمكنك الآن تسجيل الدخول.'
        );
    }
}