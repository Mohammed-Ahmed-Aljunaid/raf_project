<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

/**
 * حالات الشكوى والنزاع في منصة رف.
 *
 * 🟩 من وثيقة SRA: القسم 7.10 (Edge Cases & Refunds) والبند FR-065.
 */
enum ComplaintStatus: string implements HasLabel, HasColor, HasIcon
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

    public function getLabel(): ?string
    {
        return $this->label();
    }

    public function getColor(): string | array | null
    {
        return match ($this) {
            self::Open => 'danger',
            self::InProgress => 'warning',
            self::Resolved => 'success',
            self::Closed => 'gray',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Open => 'heroicon-m-envelope-open',
            self::InProgress => 'heroicon-m-magnifying-glass',
            self::Resolved => 'heroicon-m-check-circle',
            self::Closed => 'heroicon-m-archive-box',
        };
    }

    /**
     * هل الحالة نهائية؟
     */
    public function isFinal(): bool
    {
        return $this === self::Closed;
    }

    /**
     * التحقق من صحة انتقال حالة الشكوى.
     */
    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return true;
        }

        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * الانتقالات المسموحة للشكوى.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [
                self::InProgress,
                self::Closed,
            ],
            self::InProgress => [
                self::Resolved,
                self::Closed,
            ],
            self::Resolved => [
                self::Closed,
            ],
            self::Closed => [],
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
