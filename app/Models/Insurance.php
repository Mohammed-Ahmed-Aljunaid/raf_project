<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;
use App\Enums\InsuranceStatus;
use Illuminate\Support\Carbon;

/**
 * Insurance model.
 */
class Insurance extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'company_name',
        'network_or_plan',
        'membership_number',
        'policy_number',
        'card_image_path',
        'expiration_date',
        'policy_holder_info',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $casts = [
        'expiration_date' => 'date',
        'policy_holder_info' => 'array',
        'status' => InsuranceStatus::class,
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @return array<int, string>
     */
    protected array $dates = [
        'deleted_at',
    ];

    /**
     * Get the user that owns the insurance.
     */
    public function user(): BelongsTo<User, Insurance>
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the insurance coverages for this insurance.
     */
    public function coverages(): HasMany<InsuranceCoverage, Insurance>
    {
        return $this->hasMany(InsuranceCoverage::class);
    }

    /**
     * Check if the insurance is active.
     */
    public function isActive(): bool
    {
        return $this->status === InsuranceStatus::Active;
    }

    /**
     * Check if the insurance is expired.
     */
    public function isExpired(): bool
    {
        return $this->status === InsuranceStatus::Expired;
    }

    /**
     * Get the expiration date as a Carbon instance.
     */
    public function expirationDate(): Attribute<Carbon|null, mixed>
    {
        return Attribute::make(
            get: fn (mixed $value) => $value ? Carbon::parse($value) : null,
        );
    }
}