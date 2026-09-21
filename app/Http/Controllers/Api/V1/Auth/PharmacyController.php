<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendPharmacyOtpRequest;
use App\Http\Requests\Auth\VerifyPharmacyOtpRequest;
use App\Actions\Auth\SendPharmacyOtpAction;
use App\Actions\Auth\VerifyPharmacyOtpAction;
use App\Http\Resources\PharmacyResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

/**
 * PharmacyController handles HTTP requests for pharmacy authentication.
 */
class PharmacyController extends Controller
{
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
            ];

            // If the phone is verified and it's a new pharmacy, we indicate that the user can proceed to register.
            if (isset($result['is_new']) && $result['is_new']) {
                $data['is_new'] = true;
            }

            // If the pharmacy exists (existing user), we return the pharmacy resource.
            if (isset($result['pharmacy'])) {
                $data['pharmacy'] = new PharmacyResource($result['pharmacy']);
            }

            // Return standardized success response
            return ApiResponse::success($data, $data['message'], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Return validation error response
            return ApiResponse::validationError($e->errors());
        }
    }
}