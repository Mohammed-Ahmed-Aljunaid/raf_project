<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DeliveryTaskStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryTask extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'order_id',
        'delivery_employee_id',
        'status',
        'pickup_started_at',
        'pickup_completed_at',
        'out_for_delivery_at',
        'delivered_at',
        'pickup_locations',
        'delivery_location',
        'otp',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'status' => DeliveryTaskStatus::class,
        'pickup_started_at' => 'datetime',
        'pickup_completed_at' => 'datetime',
        'out_for_delivery_at' => 'datetime',
        'delivered_at' => 'datetime',
        'pickup_locations' => 'array',
        'delivery_location' => 'array',
        'otp' => 'string',
    ];

    /**
     * Get the order associated with the delivery task.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the delivery employee assigned to this task.
     */
    public function deliveryEmployee(): BelongsTo
    {
        return $this->belongsTo(DeliveryEmployee::class);
    }

    /**
     * Get the medicines associated with this delivery task.
     */
    public function taskMedicines(): HasMany
    {
        return $this->hasMany(DeliveryTaskMedicine::class);
    }

    /**
     * Get the pharmacy pickup stops associated with this delivery task.
     */
    public function pickups(): HasMany
    {
        return $this->hasMany(DeliveryTaskPickup::class)->orderBy('stop_sequence');
    }

    /**
     * Get the display status for the delivery task.
     */
    public function displayStatus(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status?->label() ?? $this->status?->value ?? '',
        );
    }

    /**
     * Check if the task is currently active (not completed or cancelled/failed).
     */
    public function isActive(): Attribute
    {
        return Attribute::make(
            get: fn () => ! in_array($this->status, [
                DeliveryTaskStatus::Delivered,
                DeliveryTaskStatus::Cancelled,
                DeliveryTaskStatus::Failed,
            ], true),
        );
    }

    /**
     * Scope a query to only include active delivery tasks.
     */
    public function scopeActive($query)
    {
        return $query->whereNotIn('status', [
            DeliveryTaskStatus::Delivered,
            DeliveryTaskStatus::Cancelled,
            DeliveryTaskStatus::Failed,
        ]);
    }

    /**
     * Get the pickup locations as an array (handles null case).
     */
    public function pickupLocationsArray(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->pickup_locations ?? [],
        );
    }

    /**
     * Get the delivery location as an array (handles null case).
     */
    public function deliveryLocationArray(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->delivery_location ?? [],
        );
    }
}
