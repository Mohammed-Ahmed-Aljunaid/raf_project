<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * حالات مهمة التوصيل للسائق ونقل العهدة.
 *
 * 🟩 من وثيقة SRA: القسم 7.9 (Inspection Wizard & Custody) والبنود FR-052 إلى FR-058.
 */
enum DeliveryTaskStatus: string implements HasLabel, HasColor, HasIcon
{
    case Assigned = 'assigned';                 // مسندة للسائق
    case PickupConfirmed = 'pickup_confirmed'; // تم تأكيد استلام الأدوية من الصيدلية بالمصافحة
    case OutForDelivery = 'out_for_delivery'; // في الطريق للتسليم للعميل
    case Delivered = 'delivered';             // تم التسليم للعميل برمز OTP
    case ProblemReported = 'problem_reported'; // تم الإبلاغ عن مشكلة أثناء الفحص بالصيدلية
    case Cancelled = 'cancelled';             // ملغاة
    case Failed = 'failed';                   // تعثرت المهمة

    /**
     * التسمية العربية المعبرة.
     */
    public function label(): string
    {
        return match ($this) {
            self::Assigned => 'مسندة للسائق',
            self::PickupConfirmed => 'تم الاستلام من الصيدلية',
            self::OutForDelivery => 'في الطريق للعميل',
            self::Delivered => 'تم التسليم بنجاح',
            self::ProblemReported => 'مشكلة استلام بالصيدلية',
            self::Cancelled => 'ملغاة',
            self::Failed => 'تعثرت المهمة',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::Assigned => 'info',
            self::PickupConfirmed => 'primary',
            self::OutForDelivery => 'secondary',
            self::Delivered => 'success',
            self::ProblemReported => 'warning',
            self::Cancelled, self::Failed => 'danger',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Assigned => 'heroicon-m-user-plus',
            self::PickupConfirmed => 'heroicon-m-building-storefront',
            self::OutForDelivery => 'heroicon-m-truck',
            self::Delivered => 'heroicon-m-check-badge',
            self::ProblemReported => 'heroicon-m-exclamation-circle',
            self::Cancelled => 'heroicon-m-x-circle',
            self::Failed => 'heroicon-m-x-mark',
        };
    }

    /**
     * هل الحالة نهائية؟
     */
    public function isFinal(): bool
    {
        return in_array($this, [
            self::Delivered,
            self::Cancelled,
            self::Failed,
        ], true);
    }

    /**
     * التحقق من صحة انتقال حالة مهمة التوصيل وفق آلة الحالات.
     */
    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * قائمة الانتقالات الصالحة لمهمة التوصيل.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Assigned => [
                self::PickupConfirmed,
                self::ProblemReported,
                self::Cancelled,
                self::Failed,
            ],
            self::ProblemReported => [
                self::Assigned,
                self::PickupConfirmed,
                self::Cancelled,
                self::Failed,
            ],
            self::PickupConfirmed => [
                self::OutForDelivery,
                self::ProblemReported,
                self::Cancelled,
                self::Failed,
            ],
            self::OutForDelivery => [
                self::Delivered,
                self::Failed,
            ],
            self::Delivered, self::Cancelled, self::Failed => [],
        };
    }

    /**
     * جميع القيم كنصوص.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
