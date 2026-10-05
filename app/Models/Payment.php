<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Payment model.
 *
 * Represents a payment made by a customer for an order.
 * Payments can be made via cash, wallet, or insurance.
 */
class Payment extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'order_id',
        'user_id',
        'amount',
        'method',
        'status',
        'transaction_id',
        'paid_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'user_id' => 'integer',
            'amount' => 'decimal:2', // Precise monetary value
            'method' => 'string', // Could be made into an enum later if needed
            'status' => 'string', // Could be made into an enum later if needed
            'transaction_id' => 'string',
            'paid_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the order that this payment belongs to.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the user who made this payment.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if the payment is successful.
     */
    public function isSuccessful(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if the payment is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if the payment has failed.
     */
    public function hasFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Get the payment method label for display.
     */
    public function methodLabel(): string
    {
        return match ($this->method) {
            'cash' => __('Cash'),
            'wallet' => __('Wallet'),
            'insurance' => __('Insurance'),
            default => $this->method,
        };
    }

    /**
     * Get the payment status label for display.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => __('Pending'),
            'completed' => __('Completed'),
            'failed' => __('Failed'),
            'refunded' => __('Refunded'),
            'partially_refunded' => __('Partially Refunded'),
            default => $this->status,
        };
    }

    /**
     * Format the paid_at timestamp as an ISO 8601 string.
     */
    public function paidAt(): Attribute
    {
        return Attribute::make(
            get: fn (?Carbon $value) => $value?->toIso8601String(),
        );
    }
}
