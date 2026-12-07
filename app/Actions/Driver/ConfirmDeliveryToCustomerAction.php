<?php

declare(strict_types=1);

namespace App\Actions\Driver;

use App\Enums\DeliveryTaskStatus;
use App\Enums\OrderStatus;
use App\Models\DeliveryTask;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ConfirmDeliveryToCustomerAction
 *
 * Implements final delivery handover to the customer verified via OTP (Spec Section 13, Point 57):
 * - Validates customer OTP code against order/task records.
 * - Transitions order to Delivered and task to DELIVERED.
 * - Updates items to delivered status and records completion timestamps.
 */
class ConfirmDeliveryToCustomerAction
{
    /**
     * Execute final delivery confirmation.
     */
    public function execute(DeliveryTask $task, string $customerOtp): Order
    {
        $order = $task->order;
        if (! $order) {
            throw ValidationException::withMessages([
                'otp' => ['لا يوجد طلب مرتبط بهذه المهمة.'],
            ]);
        }

        if ($task->status === DeliveryTaskStatus::Delivered || $order->status === OrderStatus::Delivered) {
            return $order->fresh(['orderItems', 'deliveryTask']);
        }

        // Verify OTP against order or task record
        $expectedOtp = $order->delivery_otp ?? $task->otp;
        if (! $expectedOtp || (string) $customerOtp !== (string) $expectedOtp) {
            throw ValidationException::withMessages([
                'otp' => ['رمز التحقق (OTP) للتسليم غير صحيح.'],
            ]);
        }

        return DB::transaction(function () use ($task, $order) {
            $now = now();

            // Mark delivery task as completed
            $task->update([
                'status' => DeliveryTaskStatus::Delivered,
                'delivered_at' => $now,
            ]);

            $previousStatus = $order->status?->value;

            // Mark order as delivered
            $order->update([
                'status' => OrderStatus::Delivered,
                'delivered_at' => $now,
                'completed_at' => $now,
            ]);

            // Update all order items to delivered
            OrderItem::where('order_id', $order->id)
                ->where('item_status', 'picked_up')
                ->update(['item_status' => 'delivered']);

            // Free up delivery employee availability for next tasks
            if ($task->deliveryEmployee) {
                $task->deliveryEmployee->update([
                    'is_available' => true,
                ]);
            }

            // Create Order Audit
            \App\Models\OrderAudit::create([
                'order_id' => $order->id,
                'user_id' => $task->deliveryEmployee?->user_id,
                'actor_role' => 'driver',
                'action' => 'order_delivered_to_customer',
                'from_status' => $previousStatus,
                'to_status' => OrderStatus::Delivered->value,
                'description' => 'تم تسليم الطلب للعميل بنجاح بعد التحقق من رمز التسليم (OTP).',
                'changes' => [
                    'task_id' => $task->id,
                    'delivery_employee_id' => $task->delivery_employee_id,
                    'delivered_at' => $now->toIso8601String(),
                ],
            ]);

            return $order->fresh(['orderItems', 'deliveryTask']);
        });
    }
}
