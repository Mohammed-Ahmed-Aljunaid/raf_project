<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\UpdatePharmacyWorkingHoursRequest;
use App\Models\Pharmacy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
    public function show(Request $request): JsonResponse
    {
        $pharmacy = $request->user() ?? Auth::user();

        if (! $pharmacy instanceof Pharmacy) {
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
        $pharmacy = $request->user() ?? Auth::user();

        if (! $pharmacy instanceof Pharmacy) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $pharmacy->update($request->validated());
        $pharmacy->refresh();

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
    public function toggleOrderAcceptance(Request $request): JsonResponse
    {
        $pharmacy = $request->user() ?? Auth::user();

        if (! $pharmacy instanceof Pharmacy) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $validated = $request->validate([
            'order_acceptance' => ['nullable', 'boolean'],
        ]);

        $newAcceptance = array_key_exists('order_acceptance', $validated)
            ? (bool) $validated['order_acceptance']
            : ! $pharmacy->order_acceptance;

        $pharmacy->update([
            'order_acceptance' => $newAcceptance,
        ]);

        return response()->json([
            'success' => true,
            'message' => $newAcceptance
                ? 'تم تفعيل استقبال الطلبات بنجاح.'
                : 'تم تعليق استقبال الطلبات مؤقتاً.',
            'order_acceptance' => (bool) $pharmacy->fresh()->order_acceptance,
        ], 200);
    }
}
