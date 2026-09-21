<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\AddInsuranceNetworkRequest;
use App\Http\Requests\Pharmacy\RemoveInsuranceNetworkRequest;
use App\Actions\Pharmacy\AddInsuranceAction;
use App\Actions\Pharmacy\RemoveInsuranceAction;
use App\Http\Resources\PharmacyResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;

/**
 * Insurance Controller for Pharmacy.
 *
 * Handles management of insurance networks that a pharmacy accepts.
 */
class InsuranceController extends Controller
{
    /**
     * Add an insurance network to the pharmacy's accepted networks.
     *
     * @return JsonResponse
     */
    public function addInsuranceNetwork(AddInsuranceNetworkRequest $request, AddInsuranceAction $action): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // Get the insurance name from the validated request
        $insuranceName = $request->input('insurance_name');

        // Execute the action to add the insurance network
        $result = $action->execute($insuranceName);

        // Check if the action returned an error
        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error'],
            ], 400);
        }

        // Return the updated pharmacy resource
        return (new PharmacyResource($pharmacy->fresh()))
                    ->response()
                    ->setStatusCode(200);
    }

    /**
     * Remove an insurance network from the pharmacy's accepted networks.
     *
     * @return JsonResponse
     */
    public function removeInsuranceNetwork(RemoveInsuranceNetworkRequest $request, RemoveInsuranceAction $action): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // Get the insurance name from the validated request
        $insuranceName = $request->input('insurance_name');

        // Execute the action to remove the insurance network
        $result = $action->execute($insuranceName);

        // Check if the action returned an error
        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error'],
            ], 400);
        }

        // Return the updated pharmacy resource
        return (new PharmacyResource($pharmacy->fresh()))
                    ->response()
                    ->setStatusCode(200);
    }

    /**
     * Get the list of insurance networks accepted by the pharmacy.
     *
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // Return the pharmacy resource (which includes the insurance_networks field)
        return (new PharmacyResource($pharmacy))
                    ->response()
                    ->setStatusCode(200);
    }
}