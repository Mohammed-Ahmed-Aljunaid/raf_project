<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Models\Order;
use App\Models\Prescription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * وصفة طبية للموارد.
 *
 * @mixin Prescription
 */
class PrescriptionResource extends JsonResource
{
    /**
     * Resolve latest linked order when order relations are loaded.
     */
    private function resolveLinkedOrder(): ?Order
    {
        $candidates = collect();

        if ($this->relationLoaded('orders')) {
            $candidates = $candidates->merge($this->orders);
        }

        if ($this->relationLoaded('directOrders')) {
            $candidates = $candidates->merge($this->directOrders);
        }

        return $candidates->unique('id')->sortByDesc('id')->first();
    }

    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $linkedOrder = $this->resolveLinkedOrder();
        $offers = $linkedOrder && $linkedOrder->relationLoaded('pharmacyOffers')
            ? $linkedOrder->pharmacyOffers
            : collect();

        $offersCount = $offers->count();
        $orderStatusValue = $linkedOrder?->status?->value ?? (string) ($linkedOrder?->status ?? '');

        $effectiveStatus = $this->status?->value ?? (string) $this->status;
        if ($linkedOrder !== null) {
            $effectiveStatus = match (true) {
                in_array($orderStatusValue, ['delivered', 'completed'], true) => 'completed',
                in_array($orderStatusValue, ['confirmed', 'processing', 'out_for_delivery'], true) => 'confirmed',
                $orderStatusValue === 'cancelled' => 'cancelled',
                $offersCount > 0 => 'quoted',
                default => 'pending',
            };
        }

        $effectiveStatusLabel = match ($effectiveStatus) {
            'quoted' => "وصل {$offersCount} ردود وعروض صيدليات",
            'confirmed' => 'تم اعتماد العرض وقيد التجهيز',
            'completed' => 'مكتملة ومسلمة',
            'cancelled' => 'ملغاة',
            'pending' => 'بانتظار رد الصيدليات',
            default => $this->status?->label() ?? (string) $this->status,
        };

        $pharmacyReplies = $offers->map(function ($offer): array {
            $items = $offer->relationLoaded('items') ? $offer->items : collect();

            return [
                'offer_id' => $offer->id,
                'pharmacy_id' => $offer->pharmacy_id,
                'pharmacy_name' => $offer->pharmacy?->name ?? 'صيدلية معتمدة',
                'status' => $offer->status?->value ?? (string) $offer->status,
                'total_medicines_price' => (float) ($offer->total_medicines_price ?? 0),
                'total_customer_share' => (float) ($offer->total_customer_share ?? 0),
                'general_notes' => $offer->general_notes,
                'expires_at' => $offer->expires_at?->toIso8601String(),
                'created_at' => $offer->created_at?->toIso8601String(),
                'items' => $items->map(fn ($item): array => [
                    'medicine_id' => $item->medicine_id,
                    'medicine_name' => $item->medicine_name ?? $item->medicine?->name ?? 'صنف دوائي',
                    'concentration' => $item->medicine?->concentration,
                    'availability_status' => $item->availability_status,
                    'available_quantity' => (int) ($item->available_quantity ?? 0),
                    'unit_price' => (float) ($item->unit_price ?? 0),
                    'alternative_description' => $item->alternative_description,
                    'pharmacist_notes' => $item->pharmacist_notes,
                ])->values()->all(),
            ];
        })->values()->all();

        $snapshot = $linkedOrder?->delivery_address_snapshot;
        $addressText = $snapshot['description']
            ?? ($linkedOrder?->address_description ?? ($linkedOrder?->address_district ?? 'صنعاء'));

        return [
            'id' => $this->id,
            'image_path' => $this->image_path,
            'image_url' => $this->image_url,
            'thumb_url' => $this->thumb_url,
            'estimated_medicine_count' => $this->estimated_medicine_count,
            'customer_count_not_sure' => (bool) $this->customer_count_not_sure,
            'patient_name' => $this->patient_name,
            'phone_number' => $this->phone_number,
            'notes' => $this->notes,
            'status' => $this->status,
            'status_label' => $this->status?->label() ?? (string) $this->status,
            'effective_status' => $effectiveStatus,
            'effective_status_label' => $effectiveStatusLabel,
            'offers_count' => $offersCount,
            'linked_order' => $linkedOrder ? [
                'id' => $linkedOrder->id,
                'order_number' => $linkedOrder->order_number,
                'status' => $orderStatusValue,
                'subtotal' => (float) ($linkedOrder->subtotal ?? 0),
                'delivery_fee' => (float) ($linkedOrder->delivery_fee ?? 800),
                'total_amount' => (float) ($linkedOrder->total_amount ?? 0),
                'delivery_address' => $addressText,
                'offers_count' => $offersCount,
                'items_count' => $linkedOrder->relationLoaded('orderItems') ? $linkedOrder->orderItems->count() : 0,
                'created_at' => $linkedOrder->created_at?->toIso8601String(),
            ] : null,
            'pharmacy_replies' => $pharmacyReplies,
            'expected_medicines' => $this->expected_medicines,
            'detected_medicines' => $this->detected_medicines,
            'analyzed_at' => $this->analyzed_at,
            'reviewed_at' => $this->reviewed_at,
            'confirmed_at' => $this->confirmed_at,
            'can_proceed_to_order' => $this->canProceedToOrder(),
            'is_final' => $this->isFinal(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
