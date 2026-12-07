<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PharmacyStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class Pharmacy extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected string $guard_name = 'web';

    /**
     * Default model attributes matching database column defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'order_acceptance' => true,
    ];

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'phone',
        'governorate',
        'district',
        'address',
        'latitude',
        'longitude',
        'password',
        'license_number',
        'license_issued_at',
        'license_expires_at',
        'license_file',
        'insurance_networks',
        'status',
        'rejection_reason',
        'admin_notes',
        'approved_at',
        'otp_code_hash',
        'otp_expires_at',
        'phone_verified_at',
        'working_hours',
        'order_acceptance',
    ];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
        'otp_code_hash',
    ];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'latitude' => 'float',
            'longitude' => 'float',
            'license_issued_at' => 'date',
            'license_expires_at' => 'date',
            'approved_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'insurance_networks' => 'string',
            'working_hours' => 'json',
            'order_acceptance' => 'boolean',
            'status' => PharmacyStatus::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Domain Helpers
    |--------------------------------------------------------------------------
    */

    public function isPhoneVerified(): bool
    {
        return $this->phone_verified_at !== null;
    }

    public function isApproved(): bool
    {
        return $this->status === PharmacyStatus::Approved;
    }

    public function isUnderReview(): bool
    {
        return $this->status === PharmacyStatus::UnderReview;
    }

    public function isAcceptingOrders(): bool
    {
        return (bool) ($this->order_acceptance ?? true);
    }

    public function hasInsuranceNetwork(string $network): bool
    {
        if (empty($this->insurance_networks)) {
            return false;
        }

        return in_array($network, explode(',', $this->insurance_networks), true);
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function offers(): HasMany
    {
        return $this->hasMany(PharmacyOffer::class, 'pharmacy_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'pharmacy_id');
    }

    public function pickups(): HasMany
    {
        return $this->hasMany(DeliveryTaskPickup::class, 'pharmacy_id');
    }

    public function insuranceNetworks(): HasMany
    {
        return $this->hasMany(PharmacyInsuranceNetwork::class, 'pharmacy_id');
    }

    /**
     * نطاق البحث الجغرافي لجلب الصيدليات الواقعة ضمن نصف قطر محدد (بالكيلومتر) مرتبة من الأقرب للأبعد.
     */
    public function scopeNearby(Builder $query, float $latitude, float $longitude, float $radiusKm = 10.0): Builder
    {
        $haversine = '(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))';

        return $query
            ->select('*')
            ->selectRaw("{$haversine} AS distance_km", [$latitude, $longitude, $latitude])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->having('distance_km', '<=', $radiusKm)
            ->orderBy('distance_km', 'asc');
    }
}
