<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Pharmacy;

use App\Actions\Pharmacy\ConfirmPharmacyReservationAction;
use App\Actions\Pharmacy\ReportMedicineStockoutAction;
use App\Actions\Pharmacy\SubmitPharmacyOfferAction;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pharmacy\SubmitPharmacyOfferRequest;
use App\Models\Order;
use App\Models\PharmacyOffer;
use App\Services\PhasedPharmacySearchService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * PharmacyOfferController
 *
 * Handles pharmacy quote submissions, incoming request discovery, and offer management.
 * (Spec Sections 8-12).
 */
class PharmacyOfferController extends Controller
{
    /**
     * View nearby order requests eligible for quoting (Spec Section 10, Point 34).
     * Sensitive customer information (name, phone, exact street) is strictly obscured.
     *
     * GET /api/v1/pharmacy/orders/incoming
     */
    public function incomingRequests(
        Request $request,
        PhasedPharmacySearchService $searchService
    ): JsonResponse {
        $pharmacy = $request->user();

        // Retrieve orders waiting for pharmacy offers
        $orders = Order::with(['orderItems.medicine', 'prescriptions'])
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::Processing])
            ->whereNull('confirmed_at')
            ->latest()
            ->paginate((int) $request->input('per_page', 15));

        // Transform collection to mask sensitive customer data
        $orders->getCollection()->transform(function (Order $order) use ($pharmacy, $searchService) {
            $dist = null;
            $snapshot = $order->delivery_address_snapshot;
            if ($pharmacy && $pharmacy->latitude && $pharmacy->longitude && is_array($snapshot) && isset($snapshot['latitude'], $snapshot['longitude'])) {
                $dist = round($searchService->calculateHaversineDistance(
                    (float) $pharmacy->latitude,
                    (float) $pharmacy->longitude,
                    (float) $snapshot['latitude'],
                    (float) $snapshot['longitude']
                ), 2);
            }

            return [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'governorate' => $snapshot['governorate'] ?? null,
                'district' => $snapshot['district'] ?? null,
                'estimated_distance_km' => $dist,
                'delivery_time_preference' => $order->customer_notes,
                'created_at' => $order->created_at?->toIso8601String(),
                'has_insurance' => ! empty($order->insurance_coverage),
                'insurance_network' => $order->insurance_coverage['network_or_plan'] ?? null,
                'items' => $order->orderItems->map(fn ($item) => [
                    'medicine_id' => $item->medicine_id,
                    'medicine_name' => $item->medicine_name,
                    'concentration' => $item->concentration,
                    'pharmaceutical_form' => $item->pharmaceutical_form,
                    'quantity_requested' => $item->quantity,
                ]),
                'prescriptions_count' => $order->prescriptions->count(),
            ];
        });

        return ApiResponse::success($orders, 'تم جلب الطلبات المتاحة في النطاق بنجاح.');
    }

    /**
     * Submit an itemized quote for an order (Spec Section 10).
     *
     * POST /api/v1/pharmacy/orders/{orderId}/submit-offer
     */
    public function submitOffer(
        SubmitPharmacyOfferRequest $request,
        int $orderId,
        SubmitPharmacyOfferAction $action
    ): JsonResponse {
        $order = Order::findOrFail($orderId);
        $pharmacyUser = $request->user();

        $offer = $action->execute($pharmacyUser, $order, $request->validated());

        return ApiResponse::success(
            $offer,
            'تم تقديم عرض السعر بنجاح، ويسري العرض لمدة 30 دقيقة.',
            201
        );
    }

    /**
     * View offers submitted by the authenticated pharmacy.
     *
     * GET /api/v1/pharmacy/offers
     */
    public function myOffers(Request $request): JsonResponse
    {
        $pharmacy = $request->user();

        $offers = PharmacyOffer::with(['items.medicine', 'order'])
            ->where('pharmacy_id', $pharmacy->id)
            ->latest()
            ->paginate((int) $request->input('per_page', 15));

        return ApiResponse::success($offers, 'تم جلب عروض الصيدلية بنجاح.');
    }

    /**
     * Confirm medicine reservation for this pharmacy (Spec Section 11, Point 44).
     *
     * POST /api/v1/pharmacy/orders/{orderId}/confirm-reservation
     */
    public function confirmReservation(
        Request $request,
        int $orderId,
        ConfirmPharmacyReservationAction $action
    ): JsonResponse {
        $pharmacy = $request->user();
        $result = $action->execute($pharmacy, $orderId, $request->all());

        return ApiResponse::success($result, 'تم تأكيد حجز الأدوية بنجاح.');
    }

    /**
     * Report sudden medicine stockout after confirmation (Spec Section 12, Point 45).
     *
     * POST /api/v1/pharmacy/orders/{orderId}/report-stockout
     */
    public function reportStockout(
        Request $request,
        int $orderId,
        ReportMedicineStockoutAction $action
    ): JsonResponse {
        $validated = $request->validate([
            'order_item_id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $pharmacy = $request->user();
        $result = $action->execute($pharmacy, $orderId, (int) $validated['order_item_id'], $validated['reason']);

        return ApiResponse::success($result, 'تم تسجيل عجز الصنف وإشعار غرفة العمليات.');
    }
}
