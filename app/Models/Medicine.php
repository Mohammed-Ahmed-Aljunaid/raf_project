<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DosageForm;
use App\Support\AssetUrl;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Medicine extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'active_ingredient',
        'concentration',
        'dosage_form',
        'requires_prescription',
        'max_price',
        'manufacturer',
        'package_size',
        'description',
        'image_url',
        'spl_set_id',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_active' => 'boolean',
        'requires_prescription' => 'boolean',
        'max_price' => 'decimal:2',
        'dosage_form' => DosageForm::class,
    ];

    /**
     * Boot the model.
     */
    protected static function booted(): void
    {
        static::saving(function (Medicine $medicine) {
            // استخراج اسم الشركة المصنعة تلقائياً من العنوان إذا كان بين قوسين مربعين [Company Name]
            if ((empty($medicine->manufacturer) || str_contains($medicine->manufacturer, 'جهة دوائية') || str_contains($medicine->manufacturer, 'شركة دوائية')) && ! empty($medicine->name)) {
                if (preg_match('/\[([^\]]+)\]/', $medicine->name, $matches)) {
                    $medicine->manufacturer = trim($matches[1]);
                }
            }
        });
    }

    /**
     * Register media collections for medicine packaging images.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('medicine_images')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->singleFile();
    }

    /**
     * Register responsive media conversions for high-clarity thumbnails and previews.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(150)
            ->height(150)
            ->format('webp')
            ->nonQueued();

        $this->addMediaConversion('preview')
            ->width(600)
            ->height(600)
            ->format('webp')
            ->nonQueued();
    }

    /**
     * Fallback static dosage-form packaging illustration served locally from Laravel public assets.
     */
    public function defaultDosageFormImagePath(): string
    {
        $form = $this->dosage_form instanceof DosageForm
            ? $this->dosage_form
            : (DosageForm::normalize($this->dosage_form) ?? DosageForm::TABLET);

        return '/images/medicines/'.$form->value.'.png';
    }

    /**
     * Get primary image URL (Spatie MediaLibrary -> valid real product URL/upload, or null if unavailable).
     */
    public function getImageUrlAttribute(?string $value): ?string
    {
        $url = null;
        if ($this->hasMedia('medicine_images')) {
            $url = $this->getFirstMediaUrl('medicine_images', 'preview') ?: $this->getFirstMediaUrl('medicine_images');
        } elseif (! empty($value)) {
            $trimmed = trim($value);
            // تجاهل روابط Unsplash العشوائية وأيقونات الأشكال الدوائية الثابتة لضمان عدم عرض صور مضللة
            $isUnsplash = str_contains($trimmed, 'images.unsplash.com');
            $isStaticFormIcon = str_contains($trimmed, '/images/medicines/');
            $isValidAbsolute = filter_var($trimmed, FILTER_VALIDATE_URL) !== false;
            $isSafeRelative = str_starts_with($trimmed, '/storage/');

            if (! $isUnsplash && ! $isStaticFormIcon && ($isValidAbsolute || $isSafeRelative)) {
                $url = $trimmed;
            }
        }

        if (empty($url)) {
            return null;
        }

        return AssetUrl::normalize($url);
    }

    /**
     * Get high-speed thumbnail URL for autocomplete suggestions and cards.
     */
    public function getThumbUrlAttribute(): ?string
    {
        return $this->image_url;
    }

    /**
     * Get the manufacturer name, intelligently extracting it from the title if not set.
     */
    public function getManufacturerAttribute(?string $value): ?string
    {
        if (! empty($value) && ! str_contains($value, 'جهة دوائية عالمية مسجلة') && ! str_contains($value, 'شركة دوائية عالمية مسجلة')) {
            return $value;
        }

        // استخراج اسم الشركة المصنعة من اسم الدواء إذا كان موجوداً بين قوسين مربعين [Company Name]
        if (! empty($this->name) && preg_match('/\[([^\]]+)\]/', $this->name, $matches)) {
            return trim($matches[1]);
        }

        return $value ?: 'جهة دوائية معتمدة';
    }

    /**
     * Get the display name for the medicine.
     */
    public function displayName(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->name,
        );
    }

    /**
     * Get the full medicine description.
     */
    public function fullDescription(): Attribute
    {
        return Attribute::make(
            get: function () {
                $parts = [$this->name];

                if ($this->concentration) {
                    $parts[] = $this->concentration;
                }

                if ($this->dosage_form) {
                    $parts[] = $this->dosage_form instanceof DosageForm ? $this->dosage_form->label() : (string) $this->dosage_form;
                }

                return implode(' - ', $parts);
            },
        );
    }

    /**
     * Get all order items that requested this medicine.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'medicine_id');
    }

    /**
     * Get all pharmacy offer items quoting this medicine.
     */
    public function offerItems(): HasMany
    {
        return $this->hasMany(PharmacyOfferItem::class, 'medicine_id');
    }
}
