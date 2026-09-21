<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * PharmacyDashboardController handles dashboard statistics for pharmacies.
 */
class PharmacyDashboardController extends Controller
{
    /**
     * Get pharmacy dashboard statistics.
     *
     * GET /api/v1/pharmacy/dashboard/stats
     */
    public function stats(): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // TODO: Implement actual logic for dashboard stats
        // For now, return placeholder data
        $stats = [
            'total_orders' => 0,
            'pending_orders' => 0,
            'completed_orders' => 0,
            'total_earnings' => 0.0,
            'new_offer_requests' => 0,
        ];

        return response()->json($stats, 200);
    }

    /**
     * Get recent orders for the pharmacy.
     *
     * GET /api/v1/pharmacy/orders/recent
     */
    public function recentOrders(): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // TODO: Implement actual logic for recent orders
        // For now, return empty array
        return response()->json([], 200);
    }

    /**
     * Get pending offer requests for the pharmacy.
     *
     * GET /api/v1/pharmacy/offers/pending
     */
    public function pendingOffers(): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // TODO: Implement actual logic for pending offers
        // For now, return empty array
        return response()->json([], 200);
    }

    /**
     * Get unread notifications count for the pharmacy.
     *
     * GET /api/v1/pharmacy/notifications/unread-count
     */
    public function unreadNotificationCount(): JsonResponse
    {
        // Get the authenticated pharmacy user
        $pharmacy = Auth::user();

        // Ensure the user is a pharmacy
        if (!$pharmacy || !$pharmacy->hasRole('pharmacy')) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        // TODO: Implement actual logic for unread notifications
        // For now, return 0
        return response()->json(['count' => 0], 200);
    }
}