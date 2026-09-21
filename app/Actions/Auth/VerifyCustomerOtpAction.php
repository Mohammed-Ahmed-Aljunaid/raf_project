<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Verify OTP for customer registration.
 * Reuses the same logic as VerifyOtpAction but ensures we are acting on a customer.
 */
final class VerifyCustomerOtpAction
{
    public function __construct(
        private readonly OtpService $otpService
    ) {}

    public function execute(User $user, string $otp): void
    {
        // Convert to Carbon for strict type checking
        $expiresAt = $user->otp_expires_at ? Carbon::parse($user->otp_expires_at) : null;

        if ($this->otpService->isExpired($expiresAt)) {
            throw ValidationException::withMessages([
                'otp_code' => ['رمز التحقق منتهي الصلاحية.'],
            ]);
        }

        if (! $this->otpService->matches($otp, $user->otp_code_hash)) {
            throw ValidationException::withMessages([
                'otp_code' => ['رمز التحقق غير صحيح.'],
            ]);
        }

        $user->forceFill([
            'phone_verified_at' => now(),
            'otp_code_hash'     => null,
            'otp_expires_at'    => null,
            'status'            => UserStatus::Active->value,
        ])->save();
    }
}