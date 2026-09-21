<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * 🟨 افتراض معتمد: حالة الحساب.
 * غير مذكورة صراحة في الوثيقة، لكنها ضرورية لضبط الحسابات (إيقاف/تفعيل/مراجعة).
 */
enum UserStatus: string
{
    case Active    = 'active';
    case Pending   = 'pending';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Active    => 'نشط',
            self::Pending   => 'قيد المراجعة',
            self::Suspended => 'موقوف',
        };
    }

 
    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
