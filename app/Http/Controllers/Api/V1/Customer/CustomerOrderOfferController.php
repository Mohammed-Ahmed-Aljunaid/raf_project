<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Actions\Customer\AcceptPharmacyOfferAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\SelectPharmacyOffersRequest;
use App\Models\Order;
use App\Services\OfferComparisonEngineService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CustomerOrderOfferController
 *
 * Handles offer comparison and order splitting for customers (Spec Sections 10-12).
 */
class CustomerOrderOfferController extends Controller
{
    /**
     * Get incoming pharmacy offers and comparison strategies for an order.
     *
     * GET /api/v1/customer/orders/{orderId}/offers
     */
    public function getOffers(
        Request $request,
        int $orderId,
        OfferComparisonEngineService $comparisonEngine
    ): JsonResponse {
        $order = Order::where('customer_id', $request->user()->id)->findOrFail($orderId);

        $comparison = $comparisonEngine->compareOffers($order);

        return ApiResponse::success($comparison, 'تم جلب ومقارنة عروض الأسعار بنجاح.');
    }

    /**
     * Select offers, split order across pharmacies, and confirm order (Spec Section 11-12).
     *
     * POST /api/v1/customer/orders/{orderId}/select-offers
     */
    public function selectOffers(
        SelectPharmacyOffersRequest $request,
        int $orderId,
        AcceptPharmacyOfferAction $action
    ): JsonResponse {
        $order = Order::where('customer_id', $request->user()->id)->findOrFail($orderId);

        $confirmedOrder = $action->execute(
            $order,
            $request->user(),
            $request->validated('selections')
        );

        return ApiResponse::success(
            $confirmedOrder,
            'تم تأكيد الطلب وحجز الأدوية بنجاح.',
            200
        );
    }
}
