<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * عنوان العميل.
 *
 * 🟩 من الوثيقة: القسم الأول — العميل (البند ٤ — عناوين العميل).
 * يخزن عنوانًا واحدًا للعميل مع تفاصيل مثل الاسم، المنطقة، الموقع على الخريطة، إلخ.
 */
class CustomerAddress extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'label',
        'governorate',
        'district',
        'description',
        'landmark',
        'notes',
        'latitude',
        'longitude',
        'is_default',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'is_default' => 'boolean',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    /**
     * Get the user that owns the address.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
