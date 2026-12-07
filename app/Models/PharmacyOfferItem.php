<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OfferItemAvailability;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PharmacyOfferItem model representing an individual medicine item in a pharmacy offer.
 */
class PharmacyOfferItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'pharmacy_offer_id',
        'medicine_id',
        'medicine_name',
        'availability_status',
        'available_quantity',
        'unit_price',
        'is_alternative',
        'suggested_alternative_id',
        'alternative_description',
        'expiration_date',
        'is_insurance_covered',
        'insurance_coverage_amount',
        'customer_share_amount',
        'pharmacist_notes',
        'is_selected_by_customer',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'availability_status' => OfferItemAvailability::class,
            'available_quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'is_alternative' => 'boolean',
            'expiration_date' => 'date',
            'is_insurance_covered' => 'boolean',
            'insurance_coverage_amount' => 'decimal:2',
            'customer_share_amount' => 'decimal:2',
            'is_selected_by_customer' => 'boolean',
        ];
    }

    /**
     * Get the pharmacy offer this item belongs to.
     */
    public function pharmacyOffer(): BelongsTo
    {
        return $this->belongsTo(PharmacyOffer::class);
    }

    /**
     * Get the requested medicine.
     */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * Get the suggested alternative medicine if any.
     */
    public function suggestedAlternative(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'suggested_alternative_id');
    }
}
