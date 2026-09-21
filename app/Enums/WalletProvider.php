<?php

declare(strict_types=1);

namespace App\Enums;

enum WalletProvider: string
{
    case Jeeb = 'jeeb';
    case Kuraimi = 'kuraimi';
    case OneCash = 'one_cash';
    case Floosak = 'floosak';
    case JawwalPay = 'jawwal_pay';
    case Cash = 'cash';
    case Other = 'other';

    /**
     * Get the provider label for display.
     */
    public function label(): string
    {
        return match ($this) {
            self::Jeeb => __(' جيب'),
            self::Kuraimi => __('الكريمي '),
            self::OneCash => __('ون كاش'),
            self::Floosak => __('فلوسك'),
            self::JawwalPay => __('جوالي'),
            self::Cash => __('كاش'),
            self::Other => __('أخرى'),
        };
    }
}
