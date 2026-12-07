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

    /**
     * تطبيع أي تسمية (إنجليزية، اختصار طبي، أو عربية) إلى الشكل الدوائي القياسي.
     */
    public static function normalize(mixed $raw): ?self
    {
        if ($raw instanceof self) {
            return $raw;
        }

        $text = mb_strtolower(trim((string) $raw));
        if ($text === '') {
            return null;
        }

        // Remove bracketed manufacturer tags like [BOEHRINGER INGELHEIM] or [A-S MEDICATION SOLUTIONS]
        // so words inside company names ('gel' in Ingelheim, 'solutions' in Solutions) never misclassify the dosage form.
        $text = trim((string) preg_replace('/\[[^\]]*\]/u', ' ', $text));
        if ($text === '') {
            return null;
        }

        $direct = self::tryFrom($text);
        if ($direct !== null) {
            return $direct;
        }

        $patternMap = [
            self::INJECTION->value => [
                '/\b(?:injections?|injectables?|injectors?|inject|ampoules?|ampuls?|amp|vials?|syringes?|subcutaneous|im)\b/u',
                '/(?<![\p{Arabic}])(?:ال|لل|بال)?(?:حقن|حقنة|أمبول(?:ات|ة)?|إبر(?:ة)?)(?![\p{Arabic}])/u',
            ],
            self::IV->value => [
                '/\b(?:intravenous|infusion|iv)\b/u',
                '/(?<![\p{Arabic}])(?:محلول\s+وريدي|وريدي(?:ة|اً)?|بالوريد)(?![\p{Arabic}])/u',
            ],
            self::DROPS->value => [
                '/\b(?:ophthalmic|otic|eye\s+drops?|ear\s+drops?|nasal\s+drops?|drops?|gtt)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:قطرة|قطرات|قطور)(?![\p{Arabic}])/u',
            ],
            self::INHALER->value => [
                '/\b(?:inhalers?|inhalations?|inhalants?|aerosols?|sprays?|mdi|dpi|nebuliz\w*)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:بخاخ(?:ات)?|رذاذ|استنشاق|مستنشق)(?![\p{Arabic}])/u',
            ],
            self::SUPPOSITORY->value => [
                '/\b(?:suppositor(?:y|ies)|supp|ovules?|rectal)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:تحاميل|تحميلة|لبوس)(?![\p{Arabic}])/u',
            ],
            self::PATCH->value => [
                '/\b(?:patch(?:es)?|transdermal|plaster)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:لصقة|لصقات)(?![\p{Arabic}])/u',
            ],
            self::OINTMENT->value => [
                '/\b(?:ointments?|oint|ung)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:مرهم|مراهم)(?![\p{Arabic}])/u',
            ],
            self::GEL->value => [
                '/\b(?:emulgel|gel)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?جل(?![\p{Arabic}])/u',
            ],
            self::CREAM->value => [
                '/\b(?:creams?|crm|lotions?|topical)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:كريم(?:ات)?)(?![\p{Arabic}])/u',
            ],
            self::CAPSULE->value => [
                '/\b(?:capsules?|caps?|softgels?|gelcaps?)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:كبسول|كبسولة|كبسولات)(?![\p{Arabic}])/u',
            ],
            self::GRANULES->value => [
                '/\b(?:granules?|pellets?)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:حبيبات)(?![\p{Arabic}])/u',
            ],
            self::POWDER->value => [
                '/\b(?:powders?|pwdr|sachets?|effervescent|for\s+(?:oral\s+)?(?:solution|suspension)|dry\s+syrup)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:بودرة|فوار|أكياس)(?![\p{Arabic}])/u',
            ],
            self::TABLET->value => [
                '/\b(?:tablets?|tabs?|caplets?|pills?|lozenges?|oral\s+pill|chewables?|orally\s+disintegrating)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:قرص|أقراص|حبوب|حبة)(?![\p{Arabic}])/u',
            ],
            self::SUSPENSION->value => [
                '/\b(?:suspensions?|susp|dry\s+susp)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:معلق)(?![\p{Arabic}])/u',
            ],
            self::SYRUP->value => [
                '/\b(?:syrups?|syr|elixirs?|oral\s+(?:liquid|solution)|solutions?|soln?)\b/u',
                '/(?<![\p{Arabic}])(?:ال)?(?:شراب)(?![\p{Arabic}])/u',
            ],
        ];

        foreach ($patternMap as $enumValue => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $text) === 1) {
                    return self::from($enumValue);
                }
            }
        }

        return null;
    }

    /**
     * Group clinically equivalent forms for UI filter pills (e.g. syrup includes suspension,
     * cream includes ointment/gel, injection includes IV, powder includes granules).
     *
     * @return array<int, string>
     */
    public static function matchGroup(self|string|null $form): array
    {
        $resolved = $form instanceof self ? $form : self::tryFrom(mb_strtolower(trim((string) $form)));
        if ($resolved === null) {
            return [];
        }

        return match ($resolved) {
            self::SYRUP => [self::SYRUP->value, self::SUSPENSION->value],
            self::CREAM => [self::CREAM->value, self::OINTMENT->value, self::GEL->value],
            self::INJECTION => [self::INJECTION->value, self::IV->value],
            self::POWDER => [self::POWDER->value, self::GRANULES->value],
            default => [$resolved->value],
        };
    }
}
