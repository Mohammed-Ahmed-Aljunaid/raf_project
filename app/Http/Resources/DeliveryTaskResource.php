<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Support\GoogleMapsRouteHelper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeliveryTaskResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $canViewSecretOtp = $user && (
            ($this->order && $this->order->customer_id === $user->id)
            || (method_exists($user, 'isStaff') && $user->isStaff())
        );

        $latestPayment = $this->order?->relationLoaded('payments')
            ? $this->order->payments->sortByDesc('id')->first()
            : $this->order?->payments()->latest('id')->first();
        $paymentMethod = match ($latestPayment?->method?->value ?? (string) ($latestPayment?->method ?? '')) {
            'wallet' => 'محفظة إلكترونية',
            'insurance' => 'تأمين طبي',
            default => 'الدفع عند الاستلام',
        };

        $deliveryFee = (float) ($this->order?->delivery_fee ?? 0);
        $totalAmount = (float) ($this->order?->total_amount ?? 0);

        $custLat = GoogleMapsRouteHelper::parseCoordinate($this->order?->address_latitude ?? ($this->delivery_location['latitude'] ?? null));
        $custLng = GoogleMapsRouteHelper::parseCoordinate($this->order?->address_longitude ?? ($this->delivery_location['longitude'] ?? null));
        $pickupStops = $this->resolvePickupStops();

        $driverLiveLocation = \Illuminate\Support\Facades\Cache::get("delivery_task:{$this->id}:driver_location");
        if (! $driverLiveLocation && isset($this->delivery_location['driver_live_location'])) {
            $driverLiveLocation = $this->delivery_location['driver_live_location'];
        }
        $driverLat = GoogleMapsRouteHelper::parseCoordinate($driverLiveLocation['latitude'] ?? null);
        $driverLng = GoogleMapsRouteHelper::parseCoordinate($driverLiveLocation['longitude'] ?? null);

        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'order_number' => $this->order?->order_number,
            'status' => $this->status?->value ?? (string) $this->status,
            'display_status' => $this->display_status ?? $this->status?->label(),
            'is_active' => (bool) $this->is_active,
            'otp' => $canViewSecretOtp ? $this->otp : null,
            'delivery_fee' => $deliveryFee,
            'total_order_amount' => $totalAmount,
            'payment_method' => $paymentMethod,
            'pickup_started_at' => $this->pickup_started_at?->toIso8601String(),
            'pickup_completed_at' => $this->pickup_completed_at?->toIso8601String(),
            'out_for_delivery_at' => $this->out_for_delivery_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'pickup_locations' => $this->pickup_locations_array ?? $this->pickup_locations ?? [],
            'delivery_location' => [
                'governorate' => $this->order?->address_governorate ?? ($this->delivery_location['governorate'] ?? null),
                'district' => $this->order?->address_district ?? ($this->delivery_location['district'] ?? null),
                'street' => $this->order?->address_description ?? ($this->delivery_location['street'] ?? null),
                'latitude' => $custLat,
                'longitude' => $custLng,
                'notes' => $this->order?->address_notes ?? ($this->delivery_location['notes'] ?? null),
                'google_maps_pin_url' => GoogleMapsRouteHelper::buildPinUrl($custLat, $custLng),
            ],
            'google_maps_route_url' => GoogleMapsRouteHelper::buildRouteUrl($driverLat, $driverLng, $pickupStops, $custLat, $custLng),
            'order' => $this->order ? [
                'id' => $this->order->id,
                'order_number' => $this->order->order_number ?? null,
                'status' => $this->order->status?->value ?? (string) $this->order->status,
                'delivery_fee' => $deliveryFee,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'delivery_otp' => $canViewSecretOtp ? $this->order->delivery_otp : null,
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
            'pickup_stops' => $pickupStops,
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
                'pharmacy_id' => $m->orderItem?->pharmacy_id,
                'pharmacy_name' => $m->orderItem?->pharmacy?->name ?? 'صيدلية معتمدة',
                'medicine_name' => $m->orderItem?->medicine_name ?? 'دواء معتمد',
                'concentration' => $m->orderItem?->concentration ?? '',
                'unit_price' => (float) ($m->orderItem?->unit_price ?? 0),
                'quantity_expected' => $m->quantity_expected ?? 1,
                'quantity_actual' => $m->quantity_actual ?? 1,
                'is_verified' => (bool) $m->is_verified,
                'is_inspected' => $m->verified_at !== null || (bool) $m->is_verified || ! empty($m->problem_reason) || in_array($m->expiry_status, ['near_expiry_review', 'expired_rejected'], true),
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
                'pharmacy_id' => $item->pharmacy_id,
                'pharmacy_name' => $item->pharmacy?->name ?? 'صيدلية معتمدة',
                'medicine_name' => $item->medicine_name ?? ($item->medicine?->name ?? 'دواء معتمد'),
                'concentration' => $item->concentration ?? '',
                'unit_price' => (float) ($item->unit_price ?? 0),
                'quantity_expected' => $item->quantity ?? 1,
                'quantity_actual' => $item->quantity ?? 1,
                'is_verified' => false,
                'verification_status' => 'pending',
                'barcode_scanned' => null,
                'expiration_date' => $item->expiry_date
                    ? (is_string($item->expiry_date) ? $item->expiry_date : $item->expiry_date->format('Y-m-d'))
                    : null,
                'expiry_status' => null,
                'problem_reason' => null,
                'problem_image' => null,
                'driver_notes' => null,
            ])->all();
        }

        return [];
    }

    /**
     * Resolve pickup stops using real coordinates only (no fake coordinate fallbacks).
     */
    protected function resolvePickupStops(): array
    {
        if ($this->relationLoaded('pickups') && $this->pickups && $this->pickups->isNotEmpty()) {
            return $this->pickups->map(fn ($p, $idx) => $this->formatPickupStop(
                id: (int) $p->id,
                pharmacyId: (int) $p->pharmacy_id,
                pharmacy: $p->pharmacy,
                stopSequence: (int) ($p->stop_sequence ?? ($idx + 1)),
                status: (string) ($p->status ?? 'pending'),
                requiresHandoverCode: ! empty($p->handover_verification_code),
                arrivedAt: $p->arrived_at?->toIso8601String(),
                completedAt: $p->completed_at?->toIso8601String(),
                problemNotes: $p->problem_notes,
            ))->all();
        }

        if ($this->order && $this->order->orderItems && $this->order->orderItems->isNotEmpty()) {
            $pharmacyIds = $this->order->orderItems->pluck('pharmacy_id')->filter()->unique();
            $pharmacies = \App\Models\Pharmacy::whereIn('id', $pharmacyIds)->get();

            return $pharmacies->values()->map(fn ($pharm, $idx) => $this->formatPickupStop(
                id: (int) $pharm->id,
                pharmacyId: (int) $pharm->id,
                pharmacy: $pharm,
                stopSequence: $idx + 1,
                status: 'pending',
                requiresHandoverCode: false,
                arrivedAt: null,
                completedAt: null,
                problemNotes: null,
            ))->all();
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPickupStop(
        int $id,
        int $pharmacyId,
        mixed $pharmacy,
        int $stopSequence,
        string $status,
        bool $requiresHandoverCode,
        ?string $arrivedAt,
        ?string $completedAt,
        ?string $problemNotes,
    ): array {
        $lat = GoogleMapsRouteHelper::parseCoordinate($pharmacy?->latitude);
        $lng = GoogleMapsRouteHelper::parseCoordinate($pharmacy?->longitude);

        return [
            'id' => $id,
            'pharmacy_id' => $pharmacyId,
            'pharmacy_name' => $pharmacy?->name ?? 'صيدلية معتمدة',
            'stop_sequence' => $stopSequence,
            'district' => $pharmacy?->district,
            'address' => $pharmacy?->address,
            'phone' => $pharmacy?->phone,
            'latitude' => $lat,
            'longitude' => $lng,
            'status' => $status,
            'requires_handover_code' => $requiresHandoverCode,
            'arrived_at' => $arrivedAt,
            'completed_at' => $completedAt,
            'problem_notes' => $problemNotes,
            'google_maps_pin_url' => GoogleMapsRouteHelper::buildPinUrl($lat, $lng),
        ];
    }
}
