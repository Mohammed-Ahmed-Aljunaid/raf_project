<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Models\Pharmacy;
use Illuminate\Support\Facades\Auth;

/**
 * Add an insurance network to a pharmacy's accepted networks.
 */
class AddInsuranceAction
{
    /**
     * Handle the request.
     *
     * @param  string  $insuranceName The name of the insurance company to add
     * @return array<string, mixed>
     */
    public function execute(string $insuranceName): array
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return [
                'error' => 'Unauthorized',
            ];
        }

        // Get the pharmacy model instance
        $pharmacyModel = Pharmacy::find($pharmacy->id);

        if (!$pharmacyModel) {
            return [
                'error' => 'Pharmacy not found',
            ];
        }

        // Get current insurance networks
        $currentNetworks = $pharmacyModel->insurance_networks
            ? explode(',', $pharmacyModel->insurance_networks)
            : [];

        // Trim each network and remove empty values
        $currentNetworks = array_map('trim', $currentNetworks);
        $currentNetworks = array_filter($currentNetworks, fn($net) => $net !== '');

        // Check if the insurance is already in the list
        if (in_array(trim($insuranceName), $currentNetworks, true)) {
            return [
                'message' => 'Insurance network already exists',
                'insurance_networks' => implode(',', $currentNetworks),
            ];
        }

        // Add the new insurance network
        $currentNetworks[] = trim($insuranceName);

        // Update the pharmacy's insurance_networks field
        $pharmacyModel->update([
            'insurance_networks' => implode(',', $currentNetworks),
        ]);

        return [
            'message' => 'Insurance network added successfully',
            'insurance_networks' => $pharmacyModel->insurance_networks,
        ];
    }
}