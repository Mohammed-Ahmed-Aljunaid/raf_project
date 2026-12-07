<?php

declare(strict_types=1);

namespace App\Actions\Operations;

use App\Enums\OrderItemStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderAudit;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ReFulfillOrderItemAction
 *
 * إدارة عجز الأصناف تشغيلياً: إعادة إسناد لصيدلية بديلة أو استبعاد البند مع التسوية المالية.
 * 🟩 من وثيقة SRA: البند FR-059، والبند 12.
 */
class ReFulfillOrderItemAction
{
    public function execute(
        Order $order,
        User $operationsStaff,
        string $decision,
        string $notes,
        ?int $alternativePharmacyId = null,
        ?int $targetItemId = null
    ): Order {
        return DB::transaction(function () use ($order, $operationsStaff, $decision, $notes, $alternativePharmacyId, $targetItemId) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $fromStatus = $lockedOrder->status instanceof OrderStatus ? $lockedOrder->status->value : (string) $lockedOrder->status;

            match ($decision) {
                'reassign_alternative_pharmacy' => $this->handleReassignPharmacy($lockedOrder, $alternativePharmacyId, $targetItemId, $notes),
                'exclude_item_and_continue' => $this->handleExcludeItem($lockedOrder, $targetItemId, $notes),
                'propose_alternative_to_customer' => $this->handleProposeAlternative($lockedOrder, $targetItemId, $notes),
                default => throw ValidationException::withMessages(['decision' => ['قرار إعادة التوفير غير معتمد.']]),
            };

            $toStatus = $lockedOrder->status instanceof OrderStatus ? $lockedOrder->status->value : (string) $lockedOrder->status;

            // توثيق تدقيق في سجل الطلب
            OrderAudit::query()->create([
                'order_id' => $lockedOrder->id,
                'user_id' => $operationsStaff->id,
                'actor_role' => 'operations',
                'action' => 'restock_handled',
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'description' => "تمت معالجة إعادة توفير الدواء الناقص بواسطة غرفة العمليات: {$decision}",
                'changes' => [
                    'old_status' => $fromStatus,
                    'new_status' => $toStatus,
                    'decision' => $decision,
                    'notes' => $notes,
                    'alternative_pharmacy_id' => $alternativePharmacyId,
                    'target_item_id' => $targetItemId,
                ],
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);

            return $lockedOrder;
        });
    }

    protected function handleReassignPharmacy(Order $order, ?int $pharmacyId, ?int $itemId, string $notes): void
    {
        $pharmacy = null;
        if ($pharmacyId) {
            $pharmacy = Pharmacy::query()->find($pharmacyId);

            if ($pharmacy) {
                // تحديث الصيدلية المسندة لبند الدواء
                $query = $order->orderItems();
                if ($itemId) {
                    $query->where('id', $itemId);
                } else {
                    $query->where('item_status', OrderItemStatus::NeedsRestocking);
                }

                $query->update([
                    'pharmacy_id' => $pharmacy->id,
                    'item_status' => OrderItemStatus::Pending,
                ]);

                // إذا وجد DeliveryTask نشط، نحدث أو ننشئ محطة استلام له
                $deliveryTask = $order->deliveryTask;
                if ($deliveryTask) {
                    $existingPickup = $deliveryTask->pickups()->where('pharmacy_id', $pharmacy->id)->first();
                    if (! $existingPickup) {
                        $maxSequence = (int) $deliveryTask->pickups()->max('stop_sequence');
                        $deliveryTask->pickups()->create([
                            'pharmacy_id' => $pharmacy->id,
                            'stop_sequence' => $maxSequence + 1,
                            'status' => 'pending',
                            'handover_verification_code' => (string) random_int(1000, 9999),
                        ]);
                    }
                }
            }
        }

        $pharmacyName = $pharmacy ? $pharmacy->name : 'صيدلية بديلة';
        $order->update([
            'status' => OrderStatus::Processing,
            'internal_notes' => trim(($order->internal_notes ?? '')."\n".'['.now()->toDateTimeString()."] معالجة عمليات (reassign_alternative_pharmacy): تم توجيه الصنف إلى {$pharmacyName}: {$notes}"),
        ]);
    }

    protected function handleExcludeItem(Order $order, ?int $itemId, string $notes): void
    {
        $itemsQuery = $order->orderItems();
        if ($itemId) {
            $itemsQuery->where('id', $itemId);
        } else {
            $itemsQuery->where('item_status', OrderItemStatus::NeedsRestocking);
        }

        $items = $itemsQuery->get();
        $excludedTotal = 0.0;

        foreach ($items as $item) {
            $item->update(['item_status' => OrderItemStatus::Cancelled]);
            $excludedTotal += (float) ($item->total_price ?? ($item->unit_price * $item->quantity));
        }

        // تحديث إجمالي الطلب
        $newTotal = max(0.0, (float) $order->total_amount - $excludedTotal);
        $order->update([
            'status' => OrderStatus::Processing,
            'total_amount' => $newTotal,
            'internal_notes' => trim(($order->internal_notes ?? '')."\n".'['.now()->toDateTimeString()."] معالجة عمليات (exclude_item_and_continue): تم استبعاد الصنف الناقص وخصم {$excludedTotal} ر.ي: {$notes}"),
        ]);
    }

    protected function handleProposeAlternative(Order $order, ?int $itemId, string $notes): void
    {
        $order->update([
            'status' => OrderStatus::Processing,
            'internal_notes' => trim(($order->internal_notes ?? '')."\n".'['.now()->toDateTimeString()."] معالجة عمليات (propose_alternative_to_customer): بانتظار موافقة العميل على البديل: {$notes}"),
        ]);
    }
}

