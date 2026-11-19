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
        // 1. Exclude orders this pharmacy has ALREADY submitted an active offer for (they move to "My Offers" tab)
        // 2. Exclude expired requests (older than 30 minutes)
        $query = Order::with(['orderItems.medicine', 'prescriptions.media', 'prescription.media'])
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::Processing])
            ->whereNull('confirmed_at')
            ->where('created_at', '>=', now()->subMinutes(30));

        if ($pharmacy) {
            $query->whereDoesntHave('pharmacyOffers', function ($q) use ($pharmacy) {
                $q->where('pharmacy_id', $pharmacy->id);
            });
        }

        $orders = $query->latest()
            ->paginate((int) $request->input('per_page', 15));

        // Transform collection to mask sensitive customer data and provide distance metrics
        $transformed = $orders->getCollection()->map(function (Order $order) use ($pharmacy, $searchService) {
            $dist = null;
            $snapshot = $order->delivery_address_snapshot;
            $lat = $snapshot['latitude'] ?? $order->address_latitude;
            $lng = $snapshot['longitude'] ?? $order->address_longitude;

            if ($pharmacy && $pharmacy->latitude && $pharmacy->longitude && $lat && $lng) {
                $dist = round($searchService->calculateHaversineDistance(
                    (float) $pharmacy->latitude,
                    (float) $pharmacy->longitude,
                    (float) $lat,
                    (float) $lng
                ), 2);
            }

            $districtText = $snapshot['district'] ?? ($order->address_district ?? 'صنعاء');
            $distanceText = $dist !== null ? ($dist < 1 ? round($dist * 1000) . ' متر' : "{$dist} كم") : 'نطاق مدينتك';
            $firstPrescription = $order->all_prescriptions->first();

            return [
                'id' => $order->id,
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'governorate' => $snapshot['governorate'] ?? $order->address_governorate,
                'district' => $districtText,
                'customer_district' => $districtText,
                'customer_distance' => $distanceText,
                'estimated_distance_km' => $dist,
                'latitude' => $lat ? (float) $lat : null,
                'longitude' => $lng ? (float) $lng : null,
                'customer_latitude' => $lat ? (float) $lat : null,
                'customer_longitude' => $lng ? (float) $lng : null,
                'delivery_time_preference' => $order->customer_notes,
                'notes' => $order->customer_notes,
                'created_at' => $order->created_at?->toIso8601String(),
                'expires_at' => $order->created_at?->addMinutes(30)->toIso8601String(),
                'has_insurance' => ! empty($order->insurance_coverage),
                'insurance_network' => $order->insurance_coverage['network_or_plan'] ?? null,
                'insurance_company' => $order->insurance_coverage['network_or_plan'] ?? null,
                'has_prescription' => $order->all_prescriptions->isNotEmpty(),
                'prescription_image_url' => $firstPrescription?->image_url,
                'prescriptions_count' => $order->all_prescriptions->count(),
                'items' => $order->orderItems->map(fn ($item) => [
                    'id' => $item->medicine_id,
                    'medicine_id' => $item->medicine_id,
                    'medicine_name' => $item->medicine_name,
                    'concentration' => $item->concentration,
                    'pharmaceutical_form' => $item->pharmaceutical_form,
                    'quantity_requested' => $item->quantity,
                    'quantity' => $item->quantity,
                    'is_prescription_required' => (bool) ($item->medicine?->requires_prescription ?? false),
                    'prescription_required' => (bool) ($item->medicine?->requires_prescription ?? false),
                    'availability_status' => 'available',
                    'unit_price' => (float) ($item->unit_price > 0 ? $item->unit_price : ($item->medicine?->max_price ?? 0)),
                ]),
                'prescriptions' => $order->all_prescriptions->map(fn ($p) => [
                    'id' => $p->id,
                    'image_url' => $p->image_url,
                    'thumb_url' => $p->thumb_url,
                    'estimated_medicine_count' => $p->estimated_medicine_count,
                    'customer_count_not_sure' => (bool) $p->customer_count_not_sure,
                    'notes' => $p->notes,
                ]),
            ];
        })->sortBy(fn ($item) => $item['estimated_distance_km'] ?? 9999)->values();

        $orders->setCollection($transformed);

        return ApiResponse::success($orders, 'تم جلب الطلبات المتاحة في النطاق بنجاح.');
    }

    /**
     * View details of a specific incoming order for quoting (Spec Section 10).
     * Sensitive customer details remain masked while providing prescription images for reading.
     *
     * GET /api/v1/pharmacy/orders/{orderId}
     */
    public function showOrder(
        Request $request,
        int $orderId,
        PhasedPharmacySearchService $searchService
    ): JsonResponse {
        $pharmacy = $request->user();

        $order = Order::with(['orderItems.medicine', 'prescriptions.media', 'prescription.media'])
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::Processing])
            ->whereNull('confirmed_at')
            ->findOrFail($orderId);

        $dist = null;
        $snapshot = $order->delivery_address_snapshot;
        $lat = $snapshot['latitude'] ?? $order->address_latitude;
        $lng = $snapshot['longitude'] ?? $order->address_longitude;

        if ($pharmacy && $pharmacy->latitude && $pharmacy->longitude && $lat && $lng) {
            $dist = round($searchService->calculateHaversineDistance(
                (float) $pharmacy->latitude,
                (float) $pharmacy->longitude,
                (float) $lat,
                (float) $lng
            ), 2);
        }

        $districtText = $snapshot['district'] ?? ($order->address_district ?? 'صنعاء');
        $distanceText = $dist !== null ? ($dist < 1 ? round($dist * 1000) . ' متر' : "{$dist} كم") : 'نطاق مدينتك';
        $firstPrescription = $order->all_prescriptions->first();

        $data = [
            'id' => $order->id,
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'governorate' => $snapshot['governorate'] ?? $order->address_governorate,
            'district' => $districtText,
            'customer_district' => $districtText,
            'customer_distance' => $distanceText,
            'estimated_distance_km' => $dist,
            'latitude' => $lat ? (float) $lat : null,
            'longitude' => $lng ? (float) $lng : null,
            'customer_latitude' => $lat ? (float) $lat : null,
            'customer_longitude' => $lng ? (float) $lng : null,
            'delivery_time_preference' => $order->customer_notes,
            'notes' => $order->customer_notes,
            'created_at' => $order->created_at?->toIso8601String(),
            'expires_at' => $order->created_at?->addMinutes(30)->toIso8601String(),
            'has_insurance' => ! empty($order->insurance_coverage),
            'insurance_network' => $order->insurance_coverage['network_or_plan'] ?? null,
            'insurance_company' => $order->insurance_coverage['network_or_plan'] ?? null,
            'has_prescription' => $order->all_prescriptions->isNotEmpty(),
            'prescription_image_url' => $firstPrescription?->image_url,
            'prescriptions_count' => $order->all_prescriptions->count(),
            'items' => $order->orderItems->map(fn ($item) => [
                'id' => $item->medicine_id,
                'medicine_id' => $item->medicine_id,
                'medicine_name' => $item->medicine_name,
                'concentration' => $item->concentration,
                'pharmaceutical_form' => $item->pharmaceutical_form,
                'quantity_requested' => $item->quantity,
                'quantity' => $item->quantity,
                'is_prescription_required' => (bool) ($item->medicine?->requires_prescription ?? false),
                'prescription_required' => (bool) ($item->medicine?->requires_prescription ?? false),
                'availability_status' => 'available',
                'unit_price' => (float) ($item->unit_price > 0 ? $item->unit_price : ($item->medicine?->max_price ?? 0)),
            ]),
            'prescriptions' => $order->all_prescriptions->map(fn ($p) => [
                'id' => $p->id,
                'image_url' => $p->image_url,
                'thumb_url' => $p->thumb_url,
                'estimated_medicine_count' => $p->estimated_medicine_count,
                'customer_count_not_sure' => (bool) $p->customer_count_not_sure,
                'notes' => $p->notes,
            ]),
        ];

        return ApiResponse::success($data, 'تم جلب تفاصيل الطلب بنجاح.');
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

        $query = PharmacyOffer::with(['items.medicine', 'order.orderItems.medicine', 'order.customer'])
            ->where('pharmacy_id', $pharmacy->id);

        $statusFilter = $request->input('status');
        if ($statusFilter === 'confirmed' || $statusFilter === 'accepted') {
            $query->whereIn('status', ['accepted_fully', 'accepted_partially', 'confirmed', 'preparing', 'ready_for_pickup']);
        } elseif ($statusFilter === 'pending' || $statusFilter === 'submitted') {
            $query->where('status', 'submitted')->where('expires_at', '>', now());
        }

        $offers = $query->latest()
            ->paginate((int) $request->input('per_page', 25));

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
