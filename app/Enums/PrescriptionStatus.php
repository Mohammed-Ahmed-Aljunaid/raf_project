<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * حالة الوصفة الطبية ومراحل تحليلها بالذكاء الاصطناعي والمراجعة البشرية.
 *
 * 🟩 من وثيقة SRA: القسم 7.3 والقسم 7.4 (خدمة اقرأ وصفتي والتحليل البصري).
 */
enum PrescriptionStatus: string implements HasLabel, HasColor, HasIcon
{
    case Uploaded = 'uploaded';           // تم رفع الوصفة وجاهز للتحليل
    case Processing = 'processing';         // تحت التحليل بالذكاء الاصطناعي
    case NeedsReview = 'needs_review';       // يحتاج إلى مراجعة بشرية (بند BR-004)
    case Ready = 'ready';              // التحليل مكتمل والنتائج جاهزة للمراجعة من العميل
    case Confirmed = 'confirmed';          // أكد العميل على النتائج وجاهز لإنشاء الطلب
    case Rejected = 'rejected';           // رفض العميل النتائج أو طلب وصفة جديدة
    case Failed = 'failed';             // فشل في التحليل (صورة غير واضحة)

    /**
     * تسمية عربية مناسبة للواجهات.
     */
    public function label(): string
    {
        return match ($this) {
            self::Uploaded => 'تم الرفع',
            self::Processing => 'قيد التحليل الذكي',
            self::NeedsReview => 'يحتاج مراجعة صيدلانية',
            self::Ready => 'جاهز لمراجعة العميل',
            self::Confirmed => 'مؤكد من العميل',
            self::Rejected => 'مرفوض',
            self::Failed => 'فشل التحليل',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::Uploaded => 'gray',
            self::Processing => 'info',
            self::NeedsReview => 'warning',
            self::Ready => 'primary',
            self::Confirmed => 'success',
            self::Rejected, self::Failed => 'danger',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Uploaded => 'heroicon-m-arrow-up-tray',
            self::Processing => 'heroicon-m-cpu-chip',
            self::NeedsReview => 'heroicon-m-eye',
            self::Ready => 'heroicon-m-document-magnifying-glass',
            self::Confirmed => 'heroicon-m-check-badge',
            self::Rejected => 'heroicon-m-x-circle',
            self::Failed => 'heroicon-m-exclamation-triangle',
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
     * هل هذه الحالة نهائية؟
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
     * التحقق من صحة انتقال حالة الوصفة.
     */
    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * قائمة الانتقالات الصالحة للوصفة.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Uploaded => [
                self::Processing,
                self::Failed,
            ],
            self::Processing => [
                self::Ready,
                self::NeedsReview,
                self::Failed,
            ],
            self::NeedsReview => [
                self::Ready,
                self::Rejected,
                self::Failed,
            ],
            self::Ready => [
                self::Confirmed,
                self::Rejected,
            ],
            self::Confirmed, self::Rejected, self::Failed => [],
        };
    }

    /**
     * كل القيم كنصوص.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $status) => $status->value, self::cases());
    }
}
