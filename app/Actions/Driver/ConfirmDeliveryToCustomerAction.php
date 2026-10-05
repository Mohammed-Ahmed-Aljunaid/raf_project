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

        // Verify OTP against order or task record
        $expectedOtp = $order->delivery_otp ?? $task->otp;
        if (! $expectedOtp || $customerOtp !== (string) $expectedOtp) {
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

            return $order->fresh(['orderItems', 'deliveryTask']);
        });
    }
}
