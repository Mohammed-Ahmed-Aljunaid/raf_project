<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * حالات بند الدواء الفردي في الطلب لدعم التجزئة وإعادة التوفير.
 *
 * 🟩 من وثيقة SRA: القسم 6.6 والقسم 6.7 وبنود تجزئة الطلبات (FR-047, FR-059).
 */
enum OrderItemStatus: string implements HasLabel, HasColor, HasIcon
{
    case Pending = 'pending';                   // بانتظار تأكيد الحجز
    case Reserved = 'reserved';                 // محجوز ومؤكد بالصيدلية
    case Prepared = 'prepared';                 // تم تجهيزه وتغليفه بالصيدلية
    case PickedUp = 'picked_up';                 // تم فحصه واستلامه في عهدة السائق
    case Delivered = 'delivered';               // تم تسليمه للعميل بنجاح
    case NeedsRestocking = 'needs_restocking';   // تعذر توفيره ويحتاج إعادة توفير
    case Cancelled = 'cancelled';               // ملغى

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'بانتظار التأكيد',
            self::Reserved => 'محجوز بالصيدلية',
            self::Prepared => 'جاهز للاستلام',
            self::PickedUp => 'في عهدة السائق',
            self::Delivered => 'تم التسليم',
            self::NeedsRestocking => 'يحتاج إعادة توفير',
            self::Cancelled => 'ملغى',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Reserved => 'info',
            self::Prepared, self::PickedUp => 'primary',
            self::Delivered => 'success',
            self::NeedsRestocking => 'danger',
            self::Cancelled => 'gray',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Pending => 'heroicon-m-clock',
            self::Reserved => 'heroicon-m-bookmark',
            self::Prepared => 'heroicon-m-archive-box',
            self::PickedUp => 'heroicon-m-truck',
            self::Delivered => 'heroicon-m-check-badge',
            self::NeedsRestocking => 'heroicon-m-arrow-path-rounded-square',
            self::Cancelled => 'heroicon-m-x-circle',
        };
    }

    public function isInCustody(): bool
    {
        return $this === self::PickedUp;
    }

    public function isDelivered(): bool
    {
        return $this === self::Delivered;
    }

    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
