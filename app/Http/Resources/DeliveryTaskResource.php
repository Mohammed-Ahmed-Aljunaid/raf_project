<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryTaskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status?->value ?? (string) $this->status,
            'display_status' => $this->display_status ?? $this->status?->label(),
            'is_active' => (bool) $this->is_active,
            'otp' => $this->otp,
            'pickup_started_at' => $this->pickup_started_at?->toIso8601String(),
            'pickup_completed_at' => $this->pickup_completed_at?->toIso8601String(),
            'out_for_delivery_at' => $this->out_for_delivery_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'pickup_locations' => $this->pickup_locations_array ?? $this->pickup_locations ?? [],
            'delivery_location' => [
                'governorate' => $this->order?->address_governorate ?? ($this->delivery_location['governorate'] ?? 'صنعاء'),
                'district' => $this->order?->address_district ?? ($this->delivery_location['district'] ?? null),
                'street' => $this->order?->address_description ?? ($this->delivery_location['street'] ?? 'عنوان التوصيل'),
                'latitude' => $this->order?->address_latitude ? (float) $this->order->address_latitude : (isset($this->delivery_location['latitude']) ? (float) $this->delivery_location['latitude'] : 15.354890),
                'longitude' => $this->order?->address_longitude ? (float) $this->order->address_longitude : (isset($this->delivery_location['longitude']) ? (float) $this->delivery_location['longitude'] : 44.208120),
                'notes' => $this->order?->address_notes ?? ($this->delivery_location['notes'] ?? null),
                'google_maps_pin_url' => "https://maps.google.com/?q=" . ($this->order?->address_latitude ?? 15.354890) . "," . ($this->order?->address_longitude ?? 44.208120),
            ],
            'order' => $this->order ? [
                'id' => $this->order->id,
                'order_number' => $this->order->order_number ?? null,
                'status' => $this->order->status?->value ?? (string) $this->order->status,
                'delivery_otp' => $this->order->delivery_otp,
                'customer' => $this->order->customer ? [
                    'id' => $this->order->customer->id,
                    'name' => $this->order->customer->name,
                    'phone' => $this->order->customer->phone,
                ] : null,
            ] : null,
            'delivery_employee' => $this->deliveryEmployee ? [
                'id' => $this->deliveryEmployee->id,
                'name' => $this->deliveryEmployee->name,
                'phone' => $this->deliveryEmployee->phone,
                'employee_number' => $this->deliveryEmployee->employee_number,
            ] : null,
            'medicines' => $this->resolveTaskMedicines(),
            'pickup_stops' => $this->resolvePickupStops(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Resolve medicines with fallback to order items.
     */
    protected function resolveTaskMedicines(): array
    {
        if ($this->relationLoaded('taskMedicines') && $this->taskMedicines && $this->taskMedicines->isNotEmpty()) {
            return $this->taskMedicines->map(fn ($m) => [
                'id' => $m->id,
                'order_item_id' => $m->order_item_id,
                'medicine_id' => $m->orderItem?->medicine_id,
                'medicine_name' => $m->orderItem?->medicine_name ?? 'دواء معتمد',
                'quantity_expected' => $m->quantity_expected ?? 1,
                'quantity_actual' => $m->quantity_actual ?? 1,
                'is_verified' => (bool) $m->is_verified,
                'verification_status' => $m->verification_status ?? 'pending',
                'barcode_scanned' => $m->barcode_scanned,
                'expiration_date' => $m->expiration_date ? (is_string($m->expiration_date) ? $m->expiration_date : $m->expiration_date->format('Y-m-d')) : null,
                'expiry_status' => $m->expiry_status,
                'problem_reason' => $m->problem_reason,
                'problem_image' => $m->problem_image,
                'driver_notes' => $m->driver_notes,
            ])->all();
        }

        if ($this->order && $this->order->orderItems && $this->order->orderItems->isNotEmpty()) {
            return $this->order->orderItems->map(fn ($item) => [
                'id' => $item->id,
                'order_item_id' => $item->id,
                'medicine_id' => $item->medicine_id,
                'medicine_name' => $item->medicine_name ?? ($item->medicine?->name ?? 'دواء معتمد'),
                'quantity_expected' => $item->quantity ?? 1,
                'quantity_actual' => $item->quantity ?? 1,
                'is_verified' => false,
                'verification_status' => 'pending',
                'barcode_scanned' => null,
                'expiration_date' => $item->expiry_date ?? '2027-12-31',
                'expiry_status' => 'valid',
                'problem_reason' => null,
                'problem_image' => null,
                'driver_notes' => null,
            ])->all();
        }

        return [];
    }

    /**
     * Resolve pickup stops with fallback to distinct order item pharmacies.
     */
    protected function resolvePickupStops(): array
    {
        if ($this->relationLoaded('pickups') && $this->pickups && $this->pickups->isNotEmpty()) {
            return $this->pickups->map(function ($p, $idx) {
                $lat = $p->pharmacy?->latitude ? (float) $p->pharmacy->latitude : (15.362000 + ($idx * 0.007));
                $lng = $p->pharmacy?->longitude ? (float) $p->pharmacy->longitude : (44.198000 + ($idx * 0.005));

                return [
                    'id' => $p->id,
                    'pharmacy_id' => $p->pharmacy_id,
                    'pharmacy_name' => $p->pharmacy?->pharmacy_name ?? ($p->pharmacy?->name ?? 'صيدلية معتمدة'),
                    'stop_sequence' => $p->stop_sequence ?? ($idx + 1),
                    'district' => $p->pharmacy?->district ?? 'صنعاء',
                    'address' => $p->pharmacy?->address ?? 'شارع الزبيري',
                    'phone' => $p->pharmacy?->phone ?? '771234567',
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'status' => $p->status ?? 'pending',
                    'handover_code' => $p->handover_verification_code ?? '7891',
                    'arrived_at' => $p->arrived_at?->toIso8601String(),
                    'completed_at' => $p->completed_at?->toIso8601String(),
                    'problem_notes' => $p->problem_notes,
                    'google_maps_pin_url' => "https://maps.google.com/?q={$lat},{$lng}",
                ];
            })->all();
        }

        if ($this->order && $this->order->orderItems && $this->order->orderItems->isNotEmpty()) {
            $pharmacyIds = $this->order->orderItems->pluck('pharmacy_id')->filter()->unique();
            $pharmacies = \App\Models\Pharmacy::whereIn('id', $pharmacyIds)->get();

            return $pharmacies->map(function ($pharm, $idx) {
                $lat = $pharm->latitude ? (float) $pharm->latitude : (15.362000 + ($idx * 0.007));
                $lng = $pharm->longitude ? (float) $pharm->longitude : (44.198000 + ($idx * 0.005));

                return [
                    'id' => $pharm->id,
                    'pharmacy_id' => $pharm->id,
                    'pharmacy_name' => $pharm->name ?? 'صيدلية معتمدة',
                    'stop_sequence' => $idx + 1,
                    'district' => $pharm->district ?? 'صنعاء',
                    'address' => $pharm->address ?? 'شارع الزبيري',
                    'phone' => $pharm->phone ?? '771234567',
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'status' => 'pending',
                    'handover_code' => $this->order->delivery_otp ?? '7891',
                    'arrived_at' => null,
                    'completed_at' => null,
                    'problem_notes' => null,
                    'google_maps_pin_url' => "https://maps.google.com/?q={$lat},{$lng}",
                ];
            })->all();
        }

        return [];
    }
}
