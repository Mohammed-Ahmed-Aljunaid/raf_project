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
            // Mandatory verification code check whenever stop has a configured handover code
            if (! empty($pickup->handover_verification_code)) {
                $providedCode = trim((string) ($handoverCode ?? ''));
                if ($providedCode === '' || (string) $pickup->handover_verification_code !== $providedCode) {
                    throw ValidationException::withMessages([
                        'handover_code' => [
                            $providedCode === ''
                                ? 'رمز استلام الصيدلية (Handover PIN) مطلوب لإتمام الاستلام.'
                                : 'رمز استلام الصيدلية غير صحيح.',
                        ],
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
            $pharmacyName = $pickup->pharmacy?->name ?? 'الصيدلية';

            // Transition items for this specific pharmacy to picked_up custody
            if ($order) {
                OrderItem::where('order_id', $order->id)
                    ->where('pharmacy_id', $pickup->pharmacy_id)
                    ->update(['item_status' => 'picked_up']);
            }

            // Check if all pickup stops for this delivery task are now completed
            $pendingStops = DeliveryTaskPickup::where('delivery_task_id', $task->id)
                ->where('status', '!=', 'completed')
                ->count();

            $driverUserId = $task->deliveryEmployee?->user_id;

            if ($pendingStops === 0) {
                // All pharmacy pickups done! Delivery captain is now heading to customer
                $previousStatus = $order?->status?->value;
                $task->update([
                    'status' => DeliveryTaskStatus::OutForDelivery,
                    'pickup_completed_at' => now(),
                    'out_for_delivery_at' => now(),
                ]);

                if ($order) {
                    $order->update([
                        'status' => OrderStatus::OutForDelivery,
                        'picked_up_at' => now(),
                    ]);

                    \App\Models\OrderAudit::create([
                        'order_id' => $order->id,
                        'user_id' => $driverUserId,
                        'actor_role' => 'driver',
                        'action' => 'driver_out_for_delivery',
                        'from_status' => $previousStatus,
                        'to_status' => OrderStatus::OutForDelivery->value,
                        'description' => 'اكتملت جميع محطات الاستلام وانطلق السائق لتسليم الطلب للعميل.',
                        'changes' => [
                            'task_id' => $task->id,
                            'delivery_employee_id' => $task->delivery_employee_id,
                        ],
                    ]);
                }
            } else {
                // Still more stops to visit
                $task->update([
                    'status' => DeliveryTaskStatus::PickupConfirmed,
                    'pickup_started_at' => $task->pickup_started_at ?? now(),
                ]);

                if ($order) {
                    \App\Models\OrderAudit::create([
                        'order_id' => $order->id,
                        'user_id' => $driverUserId,
                        'actor_role' => 'driver',
                        'action' => 'driver_pickup_completed_stop',
                        'from_status' => $order->status?->value,
                        'to_status' => $order->status?->value,
                        'description' => "تم استلام الأدوية من محطة ({$pharmacyName}) وبانتظار استكمال باقي المحطات.",
                        'changes' => [
                            'task_id' => $task->id,
                            'pickup_id' => $pickup->id,
                            'pharmacy_id' => $pickup->pharmacy_id,
                            'remaining_stops' => $pendingStops,
                        ],
                    ]);
                }
            }

            return $pickup->fresh(['pharmacy', 'deliveryTask']);
        });
    }
}
