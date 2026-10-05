<?php

declare(strict_types=1);

namespace App\Enums;

enum InsuranceStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /**
     * Get the status label for display.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Active => __('Active'),
            self::Expired => __('Expired'),
            self::Cancelled => __('Cancelled'),
        };
    }

    /**
     * Check if the insurance is active.
     */
    public function isActive(): bool
    {
        return $this === self::Active;
    }

    /**
     * Check if the insurance is expired.
     */
    public function isExpired(): bool
    {
        return $this === self::Expired;
    }
}
