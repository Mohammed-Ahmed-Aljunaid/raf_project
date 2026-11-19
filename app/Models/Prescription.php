<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PrescriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * وصفة طبية.
 *
 * 🟩 من الوثيقة: القسم الثالث — الوصفات الطبية (البند ٨ إلى ١٦).
 * تخزن المعلومات المتعلقة بالوصفة الطبية التي يرفعها العميل.
 */
class Prescription extends Model implements HasMedia
{
    use InteractsWithMedia;
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'image_path',
        'estimated_medicine_count',
        'customer_count_not_sure',
        'patient_name',
        'phone_number',
        'notes',
        'pharmacist_review_notes',
        'analysis_results',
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
        'estimated_medicine_count' => 'integer',
        'customer_count_not_sure' => 'boolean',
        'analysis_results' => 'array',
        'expected_medicines' => 'array',
        'detected_medicines' => 'array',
        'analyzed_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    /**
     * Register media collections for prescription scans and photos.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('prescription_images')
            ->acceptsMimeTypes([
                'image/jpeg',
                'image/png',
                'image/webp',
                'image/heic',
                'image/heif',
                'application/pdf',
            ])
            ->singleFile();
    }

    /**
     * Register conversions for high-clarity viewing and OCR AI processing.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        // مصغرة سريعة للظهور في قوائم الطلبات وسلة الأدوية
        $this->addMediaConversion('thumb')
            ->width(200)
            ->height(200)
            ->format('webp')
            ->nonQueued();

        // نسخة محسنة عالية الدقة والتباين لمعالجة الذكاء الاصطناعي (AI OCR) وقراءة الصيدلي
        $this->addMediaConversion('optimized')
            ->width(1600)
            ->height(2000)
            ->format('webp')
            ->nonQueued();
    }

    /**
     * Get prescription display URL (preferring Spatie MediaLibrary over legacy path).
     */
    public function getImageUrlAttribute(): ?string
    {
        $url = null;
        if ($this->hasMedia('prescription_images')) {
            $url = $this->getFirstMediaUrl('prescription_images', 'optimized') ?: $this->getFirstMediaUrl('prescription_images');
        } elseif ($this->image_path) {
            $url = Storage::disk('public')->url($this->image_path);
        }

        if ($url && function_exists('request') && request() && request()->header('host')) {
            $host = request()->header('host');
            $url = str_replace(['127.0.0.1:8000', 'localhost:8000'], $host, $url);
        }

        return $url;
    }

    /**
     * Get high-speed thumbnail URL.
     */
    public function getThumbUrlAttribute(): ?string
    {
        $url = null;
        if ($this->hasMedia('prescription_images')) {
            $url = $this->getFirstMediaUrl('prescription_images', 'thumb') ?: $this->getFirstMediaUrl('prescription_images');
        } else {
            $url = $this->image_url;
        }

        if ($url && function_exists('request') && request() && request()->header('host')) {
            $host = request()->header('host');
            $url = str_replace(['127.0.0.1:8000', 'localhost:8000'], $host, $url);
        }

        return $url;
    }

    /**
     * Get the user that owns the prescription.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get orders that include this prescription (multiple prescriptions per order support).
     */
    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_prescriptions')
            ->withPivot('estimated_medicines')
            ->withTimestamps();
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
