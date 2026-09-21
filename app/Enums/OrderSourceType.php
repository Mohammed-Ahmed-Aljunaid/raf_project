<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * مصدر الأمر.
 *
 * 🟩 من الوثيقة: القسم الثاني — إنشاء الطلب (البند ٦ إلى ١٦).
 * يحدد مصدر إضافة الأدوية إلى الطلب (يدوي، وصفة طبية، مساعد ذكي، إلخ).
 */
enum OrderSourceType: string
{
    case Manual          = 'manual';           // تم إضافة الدواء يدويًا من قبل العميل
    case Prescription    = 'prescription';     // تم اكتشاف الدواء من خلال تحليل الوصفة الطبية
    case SmartAssistant  = 'smart_assistant';  // تم اقتراح الدواء بواسطة المساعد الذوكي
    case PharmacistEntry = 'pharmacist_entry'; // تم إدخال الدواء يدويًا من قبل الصيدلي (عندما لا يمكن قراءة الوصفة)

    /**
     * تسمية عربية (مناسبة للعرض في Admin Web).
     */
    public function label(): string
    {
        return match ($this) {
            self::Manual          => 'إدخال يدوي',
            self::Prescription    => 'من وصفة طبية',
            self::SmartAssistant  => 'من المساعد الذكي',
            self::PharmacistEntry => 'إدخال الصيدلي',
        };
    }

    /**
     * كل القيم كنصوص (مفيد للـSeeder والـValidation).
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $type) => $type->value, self::cases());
    }
}