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
            self::Cash => 'نقداً عند الاستلام',
            self::Wallet => 'محفظة إلكترونية',
            self::Insurance => 'تأمين صحي',
        };
    }
}
