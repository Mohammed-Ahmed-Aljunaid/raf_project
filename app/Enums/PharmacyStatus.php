<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * حالات الصيدلية في منصة رف.
 *
 * 🟩 من وثيقة SRA: القسم 7.6 (FR-037 إلى FR-039) وقواعد العمل BR-001.
 */
enum PharmacyStatus: string implements HasLabel, HasColor, HasIcon
{
    case UnderReview = 'under_review'; // قيد التدقيق الإداري ومراجعة الرخص
    case Approved = 'approved';     // معتمدة ومصرح لها بتقديم العروض واستقبال الطلبات
    case Rejected = 'rejected';     // مرفوضة (نقص بيانات أو انتهاء تراخيص)
    case Suspended = 'suspended';    // موقوفة مؤقتاً لمخالفة الشروط

    /**
     * التسمية العربية المناسبة للواجهات ولوحة التحكم.
     */
    public function label(): string
    {
        return match ($this) {
            self::UnderReview => 'قيد المراجعة',
            self::Approved => 'معتمدة',
            self::Rejected => 'مرفوضة',
            self::Suspended => 'موقوفة',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::UnderReview => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Suspended => 'gray',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::UnderReview => 'heroicon-m-clock',
            self::Approved => 'heroicon-m-check-badge',
            self::Rejected => 'heroicon-m-x-circle',
            self::Suspended => 'heroicon-m-pause-circle',
        };
    }

    /**
     * هل يحق للصيدلية استقبال طلبات وتقديم عروض أسعار؟
     */
    public function canOperate(): bool
    {
        return $this === self::Approved;
    }

    /**
     * التحقق من صحة انتقال حالة الصيدلية.
     */
    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * الانتقالات المسموحة للصيدلية.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::UnderReview => [
                self::Approved,
                self::Rejected,
            ],
            self::Approved => [
                self::Suspended,
            ],
            self::Suspended => [
                self::Approved,
                self::Rejected,
            ],
            self::Rejected => [
                self::UnderReview,
            ],
        };
    }

    public static function values(): array
    {
        return array_map(fn (self $status) => $status->value, self::cases());
    }
}
