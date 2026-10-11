<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryTaskMedicine extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'delivery_task_id',
        'order_item_id',
        'quantity_expected',
        'quantity_actual',
        'is_verified',
        'verification_notes',
        'barcode_scanned',
        'verified_at',
        'expiration_date',
        'expiry_status',
        'problem_reason',
        'problem_image',
        'driver_notes',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'quantity_expected' => 'integer',
        'quantity_actual' => 'integer',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'expiration_date' => 'date',
        'barcode_scanned' => 'string',
        'expiry_status' => 'string',
        'problem_reason' => 'string',
        'problem_image' => 'string',
        'driver_notes' => 'string',
    ];

    /**
     * Get the delivery task associated with this medicine record.
     */
    public function deliveryTask(): BelongsTo
    {
        return $this->belongsTo(DeliveryTask::class);
    }

    /**
     * Get the order item associated with this medicine record.
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * Get the verification status as a descriptive string.
     */
    public function verificationStatus(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->is_verified ? 'verified' : 'pending',
        );
    }

    /**
     * Check if the quantity has been fully verified.
     */
    public function isQuantityComplete(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->is_verified &&
                         $this->quantity_actual !== null &&
                         $this->quantity_actual >= $this->quantity_expected,
        );
    }

    /**
     * Get the quantity discrepancy (positive = shortage, negative = excess).
     */
    public function quantityDiscrepancy(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->quantity_actual !== null ?
                         $this->quantity_actual - $this->quantity_expected :
                         null,
        );
    }
}
