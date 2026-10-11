<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * أنواع الشكاوى والنزاعات.
 *
 * 🟩 من الوثيقة: القسم الرابع عشر — الشكاوى والنزاعات (البنود ٦٢ إلى ٦٧).
 */
enum ComplaintType: string
{
    case WrongMedication = 'wrong_medication';       // دواء خاطئ
    case DamagedPackage = 'damaged_package';         // عبوة تالفة أو مكسورة
    case WrongQuantity = 'wrong_quantity';           // كمية غير مطابقة
    case ExpiredMedication = 'expired_medication';   // دواء منتهي الصلاحية أو قريب الانتهاء
    case PaymentIssue = 'payment_issue';             // مشكلة في الدفع أو الفاتورة
    case InsuranceIssue = 'insurance_issue';         // مشكلة في التغطية التأمينية
    case NotDelivered = 'not_delivered';             // تأخر أو عدم تسليم الطلب
    case Other = 'other';                            // سبب آخر

    /**
     * التسمية العربية المعبرة.
     */
    public function label(): string
    {
        return match ($this) {
            self::WrongMedication => 'دواء خاطئ غير المطلوب',
            self::DamagedPackage => 'عبوة دواء تالفة أو مكسورة',
            self::WrongQuantity => 'نقص في كمية الدواء المسلمة',
            self::ExpiredMedication => 'دواء منتهي الصلاحية',
            self::PaymentIssue => 'خلاف مالي أو تسعير غير مطابق',
            self::InsuranceIssue => 'خلاف في التغطية التأمينية',
            self::NotDelivered => 'تأخر أو عدم استلام الشحنة',
            self::Other => 'سبب آخر',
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
