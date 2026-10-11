<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use Notifiable;

    protected $fillable = [
        'name',
        'phone',
        'governorate',
        'district',
        'email',
        'password',
        'otp_code_hash',
        'otp_expires_at',
        'phone_verified_at',
        'status',
        'pharmacy_name',
        'latitude',
        'longitude',
        'order_acceptance',
        'working_hours',
        'notification_preferences',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'status' => UserStatus::class,
            'notification_preferences' => 'array',

            // Laravel سيقوم بعمل Hash تلقائياً عند وضع قيمة password
            'password' => 'hashed',
        ];
    }

    public function isPhoneVerified(): bool
    {
        return $this->phone_verified_at !== null;
    }

    public function isSuspended(): bool
    {
        return $this->status === UserStatus::Suspended;
    }

    /**
     * Check if user is a platform staff member (admin, operations, dispatcher, support, approver).
     */
    public function isStaff(): bool
    {
        return $this->roles->contains(function ($role) {
            $userRole = UserRole::tryFrom($role->name);

            return $userRole !== null && $userRole->isStaff();
        });
    }

    /**
     * Determine if the user can access the Filament admin panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isStaff() && $this->status === UserStatus::Active;
    }

    /**
     * Get the orders placed by this user (customer).
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    /**
     * Get the offers submitted by this pharmacy.
     */
    public function pharmacyOffers(): HasMany
    {
        return $this->hasMany(PharmacyOffer::class, 'pharmacy_id');
    }

    /**
     * Get the insurance networks accepted by this pharmacy.
     */
    public function pharmacyInsuranceNetworks(): HasMany
    {
        return $this->hasMany(PharmacyInsuranceNetwork::class, 'pharmacy_id');
    }

    /**
     * Get the saved addresses for this customer.
     */
    public function customerAddresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class, 'user_id');
    }

    /**
     * Alias for customer addresses.
     */
    public function addresses(): HasMany
    {
        return $this->customerAddresses();
    }

    /**
     * Get the linked wallets for this customer.
     */
    public function wallets(): HasMany
    {
        return $this->hasMany(Wallet::class, 'user_id');
    }

    /**
     * Get the prescriptions uploaded by this customer.
     */
    public function prescriptions(): HasMany
    {
        return $this->hasMany(Prescription::class, 'user_id');
    }

    /**
     * Get the delivery employee profile associated with this user.
     */
    public function deliveryEmployee(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DeliveryEmployee::class);
    }
}
