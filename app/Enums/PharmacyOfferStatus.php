<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * حالات عروض الأسعار المقدمة من الصيدليات للطلبات.
 *
 * 🟩 من وثيقة SRA: القسم 7.7 (FR-041 إلى FR-045) وتأكيد الحجز.
 */
enum PharmacyOfferStatus: string implements HasLabel, HasColor, HasIcon
{
    case Submitted = 'submitted';                   // تم تقديم العرض وبانتظار اختيار العميل
    case AcceptedFully = 'accepted_fully';         // تم قبول العرض بالكامل من العميل
    case AcceptedPartially = 'accepted_partially'; // تم قبول جزء من الأصناف (تجزئة الطلب)
    case Confirmed = 'confirmed';                   // مؤكد وجار التحضير
    case Preparing = 'preparing';                   // قيد التجهيز بالصيدلية
    case ReadyForPickup = 'ready_for_pickup';       // جاهز للتسليم للكابتن
    case Rejected = 'rejected';                     // رفضه العميل
    case Expired = 'expired';                       // انتهت مدة صلاحية العرض
    case Cancelled = 'cancelled';                   // سحبته الصيدلية أو ألغي الطلب

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'مقدم وبانتظار المراجعة',
            self::AcceptedFully => 'مقبول بالكامل',
            self::AcceptedPartially => 'مقبول جزئياً',
            self::Confirmed => 'مؤكد',
            self::Preparing => 'قيد التجهيز',
            self::ReadyForPickup => 'جاهز للاستلام والتسليم للكابتن',
            self::Rejected => 'مرفوض',
            self::Expired => 'منتهي الصلاحية',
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
            self::Submitted => 'info',
            self::AcceptedFully, self::AcceptedPartially, self::Confirmed, self::ReadyForPickup => 'success',
            self::Preparing => 'warning',
            self::Rejected, self::Cancelled => 'gray',
            self::Expired => 'danger',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Submitted => 'heroicon-m-paper-airplane',
            self::AcceptedFully, self::AcceptedPartially => 'heroicon-m-check-badge',
            self::Confirmed => 'heroicon-m-check-circle',
            self::Preparing => 'heroicon-m-cog-6-tooth',
            self::ReadyForPickup => 'heroicon-m-archive-box',
            self::Rejected => 'heroicon-m-hand-thumb-down',
            self::Expired => 'heroicon-m-clock',
            self::Cancelled => 'heroicon-m-x-mark',
        };
    }

    public function isAccepted(): bool
    {
        return in_array($this, [self::AcceptedFully, self::AcceptedPartially], true);
    }

    public function canBeAccepted(): bool
    {
        return $this === self::Submitted;
    }

    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
