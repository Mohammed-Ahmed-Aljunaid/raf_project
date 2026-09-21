<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\PrescriptionStatus;

/**
 * وصفة طبية.
 *
 * 🟩 من الوثيقة: القسم الثالث — الوصفات الطبية (البند ٨ إلى ١٦).
 * تخزن المعلومات المتعلقة بالوصفة الطبية التي يرفعها العميل.
 */
class Prescription extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'patient_name',
        'phone_number',
        'notes',
        'status',
        'expected_medicines',
        'detected_medicines',
        'analyzed_at',
        'reviewed_at',
        'confirmed_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'status' => PrescriptionStatus::class,
        'expected_medicines' => 'array',
        'detected_medicines' => 'array',
        'analyzed_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    /**
     * Get the user that owns the prescription.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the order items associated with this prescription.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'prescription_id');
    }

    /**
     * هل يمكن المتابعة من هذه الحالة إلى إنشاء طلب؟
     */
    public function canProceedToOrder(): bool
    {
        return $this->status === PrescriptionStatus::Confirmed;
    }

    /**
     * هل هذه الحالة نهائية (لا يمكن تعديل الوصفة بعدها)؟
     */
    public function isFinal(): bool
    {
        return in_array($this->status, [
            PrescriptionStatus::Confirmed,
            PrescriptionStatus::Rejected,
            PrescriptionStatus::Failed,
        ], true);
    }
}