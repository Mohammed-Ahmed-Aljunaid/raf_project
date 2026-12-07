<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\RegisterPharmacyAction;
use App\Actions\Auth\SendPharmacyOtpAction;
use App\Actions\Auth\VerifyPharmacyOtpAction;
use App\Enums\PharmacyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterPharmacyRequest;
use App\Http\Requests\Auth\SendPharmacyOtpRequest;
use App\Http\Requests\Auth\VerifyPharmacyOtpRequest;
use App\Http\Resources\PharmacyResource;
use App\Models\Pharmacy;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * PharmacyController handles HTTP requests for pharmacy authentication.
 */
class PharmacyController extends Controller
{
    /**
     * Register a new pharmacy.
     *
     * POST /api/v1/auth/pharmacy/register
     */
    public function register(
        RegisterPharmacyRequest $request,
        RegisterPharmacyAction $action
    ): JsonResponse {
        $result = $action->execute($request->validated());

        $data = [
            'pharmacy' => new PharmacyResource($result['pharmacy']),
            'message' => 'تم تسجيل الصيدلية بنجاح، يرجى تفعيل الحساب برمز OTP.',
        ];

        if (config('app.debug')) {
            $data['otp'] = $result['otp'];
            $data['dev_otp'] = $result['otp'];
        }

        return ApiResponse::success($data, 'تم إنشاء حساب الصيدلية بنجاح.', 201);
    }

    /**
     * Login for pharmacy.
     *
     * POST /api/v1/auth/pharmacy/login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $pharmacy = Pharmacy::where('phone', $request->input('phone'))->first();

        if (! $pharmacy || ! Hash::check($request->input('password'), $pharmacy->password)) {
            throw ValidationException::withMessages([
                'phone' => ['بيانات الاعتماد المدخلة غير صحيحة.'],
            ]);
        }

        if (! $pharmacy->isPhoneVerified()) {
            throw ValidationException::withMessages([
                'phone' => ['يرجى تأكيد رقم الهاتف أولاً.'],
            ]);
        }

        if ($pharmacy->status === PharmacyStatus::Suspended) {
            throw ValidationException::withMessages([
                'phone' => ['تم إيقاف حساب الصيدلية، يرجى مراجعة إدارة المنصة.'],
            ]);
        }

        if ($pharmacy->status === PharmacyStatus::Rejected) {
            throw ValidationException::withMessages([
                'phone' => ['تم رفض ترخيص الصيدلية: ' . ($pharmacy->rejection_reason ?: 'يرجى مراجعة إدارة المنصة.')],
            ]);
        }

        $token = $pharmacy->createToken('pharmacy-token')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'pharmacy' => new PharmacyResource($pharmacy),
        ], 'تم تسجيل الدخول بنجاح.');
    }

    /**
     * Send OTP to pharmacy phone number.
     *
     * POST /api/v1/auth/pharmacy/send-otp
     */
    public function sendOtp(
        SendPharmacyOtpRequest $request,
        SendPharmacyOtpAction $action
    ): JsonResponse {
        // Execute the action to send OTP
        $result = $action->execute($request->input('phone'));

        // Prepare response payload
        $data = [
            'message' => $result['message'],
        ];

        // Expose OTP in debug environment for testing
        if (isset($result['otp']) && config('app.debug')) {
            $data['otp'] = $result['otp'];
        }

        // Return standardized success response
        return ApiResponse::success($data, $data['message'], 200);
    }

    /**
     * Verify OTP for pharmacy phone number.
     *
     * POST /api/v1/auth/pharmacy/verify-otp
     */
    public function verifyOtp(
        VerifyPharmacyOtpRequest $request,
        VerifyPharmacyOtpAction $action
    ): JsonResponse {
        try {
            // Execute the action to verify OTP
            $result = $action->execute(
                $request->input('phone'),
                $request->input('otp')
            );

            // Prepare response payload
            $data = [
                'message' => $result['message'],
                'is_new' => (bool) ($result['is_new'] ?? false),
            ];

            // If the pharmacy exists (existing user), we return the pharmacy resource.
            if (isset($result['pharmacy'])) {
                $data['pharmacy'] = new PharmacyResource($result['pharmacy']);
            }

            // Return standardized success response
            return ApiResponse::success($data, $data['message'], 200);
        } catch (ValidationException $e) {
            // Return validation error response
            return ApiResponse::validationError($e->errors());
        }
    }
}
