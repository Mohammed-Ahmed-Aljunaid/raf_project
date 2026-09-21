<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * حالة الدفع.
 *
 * 🟩 من الوثيقة: القسم الذي يصف عملية الدفع بعد التسليم (البند ٣٦).
 * يحدد ما إذا كان الدفع قد تم، وما إذا كان هناك استرجاع وما إلى ذلك.
 */
enum PaymentStatus: string
{
    case Pending          = 'pending';           // في انتظار الدفع (بعد تأكيد التسليم)
    case Paid             = 'paid';              // تم الدفع بنجاح
    case PartiallyPaid    = 'partially_paid';    // تم دفع جزء من المبلغ (مثلاً تغطية تأمينية جزئية)
    case Refunded         = 'refunded';          // تم استرجاع المبلغ بالكامل
    case PartiallyRefunded= 'partially_refunded'; // تم استرجاع جزء من المبلغ
    case Failed           = 'failed';            // فشل في معالجة الدفع

    /**
     * تسمية عربية (مناسبة للعرض في Admin Web).
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending          => 'في الانتظار',
            self::Paid             => 'مدفوع',
            self::PartiallyPaid    => 'مدفوع جزئياً',
            self::Refunded         => 'مسترجع بالكامل',
            self::PartiallyRefunded=> 'مسترجع جزئياً',
            self::Failed           => 'فشل الدفع',
        };
    }

    /**
     * هل الحالة نهائية (لا يمكن تغييرها بعد ذلك)؟
     */
    public function isFinal(): bool
    {
        return in_array($this, [
            self::Paid,
            self::Refunded,
            self::PartiallyRefunded,
            self::Failed,
        ], true);
    }

    /**
     * هل يمكن استرجاع الدفع من هذه الحالة؟
     */
    public function canBeRefunded(): bool
    {
        return in_array($this, [
            self::Paid,
            self::PartiallyPaid,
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