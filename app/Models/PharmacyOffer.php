<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PharmacyOfferStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * PharmacyOffer model representing a price quote submitted by a pharmacy for an order.
 */
class PharmacyOffer extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'pharmacy_id',
        'status',
        'total_medicines_price',
        'total_insurance_coverage',
        'total_customer_share',
        'expires_at',
        'general_notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PharmacyOfferStatus::class,
            'total_medicines_price' => 'decimal:2',
            'total_insurance_coverage' => 'decimal:2',
            'total_customer_share' => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Get the order this offer belongs to.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the pharmacy that submitted this offer.
     */
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class, 'pharmacy_id');
    }

    /**
     * Get the items included in this pharmacy offer.
     */
    public function items(): HasMany
    {
        return $this->hasMany(PharmacyOfferItem::class);
    }

    /**
     * Check if the offer has expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
