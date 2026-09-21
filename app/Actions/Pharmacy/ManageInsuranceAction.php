<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Models\Insurance;
use App\Models\InsuranceCoverage;
use Illuminate\Support\Facades\Auth;

/**
 * Manage pharmacy insurance coverage.
 *
 * This action handles creating or updating insurance coverage details for a specific medication
 * under a pharmacy's insurance policy.
 */
class ManageInsuranceAction
{
    /**
     * Handle the request.
     *
     * @param array<string, mixed> $validatedData The validated data from the request
     * @return array<string, mixed> An associative array with either:
     *                              - 'insuranceCoverage' => InsuranceCoverage model instance (if successful)
     *                              - 'error' => string error message (if failed)
     */
    public function execute(array $validatedData): array
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return [
                'error' => 'Unauthorized',
            ];
        }

        // Find the insurance by ID and ensure it belongs to the pharmacy
        $insurance = Insurance::where('id', $validatedData['insurance_id'])
            ->where('user_id', $pharmacy->id)
            ->first();

        // If no insurance found, return an error
        if (!$insurance) {
            return [
                'error' => 'Insurance not found or does not belong to the pharmacy',
            ];
        }

        // Check if a coverage for the same medication already exists (by medication_name and insurance_id)
        // We'll update if exists, otherwise create new.
        $existingCoverage = InsuranceCoverage::where('insurance_id', $insurance->id)
            ->where('medication_name', $validatedData['medication_name'])
            ->first();

        if ($existingCoverage) {
            // Update existing coverage
            $existingCoverage->update([
                'generic_name' => $validatedData['generic_name'] ?? null,
                'brand_name' => $validatedData['brand_name'] ?? null,
                'coverage_percentage' => $validatedData['coverage_percentage'],
                'copay_amount' => $validatedData['copay_amount'] ?? null,
                'deductible_applicable' => $validatedData['deductible_applicable'] ?? false,
                'prior_authorization_required' => $validatedData['prior_authorization_required'] ?? false,
                'step_therapy_required' => $validatedData['step_therapy_required'] ?? false,
                'quantity_limit' => $validatedData['quantity_limit'] ?? null,
                'quantity_limit_unit' => $validatedData['quantity_limit_unit'] ?? null,
                'notes' => $validatedData['notes'] ?? null,
            ]);

            return [
                'insuranceCoverage' => $existingCoverage->fresh(),
            ];
        } else {
            // Create new coverage
            $coverage = InsuranceCoverage::create([
                'insurance_id' => $insurance->id,
                'medication_name' => $validatedData['medication_name'],
                'generic_name' => $validatedData['generic_name'] ?? null,
                'brand_name' => $validatedData['brand_name'] ?? null,
                'coverage_percentage' => $validatedData['coverage_percentage'],
                'copay_amount' => $validatedData['copay_amount'] ?? null,
                'deductible_applicable' => $validatedData['deductible_applicable'] ?? false,
                'prior_authorization_required' => $validatedData['prior_authorization_required'] ?? false,
                'step_therapy_required' => $validatedData['step_therapy_required'] ?? false,
                'quantity_limit' => $validatedData['quantity_limit'] ?? null,
                'quantity_limit_unit' => $validatedData['quantity_limit_unit'] ?? null,
                'notes' => $validatedData['notes'] ?? null,
            ]);

            return [
                'insuranceCoverage' => $coverage->fresh(),
            ];
        }
    }
}