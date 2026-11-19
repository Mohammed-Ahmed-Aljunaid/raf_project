<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PharmacyStatus;
use App\Models\Order;
use App\Models\Pharmacy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * PhasedPharmacySearchService
 *
 * Implements phased geographic search for suitable pharmacies based on proximity (1km -> 3km -> 5km),
 * operational readiness, accreditation status, working hours, and insurance network compatibility.
 * (Spec Section 9, Points 32-33 & Section 7, Point 25).
 */
class PhasedPharmacySearchService
{
    /**
     * Default radius in kilometers for each search phase.
     */
    public const PHASE_RADII = [
        1 => 1.0, // المرحلة الأولى: الأقرب (1 كم)
        2 => 3.0, // المرحلة الثانية: التوسيع الأوسط (3 كم)
        3 => 5.0, // المرحلة الثالثة: التوسيع الأقصى (5 كم)
    ];

    /**
     * Search suitable pharmacies for a given order in a specific phase.
     *
     * @return Collection<int, Pharmacy>
     */
    public function searchPharmaciesForOrder(Order $order, int $phase = 1): Collection
    {
        $radiusKm = self::PHASE_RADII[$phase] ?? 5.0;

        // Extract coordinates from order address snapshot or fallback
        $coordinates = $this->resolveOrderCoordinates($order);
        if ($coordinates === null) {
            return collect();
        }

        [$customerLat, $customerLng] = $coordinates;

        // Calculate Bounding Box limits to pre-filter on the database level
        $deltaLat = $radiusKm / 111.0;
        $cosLat = cos(deg2rad($customerLat));
        $deltaLng = $radiusKm / (111.0 * ($cosLat > 0.001 ? $cosLat : 1.0));

        $minLat = $customerLat - $deltaLat;
        $maxLat = $customerLat + $deltaLat;
        $minLng = $customerLng - $deltaLng;
        $maxLng = $customerLng + $deltaLng;

        // Base query: Only approved pharmacies accepting orders within bounding box
        $query = Pharmacy::query()
            ->where('status', PharmacyStatus::Approved->value)
            ->where('order_acceptance', true)
            ->whereBetween('latitude', [$minLat, $maxLat])
            ->whereBetween('longitude', [$minLng, $maxLng]);

        // Filter by insurance company and network if order has insurance
        if (! empty($order->insurance_coverage['company_name'])) {
            $companyName = $order->insurance_coverage['company_name'];
            $networkName = $order->insurance_coverage['network_or_plan'] ?? null;

            $query->where(function ($q) use ($companyName, $networkName) {
                // Check legacy comma-separated insurance_networks field or new relation
                if ($networkName) {
                    $q->where('insurance_networks', 'like', "%{$networkName}%")
                        ->orWhereExists(function ($sub) use ($companyName, $networkName) {
                            $sub->select('id')
                                ->from('pharmacy_insurance_networks')
                                ->whereColumn('pharmacy_insurance_networks.pharmacy_id', 'pharmacies.id')
                                ->where('insurance_company_name', $companyName)
                                ->where('network_name', $networkName)
                                ->where('is_active', true);
                        });
                }
            });
        }

        $pharmacies = $query->get();

        // Calculate Haversine distance and filter within radius
        return $pharmacies
            ->map(function (Pharmacy $pharmacy) use ($customerLat, $customerLng) {
                $distance = $this->calculateHaversineDistance(
                    $customerLat,
                    $customerLng,
                    (float) $pharmacy->latitude,
                    (float) $pharmacy->longitude
                );

                $pharmacy->setAttribute('distance_km', round($distance, 2));

                return $pharmacy;
            })
            ->filter(function (Pharmacy $pharmacy) use ($radiusKm) {
                // Must be within phase radius
                if ($pharmacy->distance_km > $radiusKm) {
                    return false;
                }

                // Check working hours readiness
                return $this->isPharmacyCurrentlyOpen($pharmacy);
            })
            ->sortBy('distance_km')
            ->values();
    }

    /**
     * Calculate spherical distance between two coordinate pairs using Haversine formula.
     *
     * @return float Distance in kilometers
     */
    public function calculateHaversineDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }

    /**
     * Check if pharmacy is currently open according to its working hours.
     */
    public function isPharmacyCurrentlyOpen(Pharmacy $pharmacy): bool
    {
        if (empty($pharmacy->working_hours) || ! is_array($pharmacy->working_hours)) {
            return true; // If not explicitly configured, assume open if accepting orders
        }

        $now = Carbon::now('Asia/Aden');
        $currentDay = strtolower($now->format('l')); // e.g. 'monday'
        $currentTime = $now->format('H:i');

        $todaySchedule = $pharmacy->working_hours[$currentDay] ?? null;
        if (! $todaySchedule || empty($todaySchedule['is_open'])) {
            return false;
        }

        $openTime = $todaySchedule['open'] ?? '00:00';
        $closeTime = $todaySchedule['close'] ?? '23:59';

        return $currentTime >= $openTime && $currentTime <= $closeTime;
    }

    /**
     * Resolve delivery coordinates from order address snapshot or fallback.
     *
     * @return array{0: float, 1: float}|null
     */
    private function resolveOrderCoordinates(Order $order): ?array
    {
        $snapshot = $order->delivery_address_snapshot;
        if (is_array($snapshot) && isset($snapshot['latitude'], $snapshot['longitude'])) {
            return [(float) $snapshot['latitude'], (float) $snapshot['longitude']];
        }

        // Try customer default address
        $defaultAddress = $order->customer?->customerAddresses()->where('is_default', true)->first();
        if ($defaultAddress && $defaultAddress->latitude && $defaultAddress->longitude) {
            return [(float) $defaultAddress->latitude, (float) $defaultAddress->longitude];
        }

        return null;
    }
}
