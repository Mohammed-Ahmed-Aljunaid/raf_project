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
            $order = Order::findOrFail($orderId);

            // Fetch order items assigned to this pharmacy
            $items = OrderItem::where('order_id', $order->id)
                ->where('pharmacy_id', $pharmacy->id)
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'order' => ['لا توجد أدوية مسندة لهذه الصيدلية في هذا الطلب.'],
                ]);
            }

            // Update items status to reserved / prepared
            OrderItem::where('order_id', $order->id)
                ->where('pharmacy_id', $pharmacy->id)
                ->where('item_status', 'pending')
                ->update(['item_status' => 'reserved']);

            // Update pharmacy offer status to accepted_fully
            PharmacyOffer::where('order_id', $order->id)
                ->where('pharmacy_id', $pharmacy->id)
                ->update([
                    'status' => 'accepted_fully',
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
