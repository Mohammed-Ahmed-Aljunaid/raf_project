<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * حالات مهمة التوصيل للسائق (قسم 13 من الوثيقة).
 */
enum DeliveryTaskStatus: string
{
    case Assigned = 'assigned';          // مسندة للسائق
    case PickupConfirmed = 'pickup_confirmed';  // تم تأكيد استلام الأدوية من الصيدلية
    case OutForDelivery = 'out_for_delivery';  // في الطريق للتسليم للعميل
    case Delivered = 'delivered';         // تم التسليم للعميل برمز OTP
    case ProblemReported = 'problem_reported';  // تم الإبلاغ عن مشكلة أثناء الفحص بالصيدلية (بند 53)
    case Cancelled = 'cancelled';         // ملغاة
    case Failed = 'failed';            // تعثرت المهمة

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
            self::ProblemReported => 'تم الإبلاغ عن مشكلة استلام',
            self::Cancelled => 'ملغاة',
            self::Failed => 'تعثرت المهمة',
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
     * جميع القيم كنصوص.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
