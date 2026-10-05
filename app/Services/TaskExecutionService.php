<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DeliveryTaskStatus;
use App\Enums\OrderStatus;
use App\Models\DeliveryEmployee;
use App\Models\DeliveryTask;
use App\Models\DeliveryTaskMedicine;
use App\Models\DeliveryTaskPickup;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class TaskExecutionService
{
    /**
     * Assign a delivery task to an employee.
     */
    public function assignTask(int $orderId, int $deliveryEmployeeId): DeliveryTask
    {
        return DB::transaction(function () use ($orderId, $deliveryEmployeeId) {
            // Check if order exists and is in correct state for assignment
            $order = Order::findOrFail($orderId);
            if ($order->status !== OrderStatus::Confirmed && $order->status !== OrderStatus::Processing) {
                throw new \InvalidArgumentException('Order must be confirmed before delivery assignment');
            }

            // Check if delivery employee exists and is available
            $employee = DeliveryEmployee::findOrFail($deliveryEmployeeId);
            if (! $employee->is_available || ! $employee->is_active) {
                throw new \InvalidArgumentException('Delivery employee is not available for assignment');
            }

            // Check if employee already has an active task
            $activeTask = DeliveryTask::where('delivery_employee_id', $employee->id)
                ->whereNull('delivered_at')
                ->first();

            if ($activeTask) {
                throw new \InvalidArgumentException('Delivery employee already has an active task');
            }

            // Generate OTP for delivery confirmation
            $otp = (string) mt_rand(100000, 999999); // 6-digit OTP

            // Create delivery task
            $deliveryTask = DeliveryTask::create([
                'order_id' => $orderId,
                'delivery_employee_id' => $deliveryEmployeeId,
                'status' => DeliveryTaskStatus::Assigned,
                'otp' => $otp,
            ]);

            // Update order status
            $order->status = OrderStatus::Processing;
            $order->delivery_otp = $otp;
            $order->save();

            return $deliveryTask;
        });
    }

    /**
     * Confirm pickup of medicines for the delivery task.
     */
    public function confirmPickup(int $deliveryTaskId, ?string $verificationNotes = null): DeliveryTask
    {
        return DB::transaction(function () use ($deliveryTaskId) {
            $deliveryTask = DeliveryTask::findOrFail($deliveryTaskId);

            // Validate task status
            if ($deliveryTask->status !== 'assigned') {
                throw new \InvalidArgumentException('Task must be in assigned status to confirm pickup');
            }

            // In a full implementation, we would:
            // 1. Create delivery_task_medicines records from order_items
            // 2. Update quantities_expected based on order
            // For now, we'll just update the task status

            // Update task status and pickup completion time
            $deliveryTask->update([
                'status' => 'pickup_confirmed',
                'pickup_completed_at' => now(),
            ]);

            // TODO: Send notifications to customer and pharmacy

            return $deliveryTask;
        });
    }

    /**
     * Dispatch the delivery task (mark as out for delivery).
     */
    public function dispatchTask(int $deliveryTaskId): DeliveryTask
    {
        return DB::transaction(function () use ($deliveryTaskId) {
            $deliveryTask = DeliveryTask::findOrFail($deliveryTaskId);

            // Validate task status
            if ($deliveryTask->status !== 'pickup_confirmed') {
                throw new \InvalidArgumentException('Task must be pickup confirmed to dispatch');
            }

            // Update task status
            $deliveryTask->update([
                'status' => 'out_for_delivery',
                'out_for_delivery_at' => now(),
            ]);

            return $deliveryTask;
        });
    }

    /**
     * Confirm delivery to the customer using OTP.
     */
    public function confirmDelivery(int $deliveryTaskId, string $otp): DeliveryTask
    {
        return DB::transaction(function () use ($deliveryTaskId, $otp) {
            $deliveryTask = DeliveryTask::findOrFail($deliveryTaskId);

            // Validate task status
            if ($deliveryTask->status !== 'out_for_delivery') {
                throw new \InvalidArgumentException('Task must be out for delivery to confirm delivery');
            }

            // Validate OTP
            if ($deliveryTask->otp !== $otp) {
                throw new \InvalidArgumentException('Invalid OTP');
            }

            // Update task status and delivery time
            $deliveryTask->update([
                'status' => 'delivered',
                'delivered_at' => now(),
            ]);

            // Update order status
            $order = $deliveryTask->order;
            $order->status = 'delivered';
            $order->save();

            // TODO: Send delivery confirmation notifications
            // TODO: Update delivery employee availability
            // TODO: Trigger any post-delivery processes

            return $deliveryTask;
        });
    }

    /**
     * Initialize delivery task medicines from order items.
     * This would be called when creating the delivery task or confirming pickup.
     */
    public function initializeTaskMedicines(int $deliveryTaskId): void
    {
        $deliveryTask = DeliveryTask::findOrFail($deliveryTaskId);
        $order = $deliveryTask->order;

        // Get order items
        $orderItems = $order->orderItems()->get();

        // 1. Create delivery task medicine records
        foreach ($orderItems as $item) {
            DeliveryTaskMedicine::firstOrCreate([
                'delivery_task_id' => $deliveryTaskId,
                'order_item_id' => $item->id,
            ], [
                'quantity_expected' => $item->quantity,
            ]);
        }

        // 2. Create pickup stop records for each distinct pharmacy
        $pharmacyIds = $orderItems->pluck('pharmacy_id')->filter()->unique()->values();

        $sequence = 1;
        foreach ($pharmacyIds as $pharmacyId) {
            DeliveryTaskPickup::firstOrCreate([
                'delivery_task_id' => $deliveryTaskId,
                'pharmacy_id' => $pharmacyId,
            ], [
                'stop_sequence' => $sequence++,
                'status' => 'pending',
                'handover_verification_code' => (string) mt_rand(1000, 9999),
            ]);
        }
    }

    /**
     * Verify a medicine during pickup.
     */
    public function verifyMedicine(int $deliveryTaskMedicineId, int $quantityActual, ?string $verificationNotes = null, ?string $barcodeScanned = null): DeliveryTaskMedicine
    {
        return DB::transaction(function () use ($deliveryTaskMedicineId, $quantityActual, $verificationNotes, $barcodeScanned) {
            $taskMedicine = DeliveryTaskMedicine::findOrFail($deliveryTaskMedicineId);

            // Update verification details
            $taskMedicine->update([
                'quantity_actual' => $quantityActual,
                'verification_notes' => $verificationNotes,
                'barcode_scanned' => $barcodeScanned,
                'is_verified' => true,
                'verified_at' => now(),
            ]);

            return $taskMedicine;
        });
    }
}
