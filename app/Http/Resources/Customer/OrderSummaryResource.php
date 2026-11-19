<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * طلب العميل - ملخص (للائحة الطلبات).
 *
 * @mixin Order
 */
class OrderSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $snapshot = $this->delivery_address_snapshot;
        $addressText = $snapshot['description'] ?? ($snapshot['street'] ?? ($this->address_description ?? ($this->address_district ?? 'صنعاء')));

        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $this->status?->value ?? (string) $this->status,
            'status_label' => $this->status?->label() ?? (string) $this->status,
            'payment_status' => $this->payment_status?->value ?? (string) $this->payment_status,
            'payment_status_label' => $this->payment_status?->label() ?? (string) $this->payment_status,
            'subtotal' => $this->subtotal !== null ? (float) $this->subtotal : 0.0,
            'delivery_fee' => $this->delivery_fee !== null ? (float) $this->delivery_fee : 1000.0,
            'total_amount' => $this->total_amount !== null ? (float) $this->total_amount : 0.0,
            'items_count' => $this->orderItems ? $this->orderItems->count() : 1,
            'offers_count' => (int) ($this->pharmacy_offers_count ?? ($this->relationLoaded('pharmacyOffers') ? $this->pharmacyOffers->count() : $this->pharmacyOffers()->count())),
            'is_split' => (bool) (($this->total_pickup_points ?? 1) > 1),
            'delivery_address' => $addressText,
            'address_label' => $snapshot['label'] ?? ($this->address_label ?? 'العنوان'),
            'delivery_otp' => $this->delivery_otp,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
