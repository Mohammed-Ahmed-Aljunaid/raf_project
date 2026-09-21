<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * InsuranceCoverage model.
 *
 * Represents the coverage details for a specific medication under an insurance plan.
 * This tracks what portion of the medication cost is covered by the insurance,
 * any copay, deductible, or other patient responsibility.
 */
class InsuranceCoverage extends Model
{
    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'insurance_id',
        'medication_name',
        'generic_name',
        'brand_name',
        'coverage_percentage',
        'copay_amount',
        'deductible_applicable',
        'prior_authorization_required',
        'step_therapy_required',
        'quantity_limit',
        'quantity_limit_unit',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'insurance_id' => 'integer',
            'medication_name' => 'string',
            'generic_name' => 'string',
            'brand_name' => 'string',
            'coverage_percentage' => 'decimal:2', // Percentage (0-100)
            'copay_amount' => 'decimal:2', // Fixed copay amount
            'deductible_applicable' => 'boolean',
            'prior_authorization_required' => 'boolean',
            'step_therapy_required' => 'boolean',
            'quantity_limit' => 'integer',
            'quantity_limit_unit' => 'string',
            'notes' => 'string',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the insurance that this coverage belongs to.
     */
    public function insurance(): BelongsTo
    {
        return $this->belongsTo(Insurance::class);
    }

    /**
     * Determine if the medication is fully covered (100% coverage, no copay).
     */
    public function isFullyCovered(): bool
    {
        return $this->coverage_percentage >= 100 && $this->copay_amount === 0;
    }

    /**
     * Calculate the patient responsibility for a given medication cost.
     *
     * @param float $medicationCost The total cost of the medication
     * @return float The amount the patient needs to pay
     */
    public function calculatePatientResponsibility(float $medicationCost): float
    {
        // Apply coverage percentage
        $coveredAmount = $medicationCost * ($this->coverage_percentage / 100);
        $patientResponsibility = $medicationCost - $coveredAmount;

        // Apply copay if applicable (copay is usually a fixed amount per prescription)
        if ($this->copay_amount > 0) {
            // Typically, the patient pays the copay, and insurance covers the rest up to the medication cost
            // But we need to check the insurance plan's rules. For simplicity, we'll assume copay is applied after coverage.
            // However, common practice: patient pays copay, insurance covers the remainder (if any) up to the medication cost.
            // We'll implement a simple model: patient pays min(copay, medication cost) after deductible if applicable.
            // For now, we'll just add the copay to the patient responsibility (this is simplistic and may need adjustment based on actual insurance rules).
            $patientResponsibility = $this->copay_amount;
        }

        // Ensure patient responsibility is not negative
        return max(0, $patientResponsibility);
    }

    /**
     * Check if prior authorization is required for this medication.
     */
    public function requiresPriorAuthorization(): bool
    {
        return $this->prior_authorization_required;
    }

    /**
     * Check if step therapy is required for this medication.
     */
    public function requiresStepTherapy(): bool
    {
        return $this->step_therapy_required;
    }

    /**
     * Get the quantity limit for this medication (if any).
     */
    public function getQuantityLimit(): ?array
    {
        if ($this->quantity_limit === null || $this->quantity_limit_unit === null) {
            return null;
        }

        return [
            'quantity' => $this->quantity_limit,
            'unit' => $this->quantity_limit_unit,
        ];
    }
}