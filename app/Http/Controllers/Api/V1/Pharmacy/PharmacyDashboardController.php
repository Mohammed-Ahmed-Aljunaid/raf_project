<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PharmacyOffer;
use App\Support\ApiResponse;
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
        $pharmacy = Auth::user();

        if (! $pharmacy || ! $pharmacy->hasRole('pharmacy')) {
            return ApiResponse::error('غير مصرح لك بالوصول.', null, 403);
        }

        $pharmacyId = $pharmacy->id;

        $totalAssignedOrders = OrderItem::where('pharmacy_id', $pharmacyId)
            ->distinct('order_id')
            ->count('order_id');

        $pendingPreparation = OrderItem::where('pharmacy_id', $pharmacyId)
            ->whereHas('order', fn ($q) => $q->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Processing]))
            ->distinct('order_id')
            ->count('order_id');

        $completedOrders = OrderItem::where('pharmacy_id', $pharmacyId)
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Completed))
            ->distinct('order_id')
            ->count('order_id');

        $totalEarnings = (float) OrderItem::where('pharmacy_id', $pharmacyId)
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Completed))
            ->sum('total_price');

        $activeIncomingRequests = Order::whereIn('status', [OrderStatus::Pending, OrderStatus::Processing])
            ->whereNull('confirmed_at')
            ->count();

        $mySubmittedOffers = PharmacyOffer::where('pharmacy_id', $pharmacyId)->count();

        $stats = [
            'total_orders' => $totalAssignedOrders,
            'pending_preparation' => $pendingPreparation,
            'completed_orders' => $completedOrders,
            'total_earnings_yr' => round($totalEarnings, 2),
            'currency' => 'YR',
            'incoming_requests' => $activeIncomingRequests,
            'submitted_offers_count' => $mySubmittedOffers,
        ];

        return ApiResponse::success($stats, 'تم جلب إحصائيات لوحة التحكم بنجاح.');
    }

    /**
     * Get recent orders for the pharmacy.
     *
     * GET /api/v1/pharmacy/orders/recent
     */
    public function recentOrders(): JsonResponse
    {
        $pharmacy = Auth::user();

        if (! $pharmacy || ! $pharmacy->hasRole('pharmacy')) {
            return ApiResponse::error('غير مصرح لك بالوصول.', null, 403);
        }

        $recentItems = OrderItem::with(['order', 'medicine'])
            ->where('pharmacy_id', $pharmacy->id)
            ->latest()
            ->limit(10)
            ->get();

        return ApiResponse::success($recentItems, 'تم جلب آخر الطلبات بنجاح.');
    }

    /**
     * Get pending offer requests for the pharmacy.
     *
     * GET /api/v1/pharmacy/offers/pending
     */
    public function pendingOffers(): JsonResponse
    {
        $pharmacy = Auth::user();

        if (! $pharmacy || ! $pharmacy->hasRole('pharmacy')) {
            return ApiResponse::error('غير مصرح لك بالوصول.', null, 403);
        }

        $pending = PharmacyOffer::with(['order', 'items.medicine'])
            ->where('pharmacy_id', $pharmacy->id)
            ->where('status', 'pending')
            ->latest()
            ->limit(15)
            ->get();

        return ApiResponse::success($pending, 'تم جلب العروض المعلقة بنجاح.');
    }

    /**
     * Get unread notifications count for the pharmacy.
     *
     * GET /api/v1/pharmacy/notifications/unread-count
     */
    public function unreadNotificationCount(): JsonResponse
    {
        $pharmacy = Auth::user();

        if (! $pharmacy || ! $pharmacy->hasRole('pharmacy')) {
            return ApiResponse::error('غير مصرح لك بالوصول.', null, 403);
        }

        $unreadCount = $pharmacy->unreadNotifications()->count();

        return ApiResponse::success(['unread_count' => $unreadCount], 'تم جلب عدد الإشعارات غير المقروءة.');
    }
}
