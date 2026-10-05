<?php

declare(strict_types=1);

namespace App\Enums;

enum WalletTransactionType: string
{
    case Deposit = 'deposit';
    case Withdrawal = 'withdrawal';
    case Payment = 'payment';
    case Refund = 'refund';

    /**
     * Get the type label for display.
     */
    public function label(): string
    {
        return match ($this) {
            self::Deposit => __('Deposit'),
            self::Withdrawal => __('Withdrawal'),
            self::Payment => __('Payment'),
            self::Refund => __('Refund'),
        };
    }
}
