<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Enums\OrderStatus;
use App\Enums\PharmacyOfferStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pharmacy;
use App\Models\PharmacyOffer;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * PharmacyDashboardController handles dashboard statistics for pharmacies.
 */
class PharmacyDashboardController extends Controller
{
    /**
     * Get the authenticated pharmacy actor cleanly without forcing Spatie role rows.
     */
    private function authenticatedPharmacy(?Request $request = null): ?Pharmacy
    {
        $actor = $request?->user() ?? Auth::user();

        return $actor instanceof Pharmacy ? $actor : null;
    }

    /**
     * Count incoming open orders available for quoting when the pharmacy is accepting orders.
     */
    private function countIncomingRequestsForPharmacy(Pharmacy $pharmacy): int
    {
        if (! $pharmacy->isAcceptingOrders()) {
            return 0;
        }

        return Order::whereIn('status', [OrderStatus::Pending, OrderStatus::Processing])
            ->whereNull('confirmed_at')
            ->where('created_at', '>=', now()->subMinutes(30))
            ->whereDoesntHave('pharmacyOffers', fn ($q) => $q->where('pharmacy_id', $pharmacy->id))
            ->count();
    }

    /**
     * Get pharmacy dashboard statistics.
     *
     * GET /api/v1/pharmacy/dashboard/stats
     */
    public function stats(Request $request): JsonResponse
    {
        $pharmacy = $this->authenticatedPharmacy($request);
        if (! $pharmacy) {
            return ApiResponse::error('غير مصرح لك بالوصول.', null, 403);
        }

        $pharmacyId = $pharmacy->id;
        $earnedStatuses = [
            OrderStatus::Delivered->value,
            OrderStatus::Completed->value,
        ];

        $totalAssignedOrders = OrderItem::where('pharmacy_id', $pharmacyId)
            ->where('item_status', '!=', 'cancelled')
            ->distinct('order_id')
            ->count('order_id');

        $totalOrdersToday = OrderItem::where('pharmacy_id', $pharmacyId)
            ->where('item_status', '!=', 'cancelled')
            ->whereDate('created_at', today())
            ->distinct('order_id')
            ->count('order_id');

        $pendingPreparation = OrderItem::where('pharmacy_id', $pharmacyId)
            ->where('item_status', '!=', 'cancelled')
            ->whereHas('order', fn ($q) => $q->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Processing]))
            ->distinct('order_id')
            ->count('order_id');

        $completedOrders = OrderItem::where('pharmacy_id', $pharmacyId)
            ->where('item_status', '!=', 'cancelled')
            ->whereHas('order', fn ($q) => $q->whereIn('status', $earnedStatuses))
            ->distinct('order_id')
            ->count('order_id');

        $totalEarnings = (float) OrderItem::where('pharmacy_id', $pharmacyId)
            ->where('item_status', '!=', 'cancelled')
            ->whereHas('order', fn ($q) => $q->whereIn('status', $earnedStatuses))
            ->sum('total_price');

        $todaySales = (float) OrderItem::where('pharmacy_id', $pharmacyId)
            ->where('item_status', '!=', 'cancelled')
            ->whereHas('order', fn ($q) => $q
                ->whereIn('status', $earnedStatuses)
                ->whereDate('updated_at', today())
            )
            ->sum('total_price');

        $activeIncomingRequests = $this->countIncomingRequestsForPharmacy($pharmacy);

        $mySubmittedOffers = PharmacyOffer::where('pharmacy_id', $pharmacyId)->count();

        $stats = [
            'total_orders' => $totalAssignedOrders,
            'total_orders_today' => $totalOrdersToday,
            'pending_preparation' => $pendingPreparation,
            'ready_for_pickup_count' => $pendingPreparation,
            'completed_orders' => $completedOrders,
            'total_earnings_yr' => round($totalEarnings, 2),
            'today_sales' => round($todaySales, 2),
            'daily_sales' => round($todaySales, 2),
            'currency' => 'YR',
            'incoming_requests' => $activeIncomingRequests,
            'pending_quotes_count' => $activeIncomingRequests,
            'pending_orders_count' => $activeIncomingRequests,
            'submitted_offers_count' => $mySubmittedOffers,
        ];

        return ApiResponse::success($stats, 'تم جلب إحصائيات لوحة التحكم بنجاح.');
    }

    /**
     * Get recent orders for the pharmacy.
     *
     * GET /api/v1/pharmacy/orders/recent
     */
    public function recentOrders(Request $request): JsonResponse
    {
        $pharmacy = $this->authenticatedPharmacy($request);
        if (! $pharmacy) {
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
    public function pendingOffers(Request $request): JsonResponse
    {
        $pharmacy = $this->authenticatedPharmacy($request);
        if (! $pharmacy) {
            return ApiResponse::error('غير مصرح لك بالوصول.', null, 403);
        }

        $pending = PharmacyOffer::with(['order', 'items.medicine'])
            ->where('pharmacy_id', $pharmacy->id)
            ->where('status', PharmacyOfferStatus::Submitted->value)
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->latest()
            ->limit(15)
            ->get();

        return ApiResponse::success($pending, 'تم جلب العروض المعلقة بنجاح.');
    }

    /**
     * Get actionable pending requests count for the pharmacy badge without querying non-existent notifications table.
     *
     * GET /api/v1/pharmacy/notifications/unread-count
     */
    public function unreadNotificationCount(Request $request): JsonResponse
    {
        $pharmacy = $this->authenticatedPharmacy($request);
        if (! $pharmacy) {
            return ApiResponse::error('غير مصرح لك بالوصول.', null, 403);
        }

        $pendingIncoming = $this->countIncomingRequestsForPharmacy($pharmacy);

        $pendingPreparation = OrderItem::where('pharmacy_id', $pharmacy->id)
            ->where('item_status', '!=', 'cancelled')
            ->whereHas('order', fn ($q) => $q->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Processing]))
            ->distinct('order_id')
            ->count('order_id');

        return ApiResponse::success([
            'unread_count' => $pendingIncoming + $pendingPreparation,
            'pending_incoming' => $pendingIncoming,
            'pending_preparation' => $pendingPreparation,
        ], 'تم جلب عدد التنبيهات التشغيلية بنجاح.');
    }
}
