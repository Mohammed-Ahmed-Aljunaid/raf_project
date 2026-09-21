<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\Pharmacy;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;

/**
 * Send OTP to pharmacy phone number for registration or login.
 */
class SendPharmacyOtpAction
{
    /**
     * Handle the request.
     *
     * @param  string  $phone The pharmacy phone number
     * @return array<string, mixed>
     */
    public function execute(string $phone): array
    {
        // Find pharmacy by phone number
        $pharmacy = Pharmacy::where('phone', $phone)->first();

        // Generate a 6-digit OTP
        $otp = Str::random(6);

        // Hash the OTP for storage
        $hashedOtp = Hash::make($otp);

        // Determine if pharmacy exists (for registration) or not (for login)
        $isNewPharmacy = !$pharmacy;

        if ($isNewPharmacy) {
            // For new pharmacy, we create a temporary record? Or we just store the OTP in cache?
            // We'll use cache for OTP storage for both new and existing pharmacies.
            // We'll store the phone number and hashed OTP in cache for 10 minutes.
            Cache::put("pharmacy_otp_{$phone}", $hashedOtp, 600); // 10 minutes
        } else {
            // For existing pharmacy, update the OTP hash and expiry in the database
            $pharmacy->update([
                'otp_code_hash' => $hashedOtp,
                'otp_expires_at' => now()->addMinutes(10),
            ]);
        }

        // In a real implementation, we would send the OTP via SMS gateway here.
        // For this implementation, we return the OTP in debug mode for testing.
        $result = [
            'message' => 'OTP sent successfully',
        ];

        // Expose OTP in debug environment for testing
        if (config('app.debug')) {
            $result['otp'] = $otp;
        }

        return $result;
    }
}