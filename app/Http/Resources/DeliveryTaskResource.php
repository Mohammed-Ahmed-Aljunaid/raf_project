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
            'delivery_location' => $this->delivery_location_array ?? $this->delivery_location ?? [],
            'order' => $this->order ? [
                'id' => $this->order->id,
                'order_number' => $this->order->order_number ?? null,
                'status' => $this->order->status?->value ?? (string) $this->order->status,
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
            'medicines' => $this->whenLoaded('taskMedicines', function () {
                return $this->taskMedicines->map(fn ($m) => [
                    'id' => $m->id,
                    'order_item_id' => $m->order_item_id,
                    'medicine_id' => $m->orderItem?->medicine_id,
                    'medicine_name' => $m->orderItem?->medicine_name,
                    'quantity_expected' => $m->quantity_expected,
                    'quantity_actual' => $m->quantity_actual,
                    'is_verified' => (bool) $m->is_verified,
                    'verification_status' => $m->verification_status,
                    'barcode_scanned' => $m->barcode_scanned,
                    'expiration_date' => $m->expiration_date ? (is_string($m->expiration_date) ? $m->expiration_date : $m->expiration_date->format('Y-m-d')) : null,
                    'expiry_status' => $m->expiry_status,
                    'problem_reason' => $m->problem_reason,
                    'problem_image' => $m->problem_image,
                    'driver_notes' => $m->driver_notes,
                ]);
            }),
            'pickup_stops' => $this->whenLoaded('pickups', function () {
                return $this->pickups->map(fn ($p) => [
                    'id' => $p->id,
                    'pharmacy_id' => $p->pharmacy_id,
                    'pharmacy_name' => $p->pharmacy?->pharmacy_name ?? $p->pharmacy?->name,
                    'stop_sequence' => $p->stop_sequence,
                    'status' => $p->status,
                    'handover_code' => $p->handover_verification_code,
                    'arrived_at' => $p->arrived_at?->toIso8601String(),
                    'completed_at' => $p->completed_at?->toIso8601String(),
                    'problem_notes' => $p->problem_notes,
                ]);
            }),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
