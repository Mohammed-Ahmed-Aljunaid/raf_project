<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * حالات توفر الصنف في عرض الصيدلية.
 *
 * 🟩 من وثيقة SRA: القسم 7.7 (بند FR-042) وقواعد الشفافية الإلزامية للبدائل (BR-006).
 */
enum OfferItemAvailability: string implements HasLabel, HasColor, HasIcon
{
    case Available = 'available';       // متوفر كما هو المطلوب
    case Partial = 'partial';           // متوفر جزئياً بالكمية
    case Alternative = 'alternative';   // غير متوفر الأصلي ولكن يوجد بديل مقترح
    case Unavailable = 'unavailable';   // غير متوفر بالصيدلية

    public function label(): string
    {
        return match ($this) {
            self::Available => 'متوفر بالكامل',
            self::Partial => 'متوفر جزئياً',
            self::Alternative => 'بديل مقترح',
            self::Unavailable => 'غير متوفر',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::Available => 'success',
            self::Partial => 'warning',
            self::Alternative => 'info',
            self::Unavailable => 'danger',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Available => 'heroicon-m-check-circle',
            self::Partial => 'heroicon-m-adjustments-horizontal',
            self::Alternative => 'heroicon-m-arrows-right-left',
            self::Unavailable => 'heroicon-m-x-circle',
        };
    }

    public function isAvailable(): bool
    {
        return in_array($this, [self::Available, self::Partial, self::Alternative], true);
    }

    public function isAlternative(): bool
    {
        return $this === self::Alternative;
    }

    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
