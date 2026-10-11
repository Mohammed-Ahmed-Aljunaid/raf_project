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
            self::Jeeb => 'جيب',
            self::Kuraimi => 'الكريمي',
            self::OneCash => 'ون كاش',
            self::Floosak => 'فلوسك',
            self::JawwalPay => 'جوالي',
            self::Cash => 'كاش',
            self::Other => 'أخرى',
        };
    }
}
