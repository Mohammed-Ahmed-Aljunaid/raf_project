<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * الأشكال الدوائية (قسم 2 بند 7 من الوثيقة).
 */
enum DosageForm: string
{
    case TABLET = 'tablet';
    case CAPSULE = 'capsule';
    case SYRUP = 'syrup';
    case SUSPENSION = 'suspension';
    case CREAM = 'cream';
    case OINTMENT = 'ointment';
    case GEL = 'gel';
    case DROPS = 'drops';
    case INHALER = 'inhaler';
    case INJECTION = 'injection';
    case IV = 'iv';
    case SUPPOSITORY = 'suppository';
    case PATCH = 'patch';
    case POWDER = 'powder';
    case GRANULES = 'granules';

    /**
     * المسمى العربي للشكل الدوائي (للعرض في التطبيق ولوحة التحكم).
     */
    public function label(): string
    {
        return match ($this) {
            self::TABLET => 'أقراص / حبوب',
            self::CAPSULE => 'كبسولات',
            self::SYRUP => 'شراب',
            self::SUSPENSION => 'معلق',
            self::CREAM => 'كريم',
            self::OINTMENT => 'مرهم',
            self::GEL => 'جل',
            self::DROPS => 'قطرة',
            self::INHALER => 'بخاخ / مستنشق',
            self::INJECTION => 'حقن',
            self::IV => 'محلول وريدي',
            self::SUPPOSITORY => 'تحاميل',
            self::PATCH => 'لصقة طبية',
            self::POWDER => 'بودرة',
            self::GRANULES => 'حبيبات',
        };
    }

    /**
     * استرجاع جميع القيم كنصوص.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $form) => $form->value, self::cases());
    }
}
