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
            'status' => $this->status,
            'status_label' => $this->status?->label() ?? (string) $this->status,
            'payment_status' => $this->payment_status,
            'payment_status_label' => $this->payment_status?->label() ?? (string) $this->payment_status,
            'subtotal' => $this->subtotal,
            'delivery_fee' => $this->delivery_fee,
            'total_amount' => $this->total_amount,
            'tax_amount' => $this->tax_amount,
            'discount_amount' => $this->discount_amount,
            'insurance_coverage' => $this->insurance_coverage,
            'customer_notes' => $this->customer_notes,
            // Snapshotted address
            'address' => [
                'label' => $this->address_label,
                'governorate' => $this->address_governorate,
                'district' => $this->address_district,
                'description' => $this->address_description,
                'landmark' => $this->address_landmark,
                'notes' => $this->address_notes,
                'latitude' => $this->address_latitude,
                'longitude' => $this->address_longitude,
                'is_default' => $this->address_is_default,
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
