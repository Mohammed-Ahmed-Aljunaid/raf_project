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
                throw new \InvalidArgumentException('Order must be confirmed or processing before delivery assignment');
            }

            // Check if delivery employee exists and is available
            $employee = DeliveryEmployee::findOrFail($deliveryEmployeeId);
            if (! $employee->is_available || ! $employee->is_active) {
                throw new \InvalidArgumentException('Delivery employee is not available for assignment');
            }

            // Check if employee already has an active task (not delivered, cancelled, or failed)
            $activeTask = DeliveryTask::where('delivery_employee_id', $employee->id)
                ->whereNotIn('status', [
                    DeliveryTaskStatus::Delivered,
                    DeliveryTaskStatus::Cancelled,
                    DeliveryTaskStatus::Failed,
                ])
                ->first();

            if ($activeTask) {
                throw new \InvalidArgumentException('Delivery employee already has an active task');
            }

            // Generate OTP for delivery confirmation (Spec Section 13, Point 57)
            $otp = (string) random_int(100000, 999999);

            // Customer delivery location snapshot
            $deliveryLocation = $order->delivery_address_snapshot ?? null;

            // Create delivery task
            $deliveryTask = DeliveryTask::create([
                'order_id' => $orderId,
                'delivery_employee_id' => $deliveryEmployeeId,
                'status' => DeliveryTaskStatus::Assigned,
                'otp' => $otp,
                'delivery_location' => $deliveryLocation,
            ]);

            // Update employee availability
            $employee->update(['is_available' => false]);

            // Update order status
            $previousOrderStatus = $order->status?->value;
            $order->status = OrderStatus::Processing;
            $order->delivery_otp = $otp;
            $order->save();

            // Initialize task medicines and pickup stops
            $this->initializeTaskMedicines($deliveryTask->id);

            // Audit assignment
            \App\Models\OrderAudit::create([
                'order_id' => $order->id,
                'user_id' => auth()->id(),
                'actor_role' => 'dispatcher',
                'action' => 'delivery_task_assigned',
                'from_status' => $previousOrderStatus,
                'to_status' => OrderStatus::Processing->value,
                'description' => "تم إسناد مهمة التوصيل للسائق: {$employee->name}",
                'changes' => [
                    'task_id' => $deliveryTask->id,
                    'delivery_employee_id' => $employee->id,
                ],
            ]);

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
            if ($deliveryTask->status !== DeliveryTaskStatus::Assigned) {
                throw new \InvalidArgumentException('Task must be in assigned status to confirm pickup');
            }

            // Update task status and pickup completion time
            $deliveryTask->update([
                'status' => DeliveryTaskStatus::PickupConfirmed,
                'pickup_completed_at' => now(),
            ]);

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
            if ($deliveryTask->status !== DeliveryTaskStatus::PickupConfirmed) {
                throw new \InvalidArgumentException('Task must be pickup confirmed to dispatch');
            }

            // Update task status
            $deliveryTask->update([
                'status' => DeliveryTaskStatus::OutForDelivery,
                'out_for_delivery_at' => now(),
            ]);

            $order = $deliveryTask->order;
            if ($order) {
                $pharmacyIds = $deliveryTask->pickups()->pluck('pharmacy_id')->filter()->unique();
                if ($pharmacyIds->isNotEmpty()) {
                    $order->orderItems()
                        ->whereIn('pharmacy_id', $pharmacyIds)
                        ->whereIn('item_status', ['pending', 'reserved', 'confirmed', 'preparing'])
                        ->update(['item_status' => 'picked_up']);
                }

                $order->update([
                    'status' => OrderStatus::OutForDelivery,
                    'picked_up_at' => $order->picked_up_at ?? now(),
                ]);
            }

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
            if ($deliveryTask->status !== DeliveryTaskStatus::OutForDelivery) {
                throw new \InvalidArgumentException('Task must be out for delivery to confirm delivery');
            }

            // Validate OTP
            if ((string) $deliveryTask->otp !== (string) $otp) {
                throw new \InvalidArgumentException('Invalid OTP');
            }

            $now = now();

            // Update task status and delivery time
            $deliveryTask->update([
                'status' => DeliveryTaskStatus::Delivered,
                'delivered_at' => $now,
            ]);

            // Update order status
            $order = $deliveryTask->order;
            if ($order) {
                $order->update([
                    'status' => OrderStatus::Delivered,
                    'delivered_at' => $now,
                    'completed_at' => $now,
                ]);

                // Update items
                $order->orderItems()->where('item_status', 'picked_up')->update(['item_status' => 'delivered']);
            }

            // Update delivery employee availability
            if ($deliveryTask->deliveryEmployee) {
                $deliveryTask->deliveryEmployee->update(['is_available' => true]);
            }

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
        if (! $order) {
            return;
        }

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
        $pickupLocations = [];
        foreach ($pharmacyIds as $pharmacyId) {
            $pickup = DeliveryTaskPickup::firstOrCreate([
                'delivery_task_id' => $deliveryTaskId,
                'pharmacy_id' => $pharmacyId,
            ], [
                'stop_sequence' => $sequence++,
                'status' => 'pending',
                'handover_verification_code' => (string) random_int(1000, 9999),
            ]);

            $pharmacy = $pickup->pharmacy;
            if ($pharmacy) {
                $pickupLocations[] = [
                    'pharmacy_id' => $pharmacy->id,
                    'pharmacy_name' => $pharmacy->name,
                    'latitude' => $pharmacy->latitude,
                    'longitude' => $pharmacy->longitude,
                ];
            }
        }

        if (! empty($pickupLocations)) {
            $deliveryTask->update(['pickup_locations' => $pickupLocations]);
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
