<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\ApiResponse;
use App\Support\GoogleMapsRouteHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * CustomerOrderTrackingController
 *
 * تتبع الطلب اللحظي المباشر ومسار السائق والصيدليات وكود التسليم OTP (الشاشة 13 من دليل المستخدمين).
 */
class CustomerOrderTrackingController extends Controller
{
    /**
     * Get live tracking details for a specific customer order.
     *
     * GET /api/v1/customer/orders/{orderId}/tracking
     */
    public function show(Request $request, int $orderId): JsonResponse
    {
        $customer = $request->user();

        $order = Order::with([
            'deliveryTasks.deliveryEmployee.user',
            'deliveryTasks.pickups.pharmacy',
            'orderItems.pharmacy',
        ])
            ->where('id', $orderId)
            ->where('customer_id', $customer->id)
            ->firstOrFail();

        $activeTask = $order->deliveryTasks->last();

        // 1. تجهيز إحداثيات عنوان العميل الحقيقية فقط (بدون أي إحداثيات وهمية عند الغياب)
        $addressData = $order->delivery_address_snapshot ?? [];
        $custLat = GoogleMapsRouteHelper::parseCoordinate($order->address_latitude ?? ($addressData['latitude'] ?? null));
        $custLng = GoogleMapsRouteHelper::parseCoordinate($order->address_longitude ?? ($addressData['longitude'] ?? null));
        $addressData['latitude'] = $custLat;
        $addressData['longitude'] = $custLng;

        $driverData = null;
        $pickupsData = [];
        $hasOffers = $order->pharmacyOffers()->exists();
        $currentStepText = match ($order->status) {
            OrderStatus::Pending => $hasOffers
                ? 'وصلت عروض أسعار الصيدليات وهي متاحة الآن للمقارنة والاعتماد'
                : 'بانتظار تقديم عروض الأسعار من الصيدليات',
            OrderStatus::Confirmed => 'تم اعتماد العرض وحجز الأدوية، وبانتظار تحرك كابتن التوصيل',
            OrderStatus::Processing => 'جاري تجهيز الطرد الدوائي بالصيدلية',
            OrderStatus::OutForDelivery => 'الأدوية في عهدة الكابتن وفي الطريق إليك الآن',
            OrderStatus::Delivered, OrderStatus::Completed => 'تم تسليم الطلب بنجاح',
            OrderStatus::Cancelled, OrderStatus::Failed => 'تم إلغاء الطلب',
            default => 'قيد المتابعة والمعالجة',
        };

        if ($activeTask) {
            $driverLiveLocation = Cache::get("delivery_task:{$activeTask->id}:driver_location");
            if (! $driverLiveLocation && isset($activeTask->delivery_location['driver_live_location'])) {
                $driverLiveLocation = $activeTask->delivery_location['driver_live_location'];
            }

            // 2. تجميع محطات الصيدليات بالإحداثيات الحقيقية المسجلة لها فقط
            $pickupsData = $activeTask->pickups->map(function ($p, $idx) {
                return $this->formatPickupStop(
                    pharmacy: $p->pharmacy,
                    stopSequence: (int) ($p->stop_sequence ?? ($idx + 1)),
                    pharmacyId: (int) $p->pharmacy_id,
                    status: (string) ($p->status ?? 'pending'),
                    completedAt: $p->completed_at?->toIso8601String(),
                );
            })->values()->toArray();

            // 3. تجهيز بيانات كابتن التوصيل الحقيقي وموقعه المباشر من GPS فقط
            $employee = $activeTask->deliveryEmployee;
            if ($employee) {
                $driverLat = GoogleMapsRouteHelper::parseCoordinate($driverLiveLocation['latitude'] ?? null);
                $driverLng = GoogleMapsRouteHelper::parseCoordinate($driverLiveLocation['longitude'] ?? null);
                $hasLiveLocation = $driverLat !== null && $driverLng !== null;

                $driverData = [
                    'name' => $employee->name,
                    'phone' => $employee->phone,
                    'vehicle_type' => $employee->vehicle_type ?? 'دراجة نارية',
                    'vehicle_plate' => $employee->vehicle_plate,
                    'has_live_location' => $hasLiveLocation,
                    'current_latitude' => $driverLat,
                    'current_longitude' => $driverLng,
                    'heading' => isset($driverLiveLocation['heading']) ? (float) $driverLiveLocation['heading'] : null,
                    'speed' => isset($driverLiveLocation['speed']) ? (float) $driverLiveLocation['speed'] : null,
                    'last_update' => $driverLiveLocation['updated_at'] ?? null,
                    'google_maps_pin_url' => GoogleMapsRouteHelper::buildPinUrl($driverLat, $driverLng),
                ];
            }

            $currentStepText = match ($activeTask->status->value ?? $activeTask->status) {
                'assigned' => 'تم إسناد الطلب للسائق، جاري التحرك للصيدليات',
                'pickup_confirmed' => 'تم استلام الأدوية من الصيدلية، جاري إكمال المحطات',
                'out_for_delivery' => 'الأدوية في عهدة السائق وفي الطريق إليك الآن',
                'delivered' => 'تم تسليم الطلب بنجاح',
                'problem_reported' => 'تجري مراجعة مشكلة استلام عبر غرفة العمليات',
                default => 'قيد المتابعة والتنفيذ',
            };
        }

        // إذا لم تُسجل محطات استلام بعد، نستخرج الصيدليات الفعلية من أصناف الطلب بدون بيانات وهمية
        if (empty($pickupsData)) {
            $pharmacyGroups = $order->orderItems
                ->filter(fn ($it) => ! empty($it->pharmacy_id))
                ->groupBy('pharmacy_id');

            $idx = 0;
            foreach ($pharmacyGroups as $pId => $items) {
                $firstIt = $items->first();
                $pharm = $firstIt?->pharmacy ?? \App\Models\Pharmacy::find($pId);
                if ($pharm) {
                    $pickupsData[] = $this->formatPickupStop(
                        pharmacy: $pharm,
                        stopSequence: $idx + 1,
                        pharmacyId: (int) $pharm->id,
                        status: 'pending',
                        completedAt: null,
                    );
                    $idx++;
                }
            }
        }

        // 4. بناء رابط المسار متعدد المحطات في خرائط Google الحقيقية من الإحداثيات المتاحة فعلياً
        $googleMapsRouteUrl = GoogleMapsRouteHelper::buildRouteUrl(
            driverLat: $driverData['current_latitude'] ?? null,
            driverLng: $driverData['current_longitude'] ?? null,
            pickupStops: $pickupsData,
            destLat: $custLat,
            destLng: $custLng,
        );

        // 5. تجميع تفاصيل كافة الأدوية المعتمدة بالأسعار والكميات والصيدليات المسندة
        $itemsData = $order->orderItems->map(function ($it) {
            $statusVal = $it->item_status instanceof \BackedEnum ? $it->item_status->value : $it->item_status;
            return [
                'id' => $it->id,
                'medicine_name' => $it->medicine_name,
                'quantity' => (int) $it->quantity,
                'unit_price' => (float) $it->unit_price,
                'total_price' => (float) ($it->total_price ?: ($it->unit_price * $it->quantity)),
                'pharmacy_name' => $it->pharmacy?->name ?? 'صيدلية معتمدة',
                'pharmacy_id' => $it->pharmacy_id,
                'status' => $statusVal,
                'status_label' => match ($statusVal) {
                    'reserved' => 'تم الحجز بالصيدلية',
                    'preparing' => 'قيد التجهيز والتغليف',
                    'ready_for_pickup' => 'جاهز للاستلام',
                    'picked_up' => 'تم استلامه بواسطة الكابتن',
                    'delivered' => 'تم التسليم',
                    default => 'مؤكد',
                },
            ];
        })->values()->toArray();

        return ApiResponse::success([
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'current_step' => $currentStepText,
            'delivery_otp' => $order->delivery_otp,
            'total_pickup_points' => $order->total_pickup_points ?? (count($pickupsData) ?: 1),
            'address' => $addressData,
            'driver' => $driverData,
            'pickup_stops' => $pickupsData,
            'google_maps_route_url' => $googleMapsRouteUrl,
            'customer_maps_pin_url' => GoogleMapsRouteHelper::buildPinUrl($custLat, $custLng),
            'items_count' => $order->orderItems->count(),
            'items' => $itemsData,
            'total_amount' => (float) $order->total_amount,
        ], 'تم جلب بيانات تتبع الطلب بنجاح.');
    }

    /**
     * تنسيق بيانات محطة صيدلية واحدة باستخدام إحداثياتها الحقيقية فقط.
     *
     * @return array<string, mixed>
     */
    private function formatPickupStop(
        mixed $pharmacy,
        int $stopSequence,
        int $pharmacyId,
        string $status,
        ?string $completedAt,
    ): array {
        $lat = GoogleMapsRouteHelper::parseCoordinate($pharmacy?->latitude);
        $lng = GoogleMapsRouteHelper::parseCoordinate($pharmacy?->longitude);

        return [
            'stop_sequence' => $stopSequence,
            'pharmacy_id' => $pharmacyId,
            'pharmacy_name' => $pharmacy?->name ?? 'صيدلية معتمدة',
            'district' => $pharmacy?->district,
            'address' => $pharmacy?->address,
            'phone' => $pharmacy?->phone,
            'latitude' => $lat,
            'longitude' => $lng,
            'status' => $status,
            'completed_at' => $completedAt,
            'google_maps_pin_url' => GoogleMapsRouteHelper::buildPinUrl($lat, $lng),
        ];
    }
}
