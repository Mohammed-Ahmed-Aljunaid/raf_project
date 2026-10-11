<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * حالات الشكوى والنزاع.
 *
 * 🟩 من الوثيقة: القسم الرابع عشر — الشكاوى والنزاعات (البنود ٦٢ إلى ٦٧).
 */
enum ComplaintStatus: string
{
    case Open = 'open';                 // مفتوحة جديدة وبانتظار المراجعة
    case InProgress = 'in_progress';     // قيد التحقيق والمراجعة
    case Resolved = 'resolved';         // تم حل النزاع والتعويض
    case Closed = 'closed';             // مغلقة ومؤرشفة

    /**
     * التسمية العربية المعبرة.
     */
    public function label(): string
    {
        return match ($this) {
            self::Open => 'مفتوحة جديدة',
            self::InProgress => 'قيد المراجعة والتحقيق',
            self::Resolved => 'تم الحل والتعويض',
            self::Closed => 'مغلقة',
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
