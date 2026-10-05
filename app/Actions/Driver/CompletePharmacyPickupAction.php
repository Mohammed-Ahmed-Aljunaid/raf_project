<?php

declare(strict_types=1);

namespace App\Actions\Driver;

use App\Enums\DeliveryTaskStatus;
use App\Enums\OrderStatus;
use App\Models\DeliveryTaskPickup;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CompletePharmacyPickupAction
 *
 * Confirms physical handover of medicines from pharmacy to driver custody (Spec Section 13, Points 55-56):
 * - Validates mutual handover code/PIN.
 * - Updates pickup stop status to completed.
 * - Transitions order items for this pharmacy to 'picked_up' custody.
 * - If all stops are completed, marks entire task as OUT_FOR_DELIVERY.
 */
class CompletePharmacyPickupAction
{
    /**
     * Execute pickup completion.
     */
    public function execute(DeliveryTaskPickup $pickup, ?string $handoverCode = null): DeliveryTaskPickup
    {
        return DB::transaction(function () use ($pickup, $handoverCode) {
            // Optional verification code check if configured
            if ($pickup->handover_verification_code && $handoverCode !== null) {
                if ($pickup->handover_verification_code !== $handoverCode) {
                    throw ValidationException::withMessages([
                        'handover_code' => ['رمز استلام الصيدلية غير صحيح.'],
                    ]);
                }
            }

            // Mark pickup stop as completed
            $pickup->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            $task = $pickup->deliveryTask;
            $order = $task->order;

            // Transition items for this specific pharmacy to picked_up custody
            OrderItem::where('order_id', $order->id)
                ->where('pharmacy_id', $pickup->pharmacy_id)
                ->update(['item_status' => 'picked_up']);

            // Check if all pickup stops for this delivery task are now completed
            $pendingStops = DeliveryTaskPickup::where('delivery_task_id', $task->id)
                ->where('status', '!=', 'completed')
                ->count();

            if ($pendingStops === 0) {
                // All pharmacy pickups done! Delivery captain is now heading to customer
                $task->update([
                    'status' => DeliveryTaskStatus::OutForDelivery,
                    'pickup_completed_at' => now(),
                    'out_for_delivery_at' => now(),
                ]);

                $order->update([
                    'status' => OrderStatus::OutForDelivery,
                    'picked_up_at' => now(),
                ]);
            } else {
                // Still more stops to visit
                $task->update([
                    'status' => DeliveryTaskStatus::PickupConfirmed,
                    'pickup_started_at' => $task->pickup_started_at ?? now(),
                ]);
            }

            return $pickup->fresh();
        });
    }
}
