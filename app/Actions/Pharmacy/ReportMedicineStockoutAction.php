<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderAudit;
use App\Models\OrderItem;
use App\Models\Pharmacy;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ReportMedicineStockoutAction
 *
 * معالجة الإخفاق المفاجئ للصيدلية بعد التأكيد وتحويل الصنف إلى needs_restocking (البند 45 من الوثيقة).
 */
class ReportMedicineStockoutAction
{
    /**
     * Execute stockout / needs restocking report.
     *
     * @return array<string, mixed>
     */
    public function execute(Authenticatable|Pharmacy $pharmacy, int $orderId, int $orderItemId, string $reason): array
    {
        return DB::transaction(function () use ($pharmacy, $orderId, $orderItemId, $reason) {
            $order = Order::findOrFail($orderId);

            $orderItem = OrderItem::where('id', $orderItemId)
                ->where('order_id', $order->id)
                ->where('pharmacy_id', $pharmacy->id)
                ->first();

            if (! $orderItem) {
                throw ValidationException::withMessages([
                    'item' => ['بند الدواء المطلوب غير موجود أو غير مسند لهذه الصيدلية.'],
                ]);
            }

            // Update item status to needs_restocking
            $orderItem->update([
                'item_status' => \App\Enums\OrderItemStatus::NeedsRestocking->value,
                'metadata' => array_merge($orderItem->metadata ?? [], [
                    'stockout_reason' => $reason,
                    'stockout_reported_at' => now()->toIso8601String(),
                ]),
            ]);

            // Update order status so operations room can intervene
            $order->update([
                'status' => OrderStatus::NeedsRestocking,
            ]);

            // Create order audit log
            OrderAudit::create([
                'order_id' => $order->id,
                'action' => 'medicine_stockout_reported',
                'description' => "أبلغت الصيدلية ({$pharmacy->name}) عن نفاد الدواء ({$orderItem->medicine_name}): {$reason}",
                'changes' => [
                    'pharmacy_id' => $pharmacy->id,
                    'order_item_id' => $orderItem->id,
                    'reason' => $reason,
                ],
            ]);

            return [
                'order_id' => $order->id,
                'order_item_id' => $orderItem->id,
                'item_status' => 'needs_restocking',
                'order_status' => $order->status->value,
                'message' => 'تم تسجيل عجز الصنف وإشعار غرفة العمليات للبحث عن بديل.',
            ];
        });
    }
}
