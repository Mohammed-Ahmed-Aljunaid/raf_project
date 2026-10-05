<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * حالة الطلب.
 *
 * 🟩 من الوثيقة: الأقسام التي تصف سير عمل الطلب (من الإنشاء إلى التقييم).
 * الحالات تمثل المراحل التي يمر بها الطلب في النظام.
 */
enum OrderStatus: string
{
    case Pending = 'pending';           // في انتظار معالجة الصيدلية
    case Confirmed = 'confirmed';         // مؤكد من الصيدلية وجاهز للحجز
    case Processing = 'processing';         // يتم التحقق من قبل السائق وجاهز للتجميع
    case OutForDelivery = 'out_for_delivery';  // في طريق التسليم للعميل
    case Delivered = 'delivered';         // تم التسليم للعميل وجاهز للتقييم
    case Completed = 'completed';         // تم التقييم وإغلاق الطلب بنجاح
    case Cancelled = 'cancelled';         // ملغى من قبل العميل أو النظام
    case Failed = 'failed';            // فشل جزئي في التنفيذ (جزء من الطلب لم يُنفذ)
    case NeedsRestocking = 'needs_restocking';   // دواء نفد ويحتاج إعادة توفير (بند 45)

    /**
     * تسمية عربية (مناسبة للعرض في Admin Web).
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'في الانتظار',
            self::Confirmed => 'مؤكد',
            self::Processing => 'قيد المعالجة',
            self::OutForDelivery => 'في الطريق للتسليم',
            self::Delivered => 'تم التسليم',
            self::Completed => 'مكتمل',
            self::Cancelled => 'ملغى',
            self::Failed => 'فشل جزئي',
            self::NeedsRestocking => 'يحتاج إعادة توفير',
        };
    }

    /**
     * هل هذا الحالة نهائية (لا يمكن переход إلى حالة أخرى بعدها)؟
     */
    public function isFinal(): bool
    {
        return in_array($this, [
            self::Completed,
            self::Cancelled,
            self::Failed,
        ], true);
    }

    /**
     * هل يمكن إلغاء الطلب من هذه الحالة؟
     */
    public function canBeCancelled(): bool
    {
        return ! $this->isFinal() && ! in_array($this, [
            self::OutForDelivery,
            self::Delivered,
        ], true);
    }

    /**
     * كل القيم كنصوص (مفيد للـSeeder والـValidation).
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $status) => $status->value, self::cases());
    }
}
