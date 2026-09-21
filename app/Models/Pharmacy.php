<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use App\Enums\PharmacyStatus;

class Pharmacy extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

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
            'otp_expires_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'insurance_networks' => 'string',
            'working_hours' => 'json',
            'order_acceptance' => 'boolean',
            'status'             => PharmacyStatus::class,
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

    public function hasInsuranceNetwork(string $network): bool
    {
        if (empty($this->insurance_networks)) {
            return false;
        }
        return in_array($network, explode(',', $this->insurance_networks), true);
    }
}
