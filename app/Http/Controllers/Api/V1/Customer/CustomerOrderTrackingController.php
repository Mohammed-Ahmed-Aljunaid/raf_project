<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CustomerOrderTrackingController
 *
 * تتبع الطلب اللحظي المباشر ومسار السائق وكود التسليم OTP (الشاشة 13 من دليل المستخدمين).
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

        $driverData = null;
        $pickupsData = [];
        $currentStepText = 'بانتظار تأكيد عروض الصيدليات';

        if ($activeTask) {
            $employee = $activeTask->deliveryEmployee;
            if ($employee) {
                $driverData = [
                    'name' => $employee->name,
                    'phone' => $employee->phone,
                    'vehicle_type' => $employee->vehicle_type,
                    'vehicle_plate' => $employee->vehicle_plate,
                ];
            }

            $pickupsData = $activeTask->pickups->map(fn ($p) => [
                'stop_sequence' => $p->stop_sequence,
                'pharmacy_name' => $p->pharmacy?->name ?? 'صيدلية معتمدة',
                'district' => $p->pharmacy?->district,
                'status' => $p->status,
                'completed_at' => $p->completed_at?->toIso8601String(),
            ]);

            $currentStepText = match ($activeTask->status->value ?? $activeTask->status) {
                'assigned' => 'تم إسناد الطلب للسائق، جاري التحرك للصيدليات',
                'pickup_confirmed' => 'تم استلام الأدوية من الصيدلية، جاري إكمال المحطات',
                'out_for_delivery' => 'الأدوية في عهدة السائق وفي الطريق إليك الآن',
                'delivered' => 'تم تسليم الطلب بنجاح',
                'problem_reported' => 'تجري مراجعة مشكلة استلام عبر غرفة العمليات',
                default => 'قيد المتابعة والتنفيذ',
            };
        }

        return ApiResponse::success([
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'current_step' => $currentStepText,
            'delivery_otp' => $order->delivery_otp, // Secure handover code for customer
            'total_pickup_points' => $order->total_pickup_points ?? 1,
            'address' => $order->delivery_address_snapshot,
            'driver' => $driverData,
            'pickup_stops' => $pickupsData,
            'items_count' => $order->orderItems->count(),
            'total_amount' => $order->total_amount,
        ], 'تم جلب بيانات تتبع الطلب بنجاح.');
    }
}
