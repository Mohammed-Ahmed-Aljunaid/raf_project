<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ComplaintStatus;
use App\Enums\ComplaintType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Complaint model.
 *
 * 🟩 من الوثيقة: القسم الرابع عشر — الشكاوى والنزاعات (البنود ٦٢ إلى ٦٧).
 */
class Complaint extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'order_id',
        'order_item_id',
        'type',
        'description',
        'status',
        'resolution',
        'resolution_notes',
        'refund_amount',
        'evidence_files',
        'resolved_by',
        'resolved_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ComplaintStatus::class,
            'type' => ComplaintType::class,
            'refund_amount' => 'decimal:2',
            'evidence_files' => 'array',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * Get the user that submitted the complaint (customer or pharmacy).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the disputed order associated with the complaint.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the specific order item under dispute (if applicable).
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /**
     * Get the support staff member who resolved the complaint.
     */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
