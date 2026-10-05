<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\UpdatePharmacyWorkingHoursRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * PharmacyWorkingHoursController handles pharmacy working hours and order acceptance.
 */
class PharmacyWorkingHoursController extends Controller
{
    /**
     * Get the pharmacy's working hours and order acceptance status.
     *
     * GET /api/v1/pharmacy/working-hours
     */
    public function show(): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (! $pharmacy || ! $pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        return response()->json([
            'working_hours' => $pharmacy->working_hours,
            'order_acceptance' => $pharmacy->order_acceptance,
        ], 200);
    }

    /**
     * Update the pharmacy's working hours and order acceptance status.
     *
     * PUT /api/v1/pharmacy/working-hours
     */
    public function updateWorkingHours(UpdatePharmacyWorkingHoursRequest $request): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (! $pharmacy || ! $pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // Update the pharmacy's working hours and order acceptance
        $pharmacy->update($request->validated());

        return response()->json([
            'working_hours' => $pharmacy->working_hours,
            'order_acceptance' => $pharmacy->order_acceptance,
        ], 200);
    }

    /**
     * Toggle the pharmacy's order acceptance status.
     *
     * PUT /api/v1/pharmacy/order-acceptance
     */
    public function toggleOrderAcceptance(): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (! $pharmacy || ! $pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // Toggle the order acceptance
        $pharmacy->update([
            'order_acceptance' => ! $pharmacy->order_acceptance,
        ]);

        return response()->json([
            'order_acceptance' => $pharmacy->order_acceptance,
        ], 200);
    }
}
