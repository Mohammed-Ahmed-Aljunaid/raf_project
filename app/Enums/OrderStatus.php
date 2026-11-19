<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * حالة الطلب ودورة حياته في منصة رف.
 *
 * 🟩 من وثيقة SRA: القسم 9 (Order Status Lifecycle) وقواعد العمل BR-016.
 */
enum OrderStatus: string implements HasLabel, HasColor, HasIcon
{
    case Pending = 'pending';                   // في انتظار معالجة الصيدليات
    case Confirmed = 'confirmed';               // مؤكد من الصيدلية وجاهز للحجز
    case Processing = 'processing';             // قيد التجهيز وفحص السائق
    case OutForDelivery = 'out_for_delivery';  // في طريق التسليم للعميل
    case Delivered = 'delivered';               // تم التسليم للعميل برمز OTP
    case Completed = 'completed';               // تم إغلاق الطلب والتسوية المالية
    case Cancelled = 'cancelled';               // ملغى
    case Failed = 'failed';                     // تعثر الطلب أو فشل التنفيذ
    case NeedsRestocking = 'needs_restocking';   // دواء نفد ويحتاج إعادة توفير (بند FR-059)

    /**
     * التسمية العربية للواجهات.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'في الانتظار',
            self::Confirmed => 'مؤكد',
            self::Processing => 'قيد المعالجة والتجهيز',
            self::OutForDelivery => 'في الطريق للتسليم',
            self::Delivered => 'تم التسليم',
            self::Completed => 'مكتمل ومغلق',
            self::Cancelled => 'ملغى',
            self::Failed => 'تعثر التنفيذ',
            self::NeedsRestocking => 'يحتاج إعادة توفير',
        };
    }

    /**
     * عقد Filament الرسمي للتسمية.
     */
    public function getLabel(): ?string
    {
        return $this->label();
    }

    /**
     * عقد Filament الرسمي للون البادج.
     */
    public function getColor(): string | array | null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'info',
            self::Processing => 'primary',
            self::OutForDelivery => 'secondary',
            self::Delivered, self::Completed => 'success',
            self::NeedsRestocking => 'danger',
            self::Cancelled, self::Failed => 'gray',
        };
    }

    /**
     * عقد Filament الرسمي لأيقونة الحالة.
     */
    public function getIcon(): ?string
    {
        return match ($this) {
            self::Pending => 'heroicon-m-clock',
            self::Confirmed => 'heroicon-m-check-circle',
            self::Processing => 'heroicon-m-arrow-path',
            self::OutForDelivery => 'heroicon-m-truck',
            self::Delivered => 'heroicon-m-home',
            self::Completed => 'heroicon-m-shield-check',
            self::NeedsRestocking => 'heroicon-m-exclamation-triangle',
            self::Cancelled => 'heroicon-m-x-circle',
            self::Failed => 'heroicon-m-x-mark',
        };
    }

    /**
     * هل الحالة نهائية ومغلقة؟
     */
    public function isFinal(): bool
    {
        return in_array($this, [
            self::Completed,
            self::Cancelled,
            self::Failed,
        ], true);
    }

    /**
     * هل يمكن إلغاء الطلب من هذه الحالة؟
     * ملاحظة SRA (BR-016): يحظر الإلغاء التلقائي بمجرد خروج الشحنة مع السائق.
     */
    public function canBeCancelled(): bool
    {
        return ! $this->isFinal() && ! in_array($this, [
            self::OutForDelivery,
            self::Delivered,
        ], true);
    }

    /**
     * التحقق الصارم من صحة الانتقال لحالة جديدة وفق آلة الحالات (State Machine).
     */
    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * قائمة الحالات المسموح بالانتقال إليها منطقياً ونظامياً.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [
                self::Confirmed,
                self::Cancelled,
                self::Failed,
            ],
            self::Confirmed => [
                self::Processing,
                self::NeedsRestocking,
                self::Cancelled,
            ],
            self::Processing => [
                self::OutForDelivery,
                self::NeedsRestocking,
                self::Cancelled,
                self::Failed,
            ],
            self::NeedsRestocking => [
                self::Processing,
                self::Cancelled,
                self::Failed,
            ],
            self::OutForDelivery => [
                self::Delivered,
                self::Failed,
            ],
            self::Delivered => [
                self::Completed,
                self::Failed,
            ],
            self::Completed,
             self::Cancelled,
              self::Failed => [],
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
