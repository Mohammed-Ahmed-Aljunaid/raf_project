<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\UpdatePharmacyProfileRequest;
use App\Http\Resources\PharmacyResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * PharmacyProfileController handles pharmacy profile management.
 */
class PharmacyProfileController extends Controller
{
    /**
     * Get the authenticated pharmacy's profile.
     *
     * GET /api/v1/pharmacy/profile
     */
    public function show(): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // Return the pharmacy resource
        return (new PharmacyResource($pharmacy))
                    ->response()
                    ->setStatusCode(200);
    }

    /**
     * Update the authenticated pharmacy's profile.
     *
     * PUT /api/v1/pharmacy/profile
     */
    public function update(UpdatePharmacyProfileRequest $request): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // Update the pharmacy profile with validated data
        $pharmacy->update($request->validated());

        // Return the updated pharmacy resource
        return (new PharmacyResource($pharmacy->fresh()))
                    ->response()
                    ->setStatusCode(200);
    }
}