<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Models\Pharmacy;
use Illuminate\Support\Facades\Auth;

/**
 * Remove an insurance network from a pharmacy's accepted networks.
 */
class RemoveInsuranceAction
{
    /**
     * Handle the request.
     *
     * @param  string  $insuranceName The name of the insurance company to remove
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

        // Check if the insurance is in the list
        $key = array_search(trim($insuranceName), $currentNetworks, true);

        if ($key === false) {
            return [
                'message' => 'Insurance network not found',
                'insurance_networks' => implode(',', $currentNetworks),
            ];
        }

        // Remove the insurance network
        unset($currentNetworks[$key]);

        // Update the pharmacy's insurance_networks field
        $pharmacyModel->update([
            'insurance_networks' => implode(',', $currentNetworks),
        ]);

        return [
            'message' => 'Insurance network removed successfully',
            'insurance_networks' => $pharmacyModel->insurance_networks,
        ];
    }
}