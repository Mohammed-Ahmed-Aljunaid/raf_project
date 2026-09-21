<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\InsuranceCoverage
 */
class InsuranceCoverageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'insurance_id' => $this->insurance_id,
            'medication_name' => $this->medication_name,
            'generic_name' => $this->generic_name,
            'brand_name' => $this->brand_name,
            'coverage_percentage' => $this->coverage_percentage,
            'copay_amount' => $this->copay_amount,
            'deductible_applicable' => $this->deductible_applicable,
            'prior_authorization_required' => $this->prior_authorization_required,
            'step_therapy_required' => $this->step_therapy_required,
            'quantity_limit' => $this->quantity_limit,
            'quantity_limit_unit' => $this->quantity_limit_unit,
            'notes' => $this->notes,
            'created_at' => $this->dateToIso($this->created_at),
            'updated_at' => $this->dateToIso($this->updated_at),
        ];
    }

    /**
     * Convert a date value to ISO 8601 string.
     *
     * @param  mixed  $date
     * @return string|null
     */
    private function dateToIso($date): ?string
    {
        if ($date === null) {
            return null;
        }

        /** @phpstan-var \Carbon\Carbon $date */
        $date = \Carbon\Carbon::parse($date);

        return $date->toIso8601String();
    }
}