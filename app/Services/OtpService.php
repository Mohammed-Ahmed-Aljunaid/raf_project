<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Service for OTP generation and verification.
 * Single responsibility: OTP lifecycle.
 */
final class OtpService
{
    // Constants are private, immutable, and self-documenting
    private const OTP_LENGTH = 6;
    private const OTP_TTL_MINUTES = 5;

    /**
     * Generate a new OTP.
     * Returns plain OTP, its hash, and expiration timestamp.
     *
     * @return array{otp: string, hash: string, expiresAt: Carbon}
     */
    public function generate(): array
    {
        $otp = $this->randomDigits(self::OTP_LENGTH);

        return [
            'otp'       => $otp,                                     // For SMS/dev
            'hash'      => Hash::make($otp),                         // bcrypt hash for storage
            'expiresAt' => now()->addMinutes(self::OTP_TTL_MINUTES), // Expiration time
        ];
    }

    /**
     * Check if OTP has expired.
     */
    public function isExpired(?Carbon $expiresAt): bool
    {
        return $expiresAt === null || now()->greaterThan($expiresAt);
    }

    /**
     * Verify plain OTP against stored hash.
     */
    public function matches(string $otp, ?string $hash): bool
    {
        return $hash !== null && Hash::check($otp, $hash);
    }

    /**
     * Generate cryptographically secure random digits.
     * Why random_int()? It's resistant to prediction.
     */
    private function randomDigits(int $length): string
    {
        $digits = '';
        for ($i = 0; $i < $length; $i++) {
            $digits .= (string) random_int(0, 9);
        }
        return $digits;
    }
}
