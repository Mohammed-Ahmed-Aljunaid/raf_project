<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\OrderSourceType;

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
        'medicine_name',
        'concentration',
        'pharmaceutical_form',
        'quantity',
        'unit_price',
        'total_price',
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
     * Get the prescription associated with the item (if any).
     */
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(Prescription::class, 'prescription_id');
    }
}