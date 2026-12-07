<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * طلب.
 *
 * 🟩 من الوثيقة: الأقسام التي تصف سير عمل الطلب (من الإنشاء إلى التقييم).
 * يمثل طلبًا واحدًا يتم إنشاؤه من قبل العميل وتمريره عبر مراحل مختلفة.
 */
class Order extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'customer_id',
        'prescription_id',
        'order_number',
        'status',
        'payment_status',
        'subtotal',
        'delivery_fee',
        'base_delivery_fee',
        'extra_pickup_fees',
        'total_pickup_points',
        'total_amount',
        'tax_amount',
        'discount_amount',
        'insurance_coverage',
        'delivery_address_snapshot',
        'address_label',
        'address_governorate',
        'address_district',
        'address_description',
        'address_landmark',
        'address_notes',
        'address_latitude',
        'address_longitude',
        'address_is_default',
        'customer_notes',
        'internal_notes',
        'delivery_otp',
        'cancelled_reason',
        'cancelled_by',
        'confirmed_at',
        'picked_up_at',
        'delivered_at',
        'completed_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'status' => OrderStatus::class,
        'payment_status' => PaymentStatus::class,
        'subtotal' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'base_delivery_fee' => 'decimal:2',
        'extra_pickup_fees' => 'decimal:2',
        'total_pickup_points' => 'integer',
        'total_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'insurance_coverage' => 'array',
        'delivery_address_snapshot' => 'array',
        'confirmed_at' => 'datetime',
        'picked_up_at' => 'datetime',
        'delivered_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the customer that owns the order.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Backward-compatible alias for customer relation.
     */
    public function user(): BelongsTo
    {
        return $this->customer();
    }

    /**
     * Get the prescription associated with the order (legacy single prescription).
     */
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class, 'prescription_id');
    }

    /**
     * Get all prescriptions associated with this order (multiple prescriptions support).
     */
    public function prescriptions(): BelongsToMany
    {
        return $this->belongsToMany(Prescription::class, 'order_prescriptions')
            ->withPivot('estimated_medicines')
            ->withTimestamps();
    }

    /**
     * Get all prescriptions attached to the order (unifying both single and many-to-many relations).
     *
     * @return \Illuminate\Support\Collection<int, Prescription>
     */
    public function getAllPrescriptionsAttribute(): \Illuminate\Support\Collection
    {
        if ($this->relationLoaded('prescriptions') && $this->prescriptions->isNotEmpty()) {
            return $this->prescriptions;
        }

        if ($this->relationLoaded('prescription') && $this->prescription) {
            return collect([$this->prescription]);
        }

        $prescriptions = $this->prescriptions;
        if ($prescriptions->isNotEmpty()) {
            return $prescriptions;
        }

        return $this->prescription ? collect([$this->prescription]) : collect();
    }

    /**
     * Get delivery address snapshot array seamlessly from attribute or address_* columns.
     *
     * @param  mixed  $value
     * @return array<string, mixed>|null
     */
    public function getDeliveryAddressSnapshotAttribute($value): ?array
    {
        if (! empty($value)) {
            return is_array($value) ? $value : json_decode((string) $value, true);
        }

        if ($this->address_governorate || $this->address_district || $this->address_latitude) {
            return [
                'label' => $this->address_label,
                'governorate' => $this->address_governorate,
                'district' => $this->address_district,
                'description' => $this->address_description,
                'landmark' => $this->address_landmark,
                'notes' => $this->address_notes,
                'latitude' => $this->address_latitude !== null ? (float) $this->address_latitude : null,
                'longitude' => $this->address_longitude !== null ? (float) $this->address_longitude : null,
                'is_default' => (bool) $this->address_is_default,
            ];
        }

        return null;
    }

    /**
     * Set delivery address snapshot array into individual address_* columns.
     *
     * @param  mixed  $value
     */
    public function setDeliveryAddressSnapshotAttribute($value): void
    {
        if (is_array($value)) {
            $this->attributes['address_label'] = $value['label'] ?? null;
            $this->attributes['address_governorate'] = $value['governorate'] ?? null;
            $this->attributes['address_district'] = $value['district'] ?? null;
            $this->attributes['address_description'] = $value['description'] ?? null;
            $this->attributes['address_landmark'] = $value['landmark'] ?? null;
            $this->attributes['address_notes'] = $value['notes'] ?? null;
            $this->attributes['address_latitude'] = $value['latitude'] ?? null;
            $this->attributes['address_longitude'] = $value['longitude'] ?? null;
            $this->attributes['address_is_default'] = $value['is_default'] ?? null;
        }
    }

    /**
     * Get the pharmacy offers received for this order.
     */
    public function pharmacyOffers(): HasMany
    {
        return $this->hasMany(PharmacyOffer::class);
    }

    /**
     * Get the pharmacy offers received for this order (alias for pharmacyOffers).
     */
    public function offers(): HasMany
    {
        return $this->pharmacyOffers();
    }

    /**
     * Get the delivery task associated with this order.
     */
    public function deliveryTask(): HasOne
    {
        return $this->hasOne(DeliveryTask::class);
    }

    /**
     * Get all delivery tasks (including reassignments) for this order.
     */
    public function deliveryTasks(): HasMany
    {
        return $this->hasMany(DeliveryTask::class);
    }

    /**
     * Get the order items associated with the order.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the audit logs associated with the order.
     */
    public function audits(): HasMany
    {
        return $this->hasMany(OrderAudit::class);
    }

    /**
     * Get the complaints/disputes associated with this order.
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    /**
     * Get the payments associated with this order.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * هل هذه الحالة نهائية (لا يمكن переход إلى حالة أخرى بعدها)؟
     */
    public function isFinal(): bool
    {
        return in_array($this->status, [
            OrderStatus::Completed,
            OrderStatus::Cancelled,
            OrderStatus::Failed,
        ], true);
    }

    /**
     * هل يمكن إلغاء الطلب من هذه الحالة؟
     */
    public function canBeCancelled(): bool
    {
        return ! $this->isFinal() && ! in_array($this->status, [
            OrderStatus::OutForDelivery,
            OrderStatus::Delivered,
        ], true);
    }

    /**
     * Generate the next sequential order number (ORD-0001, ORD-0002, ...).
     *
     * Ignores legacy timestamp-based or multi-segment order numbers so new
     * sequential numbering starts cleanly at ORD-0001 without altering old rows.
     */
    public static function generateNextOrderNumber(): string
    {
        $latestSequential = self::withTrashed()
            ->where('order_number', '>=', 'ORD-0')
            ->where('order_number', '<', 'ORD-:')
            ->where('order_number', 'not like', 'ORD-%-%')
            ->orderByRaw('LENGTH(order_number) DESC')
            ->orderByDesc('order_number')
            ->lockForUpdate()
            ->value('order_number');

        $nextSequence = 1;
        if (is_string($latestSequential) && preg_match('/^ORD-(\d+)$/', $latestSequential, $matches) === 1) {
            $nextSequence = ((int) $matches[1]) + 1;
        } else {
            $maxNumeric = self::withTrashed()
                ->where('order_number', '>=', 'ORD-0')
                ->where('order_number', '<', 'ORD-:')
                ->where('order_number', 'not like', 'ORD-%-%')
                ->lockForUpdate()
                ->pluck('order_number')
                ->map(fn (mixed $num): int => (is_string($num) && preg_match('/^ORD-(\d+)$/', $num, $m) === 1) ? (int) $m[1] : 0)
                ->max();

            if (is_int($maxNumeric) && $maxNumeric > 0) {
                $nextSequence = $maxNumeric + 1;
            }
        }

        do {
            $candidate = 'ORD-'.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $nextSequence++;
        } while (self::withTrashed()->where('order_number', $candidate)->exists());

        return $candidate;
    }
}
