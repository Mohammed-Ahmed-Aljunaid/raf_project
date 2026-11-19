<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pharmacy;
use App\Models\PharmacyOffer;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * ConfirmPharmacyReservationAction
 *
 * تأكيد حجز وتجهيز الأدوية من قبل الصيدلية بعد اعتماد العميل (البند 44 و 71 من الوثيقة).
 */
class ConfirmPharmacyReservationAction
{
    /**
     * Execute medicine reservation confirmation.
     *
     * @param  array{notes?: string|null}  $data
     * @return array<string, mixed>
     */
    public function execute(Authenticatable|Pharmacy $pharmacy, int $orderId, array $data = []): array
    {
        return DB::transaction(function () use ($pharmacy, $orderId, $data) {
            $order = Order::find($orderId);

            // Fallback 1: Check if $orderId is actually a pharmacy_offer_id
            if (! $order) {
                $offer = PharmacyOffer::where('pharmacy_id', $pharmacy->id)->find($orderId);
                if ($offer && $offer->order_id) {
                    $order = Order::find($offer->order_id);
                }
            }

            if (! $order) {
                throw ValidationException::withMessages([
                    'order' => ['الطلب المحدد غير موجود.'],
                ]);
            }

            // Fetch order items assigned to this pharmacy
            $items = OrderItem::where('order_id', $order->id)
                ->where('pharmacy_id', $pharmacy->id)
                ->get();

            // Fallback 2: If no items found for this order, check if $orderId matched an offer whose real order has items
            if ($items->isEmpty()) {
                $offer = PharmacyOffer::where('pharmacy_id', $pharmacy->id)->find($orderId);
                if ($offer && $offer->order_id && $offer->order_id !== $order->id) {
                    $realOrder = Order::find($offer->order_id);
                    if ($realOrder) {
                        $realItems = OrderItem::where('order_id', $realOrder->id)
                            ->where('pharmacy_id', $pharmacy->id)
                            ->get();
                        if ($realItems->isNotEmpty()) {
                            $order = $realOrder;
                            $items = $realItems;
                        }
                    }
                }
            }

            // Fallback 3: If still empty, check if pharmacy has an offer on this order and auto-assign pending items
            if ($items->isEmpty()) {
                $offer = PharmacyOffer::where('order_id', $order->id)
                    ->where('pharmacy_id', $pharmacy->id)
                    ->first();
                if ($offer) {
                    $matchedItems = OrderItem::where('order_id', $order->id)
                        ->where(function ($q) use ($pharmacy) {
                            $q->whereNull('pharmacy_id')->orWhere('pharmacy_id', $pharmacy->id);
                        })
                        ->get();
                    if ($matchedItems->isNotEmpty()) {
                        OrderItem::whereIn('id', $matchedItems->pluck('id'))
                            ->update(['pharmacy_id' => $pharmacy->id]);
                        $items = OrderItem::where('order_id', $order->id)
                            ->where('pharmacy_id', $pharmacy->id)
                            ->get();
                    }
                }
            }

            if ($items->isEmpty()) {
                $offer = PharmacyOffer::where('order_id', $order->id)
                    ->where('pharmacy_id', $pharmacy->id)
                    ->first();
                if ($offer && $offer->status === 'submitted') {
                    throw ValidationException::withMessages([
                        'order' => ['لا يمكن تجهيز هذا الطرد حالياً لأن العرض ما زال بانتظار موافقة العميل واعتماده.'],
                    ]);
                }

                throw ValidationException::withMessages([
                    'order' => ['لا توجد أدوية مسندة لهذه الصيدلية في هذا الطلب.'],
                ]);
            }

            // Update items status to reserved / prepared
            OrderItem::where('order_id', $order->id)
                ->where('pharmacy_id', $pharmacy->id)
                ->whereIn('item_status', ['pending', 'confirmed', 'reserved', 'preparing'])
                ->update(['item_status' => 'reserved']);

            // Update pharmacy offer status to ready_for_pickup
            PharmacyOffer::where('order_id', $order->id)
                ->where('pharmacy_id', $pharmacy->id)
                ->update([
                    'status' => 'ready_for_pickup',
                ]);

            return [
                'order_id' => $order->id,
                'pharmacy_id' => $pharmacy->id,
                'reserved_items' => $items->count(),
                'status' => 'reserved',
                'notes' => $data['notes'] ?? null,
                'confirmed_at' => now()->toIso8601String(),
            ];
        });
    }
}
