<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Normalizes localhost / 127.0.0.1 asset URLs to the incoming request host
 * so physical mobile devices on a LAN can load media reliably.
 */
final class AssetUrl
{
    public static function normalize(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        if (function_exists('request') && request()) {
            $schemeHost = request()->getSchemeAndHttpHost();
            if ($schemeHost !== '') {
                if (str_starts_with($trimmed, '/')) {
                    return $schemeHost.$trimmed;
                }

                $trimmed = preg_replace('#^https?://(127\.0\.0\.1|localhost)(:\d+)?#i', $schemeHost, $trimmed) ?? $trimmed;
            }
        }

        return $trimmed;
    }
}

