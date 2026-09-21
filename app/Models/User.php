<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserStatus;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;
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
            'otp_expires_at'    => 'datetime',
            'phone_verified_at' => 'datetime',
            'status'            => UserStatus::class,
            'notification_preferences' => 'array',

            // Laravel سيقوم بعمل Hash تلقائياً عند وضع قيمة password
            'password'          => 'hashed',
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
}
