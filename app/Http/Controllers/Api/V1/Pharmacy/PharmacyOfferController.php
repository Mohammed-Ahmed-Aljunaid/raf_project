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
use App\Models\Pharmacy;
use App\Models\PharmacyOffer;
use App\Services\PhasedPharmacySearchService;
use App\Support\ApiResponse;
use App\Support\GoogleMapsRouteHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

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
        $perPage = (int) $request->input('per_page', 15);

        if ($pharmacy instanceof Pharmacy && ! $pharmacy->isAcceptingOrders()) {
            $emptyOrders = Order::query()->whereRaw('1 = 0')->paginate($perPage);

            return ApiResponse::success(
                $emptyOrders,
                'الصيدلية في وضع عدم الاتصال حالياً؛ فعّل استقبال الطلبات لعرض الطلبات الواردة.'
            );
        }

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
            ->paginate($perPage);

        // Transform collection to mask sensitive customer data and provide distance metrics
        $transformed = $orders->getCollection()
            ->map(fn (Order $order) => $this->transformOrderForPharmacy($order, $pharmacy, $searchService))
            ->sortBy(fn ($item) => $item['estimated_distance_km'] ?? 9999)
            ->values();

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

        if ($pharmacy instanceof Pharmacy && ! $pharmacy->isAcceptingOrders()) {
            return ApiResponse::error(
                'لا يمكن استعراض طلبات التسعير الجديدة أثناء إيقاف استقبال الطلبات. فعّل وضع أونلاين أولاً.',
                null,
                403
            );
        }

        $order = Order::with(['orderItems.medicine', 'prescriptions.media', 'prescription.media'])
            ->whereIn('status', [OrderStatus::Pending, OrderStatus::Processing])
            ->whereNull('confirmed_at')
            ->findOrFail($orderId);

        $data = $this->transformOrderForPharmacy($order, $pharmacy, $searchService);

        return ApiResponse::success($data, 'تم جلب تفاصيل الطلب بنجاح.');
    }

    /**
     * Format incoming order details without leaking private customer PII.
     *
     * @return array<string, mixed>
     */
    protected function transformOrderForPharmacy(
        Order $order,
        mixed $pharmacy,
        PhasedPharmacySearchService $searchService
    ): array {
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
        $distanceText = $dist !== null ? ($dist < 1 ? round($dist * 1000).' متر' : "{$dist} كم") : 'نطاق مدينتك';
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
            'offer_validity_minutes' => $validityMinutes = SubmitPharmacyOfferAction::resolveOfferValidityMinutes(),
            'expires_at' => ($order->created_at ?? now())->copy()->addMinutes($validityMinutes)->toIso8601String(),
            'has_insurance' => ! empty($order->insurance_coverage),
            'insurance_network' => $order->insurance_coverage['network_or_plan'] ?? null,
            'insurance_company' => $order->insurance_coverage['network_or_plan'] ?? null,
            'has_prescription' => $order->all_prescriptions->isNotEmpty(),
            'prescription_image_url' => $firstPrescription?->image_url,
            'prescriptions_count' => $order->all_prescriptions->count(),
            'items' => $order->orderItems->map(fn ($item) => [
                'id' => $item->id,
                'order_item_id' => $item->id,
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
        $validityMinutes = SubmitPharmacyOfferAction::resolveOfferValidityMinutes();
        $validityLabel = ($validityMinutes >= 60 && $validityMinutes % 60 === 0)
            ? ((int) ($validityMinutes / 60)).' ساعة'
            : $validityMinutes.' دقيقة';

        return ApiResponse::success(
            $offer,
            "تم تقديم عرض السعر بنجاح، ويسري العرض لمدة {$validityLabel}.",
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

        $query = PharmacyOffer::with([
            'items.medicine',
            'order.orderItems.medicine',
            'order.customer',
            'order.payments',
            'order.deliveryTask.deliveryEmployee',
            'order.deliveryTask.pickups',
        ])
            ->where('pharmacy_id', $pharmacy->id);

        $statusFilter = $request->input('status');
        if ($statusFilter === 'confirmed' || $statusFilter === 'accepted') {
            $query->whereIn('status', [
                'accepted_fully',
                'accepted_partially',
                'confirmed',
                'preparing',
                'ready_for_pickup',
            ])->orderByDesc('updated_at')->latest();
        } elseif ($statusFilter === 'pending' || $statusFilter === 'submitted') {
            $query->where('status', 'submitted')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->latest();
        } else {
            $query->latest();
        }

        $offers = $query->paginate((int) $request->input('per_page', 25));

        $validityMinutes = SubmitPharmacyOfferAction::resolveOfferValidityMinutes();

        $offers->getCollection()->transform(function (PharmacyOffer $offer) use ($pharmacy, $validityMinutes) {
            $order = $offer->order;
            $offerStatus = $offer->status?->value ?? (string) $offer->status;
            $isSubmittedOnly = $offerStatus === 'submitted';

            $deliveryTask = $order?->deliveryTask;
            $pickupStop = $deliveryTask?->pickups?->firstWhere('pharmacy_id', $pharmacy->id);

            $addressParts = $order ? array_filter([
                $order->address_governorate,
                $order->address_district,
                $isSubmittedOnly ? null : $order->address_description,
            ], fn ($v) => is_string($v) && trim($v) !== '') : [];

            $deliveryAddress = ! empty($addressParts)
                ? implode(' - ', $addressParts)
                : ($order?->address_district ?? $order?->address_governorate ?? 'غير محدد');

            $pharmacyOrderItems = $order?->orderItems
                ? $order->orderItems->where('pharmacy_id', $pharmacy->id)->values()
                : collect();

            $pharmacyShare = $pharmacyOrderItems->isNotEmpty()
                ? round((float) $pharmacyOrderItems->sum('total_price'), 2)
                : (float) ($offer->total_medicines_price ?? 0);

            $latestPayment = $order?->relationLoaded('payments')
                ? $order->payments->sortByDesc('id')->first()
                : null;
            $paymentMethod = match ($latestPayment?->method?->value ?? (string) ($latestPayment?->method ?? '')) {
                'wallet' => 'محفظة إلكترونية',
                'insurance' => 'تأمين طبي',
                default => 'الدفع عند الاستلام',
            };

            // Derive live custody status cleanly without mutating the backed-enum 'status' attribute
            $effectiveStatus = $offerStatus;
            $orderStatusValue = $order?->status?->value ?? (string) ($order?->status ?? '');
            if (! $isSubmittedOnly) {
                if (in_array($orderStatusValue, ['delivered', 'completed'], true)) {
                    $effectiveStatus = 'completed';
                } elseif ($pickupStop?->status === 'completed' || $orderStatusValue === 'out_for_delivery') {
                    $effectiveStatus = 'picked_up';
                }
            } else {
                // Mask customer PII until the offer is accepted
                $order?->setRelation('customer', null);
            }

            $pharmacyLat = GoogleMapsRouteHelper::parseCoordinate($pharmacy->latitude ?? null);
            $pharmacyLng = GoogleMapsRouteHelper::parseCoordinate($pharmacy->longitude ?? null);

            $driverLat = null;
            $driverLng = null;
            $driverLastUpdate = null;
            $driverDistanceKm = null;
            $driverEta = null;
            $driverToPharmacyRouteUrl = null;
            $driverPinUrl = null;

            if (! $isSubmittedOnly && $deliveryTask) {
                $driverLiveLocation = Cache::get("delivery_task:{$deliveryTask->id}:driver_location");
                if (! $driverLiveLocation && isset($deliveryTask->delivery_location['driver_live_location'])) {
                    $driverLiveLocation = $deliveryTask->delivery_location['driver_live_location'];
                }

                $driverLat = GoogleMapsRouteHelper::parseCoordinate($driverLiveLocation['latitude'] ?? null);
                $driverLng = GoogleMapsRouteHelper::parseCoordinate($driverLiveLocation['longitude'] ?? null);
                $driverLastUpdate = $driverLiveLocation['updated_at'] ?? null;

                if ($driverLat !== null && $driverLng !== null) {
                    $driverPinUrl = GoogleMapsRouteHelper::buildPinUrl($driverLat, $driverLng);
                    if ($pharmacyLat !== null && $pharmacyLng !== null && ! in_array($effectiveStatus, ['picked_up', 'completed'], true)) {
                        $driverDistanceKm = round(
                            GoogleMapsRouteHelper::distanceKm($driverLat, $driverLng, $pharmacyLat, $pharmacyLng),
                            2
                        );
                        $estMinutes = max(3, (int) round($driverDistanceKm * 3.2));
                        $driverEta = "حوالي {$estMinutes} دقيقة • {$driverDistanceKm} كم";
                        $driverToPharmacyRouteUrl = GoogleMapsRouteHelper::buildRouteUrl(
                            $driverLat,
                            $driverLng,
                            [],
                            $pharmacyLat,
                            $pharmacyLng,
                        );
                    }
                }
            }

            $offer->setAttribute('custody_status', $effectiveStatus);
            $offer->setAttribute('order_status', $orderStatusValue);
            $offer->setAttribute('delivery_address', $deliveryAddress);
            $offer->setAttribute('pharmacy_share', $pharmacyShare);
            $offer->setAttribute('payment_method', $paymentMethod);
            $offer->setAttribute('customer_name', $isSubmittedOnly ? null : $order?->customer?->name);
            $offer->setAttribute('customer_phone', $isSubmittedOnly ? null : $order?->customer?->phone);
            $offer->setAttribute('customer_lat', $isSubmittedOnly || $order?->address_latitude === null ? null : (float) $order->address_latitude);
            $offer->setAttribute('customer_lng', $isSubmittedOnly || $order?->address_longitude === null ? null : (float) $order->address_longitude);
            $offer->setAttribute('pharmacy_lat', $pharmacyLat);
            $offer->setAttribute('pharmacy_lng', $pharmacyLng);
            $offer->setAttribute('pickup_pin', $isSubmittedOnly ? null : $pickupStop?->handover_verification_code);
            $offer->setAttribute('driver_name', $isSubmittedOnly ? null : $deliveryTask?->deliveryEmployee?->name);
            $offer->setAttribute('driver_phone', $isSubmittedOnly ? null : $deliveryTask?->deliveryEmployee?->phone);
            $offer->setAttribute('driver_lat', $driverLat);
            $offer->setAttribute('driver_lng', $driverLng);
            $offer->setAttribute('driver_has_live_location', $driverLat !== null && $driverLng !== null);
            $offer->setAttribute('driver_last_update', $driverLastUpdate);
            $offer->setAttribute('driver_distance_km', $driverDistanceKm);
            $offer->setAttribute('driver_eta', $driverEta);
            $offer->setAttribute('driver_to_pharmacy_route_url', $driverToPharmacyRouteUrl);
            $offer->setAttribute('driver_maps_pin_url', $driverPinUrl);
            $offer->setAttribute('validity_minutes', $validityMinutes);
            if (! $isSubmittedOnly && $pharmacyOrderItems->isNotEmpty()) {
                $offer->setAttribute('selected_items', $pharmacyOrderItems->map(fn ($item) => [
                    'id' => $item->id,
                    'order_item_id' => $item->id,
                    'medicine_id' => $item->medicine_id,
                    'medicine_name' => $item->medicine_name,
                    'concentration' => $item->concentration ?? '',
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'availability_status' => 'available',
                ])->all());
            }

            return $offer;
        });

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
