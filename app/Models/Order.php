<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;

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
        'total_amount',
        'tax_amount',
        'discount_amount',
        'insurance_coverage',
        'customer_notes',
        'internal_notes',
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
        'total_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'insurance_coverage' => 'array',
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
     * Get the prescription associated with the order.
     */
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class, 'prescription_id');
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
}