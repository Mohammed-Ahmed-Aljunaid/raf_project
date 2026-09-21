<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\ManageInsuranceRequest;
use App\Actions\Pharmacy\ManageInsuranceAction;
use App\Http\Resources\InsuranceCoverageResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * PharmacyInsuranceCoverageController handles managing insurance coverage details
 * for medications under a pharmacy's insurance policies.
 */
class PharmacyInsuranceCoverageController extends Controller
{
    /**
     * Store or update insurance coverage for a medication.
     *
     * POST /api/v1/pharmacy/insurance-coverages
     */
    public function store(
        ManageInsuranceRequest $request,
        ManageInsuranceAction $action
    ): JsonResponse {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy (already checked in request, but double-check)
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // Execute the action to manage insurance coverage
        $result = $action->execute($request->validated());

        // Check if the action returned an error
        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error'],
            ], 400);
        }

        // Return the insurance coverage resource
        return (new InsuranceCoverageResource($result['insuranceCoverage']))
                    ->response()
                    ->setStatusCode(201);
    }

    /**
     * List insurance coverages for a specific insurance policy.
     *
     * GET /api/v1/pharmacy/insurances/{insurance}/coverages
     */
    public function index(
        int $insuranceId
    ): JsonResponse {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // Find the insurance by ID and ensure it belongs to the pharmacy
        $insurance = \App\Models\Insurance::where('id', $insuranceId)
            ->where('user_id', $pharmacy->id)
            ->first();

        // If no insurance found, return an error
        if (!$insurance) {
            return response()->json([
                'message' => 'Insurance not found or does not belong to the pharmacy',
            ], 404);
        }

        // Get all coverages for this insurance
        $coverages = $insurance->coverages()->get();

        // Return collection of insurance coverage resources
        return InsuranceCoverageResource::collection($coverages)
                    ->response()
                    ->setStatusCode(200);
    }
}