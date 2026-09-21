<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Models\Insurance;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Verify the validity and status of an insurance for a given user.
 *
 * This action checks if the insurance exists, belongs to the user, and is active
 * (not expired or cancelled). It returns the insurance details if valid, or an
 * error if not.
 */
class VerifyInsuranceAction
{
    /**
     * Handle the verification request.
     *
     * @param  int  $userId The ID of the user whose insurance is being verified
     * @param  int  $insuranceId The ID of the insurance to verify
     * @return array<string, mixed> An associative array with either:
     *                              - 'insurance' => Insurance model instance (if valid)
     *                              - 'error' => string error message (if invalid)
     */
    public function execute(int $userId, int $insuranceId): array
    {
        // Find the insurance by ID and ensure it belongs to the user
        $insurance = Insurance::where('id', $insuranceId)
            ->where('user_id', $userId)
            ->first();

        // If no insurance found, return an error
        if (!$insurance) {
            return [
                'error' => 'Insurance not found or does not belong to the user',
            ];
        }

        // Check if the insurance is active (not expired or cancelled)
        if (!$insurance->isActive()) {
            // Determine the specific reason for inactivity
            if ($insurance->isExpired()) {
                return [
                    'error' => 'Insurance has expired',
                ];
            }

            // If not expired, it might be cancelled or pending
            return [
                'error' => 'Insurance is not active',
            ];
        }

        // If we reach here, the insurance is valid and active
        return [
            'insurance' => $insurance,
        ];
    }
}