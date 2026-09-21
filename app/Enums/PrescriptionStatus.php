<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * حالة الوصفة الطبية.
 *
 * 🟩 من الوثيقة: القسم الثالث — الوصفات الطبية (البند ٨ إلى ١٦).
 * تصف الحالات المختلفة التي يمكن أن تكون عليها الوصفة أثناء عملية الرفع والتحليل.
 */
enum PrescriptionStatus: string
{
    case Uploaded          = 'uploaded';           // تم رفع الوصفة وجاهز للتحليل
    case Processing        = 'processing';         // تحت التحليل (ذكاء بصري أو فحص يدوي)
    case NeedsReview       = 'needs_review';       // يحتاج إلى مراجعة (اسم دواء غير واضح وغيرها)
    case Ready             = 'ready';              // التحليل مكتمل والنتائج جاهزة للمراجعة من العميل
    case Confirmed         = 'confirmed';          // أكد العميل على النتائج وجاهز لإنشاء الطلب
    case Rejected          = 'rejected';           // رفض العميل النتائج أو طلب وصفة جديدة
    case Failed            = 'failed';             // فشل في التحليل (صورة غير readable وغيرها)

    /**
     * تسمية عربية (مناسبة للعرض في Admin Web).
     */
    public function label(): string
    {
        return match ($this) {
            self::Uploaded          => 'تم الرفع',
            self::Processing        => 'قيد التحليل',
            self::NeedsReview       => 'يحتاج مراجعة',
            self::Ready             => 'جاهز للمراجعة',
            self::Confirmed         => 'مؤكد من العميل',
            self::Rejected          => 'مرفوض من العميل',
            self::Failed            => 'فشل التحليل',
        };
    }

    /**
     * هل يمكن المتابعة من هذه الحالة إلى إنشاء طلب؟
     */
    public function canProceedToOrder(): bool
    {
        return $this === self::Confirmed;
    }

    /**
     * هل هذه الحالة نهائية (لا يمكن تعديل الوصفة بعدها)؟
     */
    public function isFinal(): bool
    {
        return in_array($this, [
            self::Confirmed,
            self::Rejected,
            self::Failed,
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