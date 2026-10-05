<?php

declare(strict_types=1);

namespace App\Services;

/**
 * DeliveryFeeCalculatorService
 *
 * Implements server-side dynamic calculation of delivery fees based on base fee,
 * number of pharmacy pickup stops, total distance, and delivery priority in Yemeni Rial (YR).
 * (Spec Section 11, Point 42 & Section 18, Points 80-81).
 */
class DeliveryFeeCalculatorService
{
    /**
     * Default base delivery fee in Yemeni Rial (YR).
     */
    public const DEFAULT_BASE_FEE_YR = 800.0;

    /**
     * Fee per additional pickup pharmacy stop beyond the first one in YR.
     */
    public const EXTRA_PICKUP_STOP_FEE_YR = 400.0;

    /**
     * Rate per kilometer in YR for distances beyond standard radius (3 km).
     */
    public const KM_RATE_YR = 100.0;

    /**
     * Free distance threshold included in base fee (in km).
     */
    public const INCLUDED_KM = 3.0;

    /**
     * Calculate total delivery fee breakdown.
     *
     * @param  int  $pickupPointsCount  Number of distinct pharmacies to pick up from
     * @param  float  $totalDistanceKm  Total estimated route distance in km
     * @param  string  $priority  'standard' or 'urgent'
     * @return array{
     *     base_delivery_fee: float,
     *     extra_pickup_fees: float,
     *     distance_fee: float,
     *     priority_fee: float,
     *     total_delivery_fee: float,
     *     total_pickup_points: int,
     *     currency: string
     * }
     */
    public function calculateFee(
        int $pickupPointsCount,
        float $totalDistanceKm = 0.0,
        string $priority = 'standard'
    ): array {
        $pickupPointsCount = max(1, $pickupPointsCount);
        $baseFee = self::DEFAULT_BASE_FEE_YR;

        // Additional stops fee (0 if 1 pharmacy, +400 YR for each additional pharmacy)
        $extraStops = max(0, $pickupPointsCount - 1);
        $extraPickupFees = $extraStops * self::EXTRA_PICKUP_STOP_FEE_YR;

        // Distance surcharge for distance exceeding included km
        $billableDistanceKm = max(0.0, $totalDistanceKm - self::INCLUDED_KM);
        $distanceFee = round($billableDistanceKm * self::KM_RATE_YR, 2);

        // Urgency / priority surcharge (e.g. 500 YR for urgent immediate delivery)
        $priorityFee = ($priority === 'urgent') ? 500.0 : 0.0;

        $totalFee = $baseFee + $extraPickupFees + $distanceFee + $priorityFee;

        return [
            'base_delivery_fee' => round($baseFee, 2),
            'extra_pickup_fees' => round($extraPickupFees, 2),
            'distance_fee' => round($distanceFee, 2),
            'priority_fee' => round($priorityFee, 2),
            'total_delivery_fee' => round($totalFee, 2),
            'total_pickup_points' => $pickupPointsCount,
            'currency' => 'YR',
        ];
    }
}
