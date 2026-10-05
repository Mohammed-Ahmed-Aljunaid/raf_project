<?php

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
            'status' => $this->status->value,
            'display_status' => $this->displayStatus,
            'is_active' => $this->isActive,
            'otp' => $this->otp,
            'pickup_started_at' => $this->pickup_started_at?->toIso8601String(),
            'pickup_completed_at' => $this->pickup_completed_at?->toIso8601String(),
            'out_for_delivery_at' => $this->out_for_delivery_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'pickup_locations' => $this->pickupLocationsArray,
            'delivery_location' => $this->deliveryLocationArray,
            'order' => [
                'id' => $this->order->id,
                'order_number' => $this->order->order_number ?? null,
                'status' => $this->order->status,
                'customer' => [
                    'id' => $this->order->customer->id,
                    'name' => $this->order->customer->name,
                    'phone' => $this->order->customer->phone,
                ] ?? null,
            ],
            'delivery_employee' => $this->delivery_employee ? [
                'id' => $this->delivery_employee->id,
                'name' => $this->delivery_employee->name,
                'phone' => $this->delivery_employee->phone,
                'employee_number' => $this->delivery_employee->employee_number,
            ] : null,
            'medicines' => $this->whenLoaded('taskMedicines', function () {
                return $this->taskMedicines->map(fn ($m) => [
                    'id' => $m->id,
                    'medicine_id' => $m->medicine_id,
                    'medicine_name' => $m->medicine_name ?? $m->medicine?->name,
                    'quantity_ordered' => $m->quantity_ordered,
                    'quantity_actual' => $m->quantity_actual,
                    'verification_status' => $m->verification_status,
                    'barcode_scanned' => $m->barcode_scanned,
                    'expiration_date' => $m->expiration_date ? (is_string($m->expiration_date) ? $m->expiration_date : $m->expiration_date->format('Y-m-d')) : null,
                ]);
            }),
            'pickup_stops' => $this->whenLoaded('pickups', function () {
                return $this->pickups->map(fn ($p) => [
                    'id' => $p->id,
                    'pharmacy_id' => $p->pharmacy_id,
                    'pharmacy_name' => $p->pharmacy?->pharmacy_name ?? $p->pharmacy?->name,
                    'stop_sequence' => $p->stop_sequence,
                    'status' => $p->status,
                    'handover_code' => $p->handover_code,
                    'arrived_at' => $p->arrived_at?->toIso8601String(),
                    'picked_up_at' => $p->picked_up_at?->toIso8601String(),
                ]);
            }),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
