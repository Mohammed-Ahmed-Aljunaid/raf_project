<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderItemStatus;
use App\Enums\OrderSourceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * بند طلب.
 *
 * 🟩 من الوثيقة: القسم الثاني — إنشاء الطلب (البند ٧ إلى ١٦).
 * يمثل عنصرًا فرديًا في الطلب (دواء محدد بكمية وسعر).
 */
class OrderItem extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'order_id',
        'prescription_id',
        'pharmacy_id',
        'medicine_id',
        'pharmacy_offer_item_id',
        'medicine_name',
        'concentration',
        'pharmaceutical_form',
        'quantity',
        'unit_price',
        'total_price',
        'unit_price_before_insurance',
        'insurance_coverage_amount',
        'customer_copay_amount',
        'is_alternative',
        'original_medicine_id',
        'batch_number',
        'expiry_date',
        'item_status',
        'source',
        'metadata',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
        'unit_price_before_insurance' => 'decimal:2',
        'insurance_coverage_amount' => 'decimal:2',
        'customer_copay_amount' => 'decimal:2',
        'is_alternative' => 'boolean',
        'expiry_date' => 'date',
        'item_status' => OrderItemStatus::class,
        'source' => OrderSourceType::class,
        'metadata' => 'array',
    ];

    /**
     * Get the order that owns the item.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Get the pharmacy providing this medicine (Order Splitting).
     */
    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class, 'pharmacy_id');
    }

    /**
     * Get the central medicine linked to this item.
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    /**
     * Get the pharmacy offer item linked to this accepted item.
     */
    public function pharmacyOfferItem(): BelongsTo
    {
        return $this->belongsTo(PharmacyOfferItem::class, 'pharmacy_offer_item_id');
    }

    /**
     * Get the original medicine if this item is an alternative.
     */
    public function originalMedicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'original_medicine_id');
    }

    /**
     * Get the prescription associated with the item (if any).
     */
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class, 'prescription_id');
    }
}
