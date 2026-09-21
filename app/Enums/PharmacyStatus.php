<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * حالات الصيدلية في منصة رف.
 *
 * تضبط دورة حياة الصيدلية من التسجيل الأولي وحتى الاعتماد أو الإيقاف.
 */
enum PharmacyStatus: string
{
    case UnderReview = 'under_review'; // قيد التدقيق الإداري ومراجعة الرخص
    case Approved    = 'approved';     // معتمدة ومصرح لها بتقديم العروض واستقبال الطلبات
    case Rejected    = 'rejected';     // مرفوضة (نقص بيانات أو انتهاء تراخيص)
    case Suspended   = 'suspended';    // موقوفة مؤقتاً لمخالفة الشروط

    /**
     * التسمية العربية المناسبة للواجهات ولوحة التحكم.
     */
    public function label(): string
    {
        return match ($this) {
            self::UnderReview => 'قيد المراجعة',
            self::Approved    => 'معتمدة',
            self::Rejected    => 'مرفوضة',
            self::Suspended   => 'موقوفة',
        };
    }

    /**
     * هل يحق للصيدلية استقبال طلبات وتقديم عروض أسعار؟
     */
    public function canOperate(): bool
    {
        return $this === self::Approved;
    }

  
    public static function values(): array
    {
        return array_map(fn (self $status) => $status->value, self::cases());
    }
}
