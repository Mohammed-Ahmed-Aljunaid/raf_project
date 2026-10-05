<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Wallet = 'wallet';
    case Insurance = 'insurance';

    /**
     * Get the method label for display.
     */
    public function label(): string
    {
        return match ($this) {
            self::Cash => __('Cash'),
            self::Wallet => __('Electronic Wallet'),
            self::Insurance => __('Insurance'),
        };
    }
}
