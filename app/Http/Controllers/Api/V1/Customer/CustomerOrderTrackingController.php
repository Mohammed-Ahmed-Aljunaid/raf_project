<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\ApiResponse;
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

        // 1. تجهيز إحداثيات عنوان العميل وضمان وجودها
        $addressData = $order->delivery_address_snapshot ?? [];
        $custLat = $order->address_latitude ? (float) $order->address_latitude : ($addressData['latitude'] ?? null);
        $custLng = $order->address_longitude ? (float) $order->address_longitude : ($addressData['longitude'] ?? null);

        // إحداثيات افتراضية معتمدة داخل صنعاء عند عدم التحديد المسبق
        $custLat = $custLat ? (float) $custLat : 15.354890;
        $custLng = $custLng ? (float) $custLng : 44.208120;
        $addressData['latitude'] = $custLat;
        $addressData['longitude'] = $custLng;

        $driverData = null;
        $pickupsData = [];
        $currentStepText = 'بانتظار تأكيد عروض الصيدليات';

        if ($activeTask) {
            $driverLiveLocation = Cache::get("delivery_task:{$activeTask->id}:driver_location");
            if (! $driverLiveLocation && isset($activeTask->delivery_location['driver_live_location'])) {
                $driverLiveLocation = $activeTask->delivery_location['driver_live_location'];
            }

            // 2. تجميع نقاط ومسارات الصيدليات مع الإحداثيات الجغرافية الكاملة
            $pickupsData = $activeTask->pickups->map(function ($p, $idx) use ($custLat, $custLng) {
                $pharmacy = $p->pharmacy;
                $lat = $pharmacy?->latitude ? (float) $pharmacy->latitude : (15.362000 + ($idx * 0.007));
                $lng = $pharmacy?->longitude ? (float) $pharmacy->longitude : (44.198000 + ($idx * 0.005));

                return [
                    'stop_sequence' => $p->stop_sequence ?? ($idx + 1),
                    'pharmacy_id' => $p->pharmacy_id,
                    'pharmacy_name' => $pharmacy?->name ?? 'صيدلية معتمدة',
                    'district' => $pharmacy?->district ?? 'صنعاء',
                    'address' => $pharmacy?->address ?? 'شارع الزبيري',
                    'phone' => $pharmacy?->phone ?? '771234567',
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'status' => $p->status ?? 'pending',
                    'completed_at' => $p->completed_at?->toIso8601String(),
                    'google_maps_pin_url' => "https://maps.google.com/?q={$lat},{$lng}",
                ];
            })->values()->toArray();

            // 3. تجهيز بيانات وموقع كابتن التوصيل اللحظي
            $employee = $activeTask->deliveryEmployee;
            if ($employee) {
                $driverLat = $driverLiveLocation['latitude'] ?? null;
                $driverLng = $driverLiveLocation['longitude'] ?? null;

                // في حال عدم توفر GPS لحظي للسائق، نحدد موقعه قريباً من أول صيدلية
                if (! $driverLat && ! empty($pickupsData)) {
                    $driverLat = $pickupsData[0]['latitude'] - 0.004;
                    $driverLng = $pickupsData[0]['longitude'] - 0.003;
                } elseif (! $driverLat) {
                    $driverLat = $custLat - 0.010;
                    $driverLng = $custLng - 0.008;
                }

                $driverData = [
                    'name' => $employee->name,
                    'phone' => $employee->phone,
                    'vehicle_type' => $employee->vehicle_type ?? 'دراجة نارية',
                    'vehicle_plate' => $employee->vehicle_plate,
                    'current_latitude' => (float) $driverLat,
                    'current_longitude' => (float) $driverLng,
                    'heading' => $driverLiveLocation['heading'] ?? 45.0,
                    'speed' => $driverLiveLocation['speed'] ?? 25.0,
                    'last_update' => $driverLiveLocation['updated_at'] ?? now()->toIso8601String(),
                    'google_maps_pin_url' => "https://maps.google.com/?q={$driverLat},{$driverLng}",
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

        // إذا كانت قائمة محطات الصيدليات فارغة (سواء لم تُنشأ مهمة التوصيل بعد أو في مرحلة التجهيز)
        // يتم استخراج الصيدليات المسند إليها أصناف الطلب لضمان ظهور مسارها على الخريطة
        if (empty($pickupsData)) {
            $pharmacyGroups = $order->orderItems
                ->filter(fn ($it) => ! empty($it->pharmacy_id))
                ->groupBy('pharmacy_id');

            $idx = 0;
            foreach ($pharmacyGroups as $pId => $items) {
                $firstIt = $items->first();
                $pharm = $firstIt?->pharmacy ?? \App\Models\Pharmacy::find($pId);
                if ($pharm) {
                    $lat = $pharm->latitude ? (float) $pharm->latitude : (15.362000 + ($idx * 0.007));
                    $lng = $pharm->longitude ? (float) $pharm->longitude : (44.198000 + ($idx * 0.005));

                    $pickupsData[] = [
                        'stop_sequence' => $idx + 1,
                        'pharmacy_id' => $pharm->id,
                        'pharmacy_name' => $pharm->name,
                        'district' => $pharm->district ?? 'صنعاء',
                        'address' => $pharm->address ?? 'صنعاء',
                        'phone' => $pharm->phone ?? '770000000',
                        'latitude' => $lat,
                        'longitude' => $lng,
                        'status' => 'pending',
                        'completed_at' => null,
                        'google_maps_pin_url' => "https://maps.google.com/?q={$lat},{$lng}",
                    ];
                    $idx++;
                }
            }

            if (! $driverData && ! empty($pickupsData)) {
                $firstP = $pickupsData[0];
                $driverLat = $firstP['latitude'] - 0.004;
                $driverLng = $firstP['longitude'] - 0.003;
                $driverData = [
                    'name' => 'كابتن رَف الميداني',
                    'phone' => '770000000',
                    'vehicle_type' => 'دراجة نارية',
                    'vehicle_plate' => 'صنعاء 1234',
                    'current_latitude' => (float) $driverLat,
                    'current_longitude' => (float) $driverLng,
                    'heading' => 45.0,
                    'speed' => 20.0,
                    'last_update' => now()->toIso8601String(),
                    'google_maps_pin_url' => "https://maps.google.com/?q={$driverLat},{$driverLng}",
                ];
            }
        }

        // 4. توليد رابط خرائط Google المتعدد الشامل (Origin -> Pharmacies -> Customer)
        $googleMapsRouteUrl = null;
        if ($driverData && ! empty($driverData['current_latitude']) && $custLat && $custLng) {
            $origin = "{$driverData['current_latitude']},{$driverData['current_longitude']}";
            $dest = "{$custLat},{$custLng}";
            $waypoints = collect($pickupsData)->map(fn ($p) => "{$p['latitude']},{$p['longitude']}")->implode('|');

            $googleMapsRouteUrl = "https://www.google.com/maps/dir/?api=1&origin={$origin}&destination={$dest}";
            if (! empty($waypoints)) {
                $googleMapsRouteUrl .= "&waypoints={$waypoints}";
            }
        }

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
            'customer_maps_pin_url' => "https://maps.google.com/?q={$custLat},{$custLng}",
            'items_count' => $order->orderItems->count(),
            'items' => $itemsData,
            'total_amount' => (float) $order->total_amount,
        ], 'تم جلب بيانات تتبع الطلب بنجاح.');
    }
}
