<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\Pharmacy;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Verify OTP for pharmacy registration or login.
 */
class VerifyPharmacyOtpAction
{
    /**
     * Handle the request.
     *
     * @param  string  $phone  The pharmacy phone number
     * @param  string  $otp  The OTP provided by the user
     * @return array<string, mixed>
     */
    public function execute(string $phone, string $otp): array
    {
        // Get the hashed OTP from cache (for new pharmacy) or from database (for existing)
        $hashedOtpFromCache = Cache::get("pharmacy_otp_{$phone}");

        // Find pharmacy by phone number
        $pharmacy = Pharmacy::where('phone', $phone)->first();

        $hashedOtpFromDb = $pharmacy?->otp_code_hash;

        // Determine which OTP to use: cache for new pharmacy (not yet in db), database for existing
        $hashedOtp = $hashedOtpFromCache ?? $hashedOtpFromDb;

        if (! $hashedOtp) {
            throw ValidationException::withMessages([
                'otp' => ['OTP has expired or was not sent.'],
            ]);
        }

        // Check if the provided OTP matches the hashed OTP
        if (! Hash::check($otp, $hashedOtp)) {
            throw ValidationException::withMessages([
                'otp' => ['Invalid OTP.'],
            ]);
        }

        // OTP is valid, now we can proceed
        if ($pharmacy) {
            // Existing pharmacy: clear the OTP hash and expiry (or set to null) after successful verification?
            // We'll clear the OTP fields to prevent reuse.
            $pharmacy->update([
                'phone_verified_at' => now(),
                'otp_code_hash' => null,
                'otp_expires_at' => null,
            ]);

            // Return the pharmacy and a success message
            return [
                'pharmacy' => $pharmacy,
                'message' => 'Phone verified successfully',
                'is_new' => false,
            ];
        } else {
            // New pharmacy: we don't have a pharmacy record yet, so we return that the phone is verified
            // and the user can proceed to register.
            // Clear the OTP from cache after verification to prevent reuse.
            Cache::forget("pharmacy_otp_{$phone}");

            return [
                'message' => 'Phone verified successfully',
                'is_new' => true,
            ];
        }
    }
}
