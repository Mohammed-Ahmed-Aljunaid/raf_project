<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Enums\OrderSourceType;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * طلب العميل - تفصيلي (لعرض طلب واحد).
 *
 * @mixin Order
 */
class OrderDetailResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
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
            'tax_amount' => $this->tax_amount !== null ? (float) $this->tax_amount : 0.0,
            'discount_amount' => $this->discount_amount !== null ? (float) $this->discount_amount : 0.0,
            'insurance_coverage' => $this->insurance_coverage,
            'delivery_otp' => $this->when($this->customer_id === $request->user()?->id, $this->delivery_otp),
            'customer_notes' => $this->customer_notes,
            'delivery_address' => $this->delivery_address_snapshot['description'] ?? ($this->address_description ?? ($this->address_district ?? 'صنعاء')),
            'items_count' => $this->orderItems ? $this->orderItems->count() : 1,
            // Snapshotted address
            'address' => [
                'label' => $this->delivery_address_snapshot['label'] ?? $this->address_label,
                'governorate' => $this->delivery_address_snapshot['governorate'] ?? $this->address_governorate,
                'district' => $this->delivery_address_snapshot['district'] ?? $this->address_district,
                'description' => $this->delivery_address_snapshot['description'] ?? $this->address_description,
                'landmark' => $this->delivery_address_snapshot['landmark'] ?? $this->address_landmark,
                'notes' => $this->delivery_address_snapshot['notes'] ?? $this->address_notes,
                'latitude' => $this->delivery_address_snapshot['latitude'] ?? $this->address_latitude,
                'longitude' => $this->delivery_address_snapshot['longitude'] ?? $this->address_longitude,
                'is_default' => $this->delivery_address_snapshot['is_default'] ?? $this->address_is_default,
            ],
            // Items
            'items' => $this->whenLoaded('orderItems', function () {
                $items = [];
                /** @var OrderItem $item */
                foreach ($this->orderItems as $item) {
                    $items[] = [
                        'id' => $item->id,
                        'medicine_name' => $item->medicine_name,
                        'concentration' => $item->concentration,
                        'pharmaceutical_form' => $item->pharmaceutical_form,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                        'total_price' => $item->total_price,
                        'source' => $item->source?->value ?? $item->source,
                        'source_label' => $item->source instanceof OrderSourceType ? $item->source->label() : ($item->source ?? ''),
                        'metadata' => $item->metadata,
                    ];
                }

                return $items;
            }),
            // Prescription (if any)
            'prescription' => $this->whenLoaded('prescription', fn () => new PrescriptionResource($this->prescription)),
            'prescriptions' => $this->whenLoaded('prescriptions', fn () => PrescriptionResource::collection($this->prescriptions)),
            // Timestamps
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'confirmed_at' => $this->confirmed_at,
            'picked_up_at' => $this->picked_up_at,
            'delivered_at' => $this->delivered_at,
            'completed_at' => $this->completed_at,
        ];
    }
}
