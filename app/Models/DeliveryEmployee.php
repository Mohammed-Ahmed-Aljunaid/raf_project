<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryEmployee extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'employee_number',
        'name',
        'phone',
        'license_number',
        'vehicle_type',
        'vehicle_plate',
        'is_available',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_available' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Get the user associated with the delivery employee.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the delivery tasks assigned to this employee.
     */
    public function deliveryTasks(): HasMany
    {
        return $this->hasMany(DeliveryTask::class);
    }

    /**
     * Get the display name for the delivery employee.
     */
    public function displayName(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->name,
        );
    }

    /**
     * Get the current active delivery task for this employee.
     */
    public function currentTask(): HasMany
    {
        return $this->hasMany(DeliveryTask::class)->whereNotNull('delivery_employee_id');
    }

    /**
     * Get the currently active delivery task (single).
     */
    public function activeTask(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DeliveryTask::class)
            ->whereNotIn('status', [
                \App\Enums\DeliveryTaskStatus::Delivered,
                \App\Enums\DeliveryTaskStatus::Cancelled,
                \App\Enums\DeliveryTaskStatus::Failed,
            ]);
    }
}
