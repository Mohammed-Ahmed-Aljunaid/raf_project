<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Normalizes Yemeni mobile phone numbers into unified +9677XXXXXXXX E.164 format.
 */
final class YemenPhone
{
    public static function normalize(?string $raw): string
    {
        $digits = preg_replace('/[^\d+]/', '', trim((string) $raw)) ?? '';

        if (str_starts_with($digits, '00967')) {
            return '+967'.substr($digits, 5);
        }

        if (str_starts_with($digits, '+967')) {
            return '+967'.ltrim(substr($digits, 4), '+');
        }

        if (str_starts_with($digits, '967') && strlen($digits) === 12) {
            return '+967'.substr($digits, 3);
        }

        if (str_starts_with($digits, '07') && strlen($digits) === 10) {
            return '+967'.substr($digits, 1);
        }

        if (preg_match('/^7\d{8}$/', $digits) === 1) {
            return '+967'.$digits;
        }

        return $digits;
    }
}

