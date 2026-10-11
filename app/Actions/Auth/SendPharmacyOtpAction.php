<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\Pharmacy;
use App\Services\OtpService;
use Illuminate\Support\Facades\Cache;

/**
 * Send OTP to pharmacy phone number for registration or login.
 */
class SendPharmacyOtpAction
{
    public function __construct(
        private readonly OtpService $otpService
    ) {}

    /**
     * Handle the request.
     *
     * @param  string  $phone  The pharmacy phone number
     * @return array<string, mixed>
     */
    public function execute(string $phone): array
    {
        $pharmacy = Pharmacy::query()->where('phone', $phone)->first();
        $otpData = $this->otpService->generate();

        if ($pharmacy) {
            $pharmacy->update([
                'otp_code_hash' => $otpData['hash'],
                'otp_expires_at' => $otpData['expiresAt'],
            ]);
        } else {
            // New pharmacy pre-registration: store hashed OTP in cache
            Cache::put("pharmacy_otp_{$phone}", $otpData['hash'], now()->addMinutes($this->otpService->getTtlMinutes()));
        }

        $result = [
            'message' => 'تم إرسال رمز التحقق بنجاح.',
        ];

        // Expose OTP in debug environment for testing
        if (config('app.debug')) {
            $result['otp'] = $otpData['otp'];
        }

        return $result;
    }
}
