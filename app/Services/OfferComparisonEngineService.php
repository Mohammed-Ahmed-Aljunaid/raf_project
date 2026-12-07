<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\PharmacyOffer;
use Illuminate\Support\Collection;

/**
 * OfferComparisonEngineService
 *
 * Analyzes received pharmacy offers and computes optimal order options for the customer:
 * 1. Lowest medicine price (أرخص سعر أدوية)
 * 2. Lowest total customer out-of-pocket (أقل إجمالي يدفع العميل شاملاً التوصيل)
 * 3. Fewest pharmacies (أقل عدد صيدليات)
 * 4. Fastest delivery (أسرع توصيل)
 * (Spec Section 11, Points 38-41).
 */
class OfferComparisonEngineService
{
    public function __construct(
        protected DeliveryFeeCalculatorService $deliveryFeeCalculator
    ) {}

    /**
     * Compare active offers for an order and return structured strategies.
     *
     * @return array{
     *     order_id: int,
     *     active_offers_count: int,
     *     strategies: array{
     *         lowest_medicine_price: array<string, mixed>,
     *         lowest_total_cost: array<string, mixed>,
     *         fewest_pharmacies: array<string, mixed>
     *     },
     *     all_offers: Collection
     * }
     */
    public function compareOffers(Order $order): array
    {
        // Load all active, non-expired offers (including offers with null expires_at)
        $offers = PharmacyOffer::with(['pharmacy', 'items.medicine', 'items.suggestedAlternative'])
            ->where('order_id', $order->id)
            ->where('status', 'submitted')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get();

        $baseFee = (float) ($this->deliveryFeeCalculator->calculateFee(1)['total_delivery_fee'] ?? DeliveryFeeCalculatorService::DEFAULT_BASE_FEE_YR);
        $twoStopBreakdown = $this->deliveryFeeCalculator->calculateFee(2);
        $extraStopFee = (float) ($twoStopBreakdown['extra_pickup_fees'] ?? DeliveryFeeCalculatorService::EXTRA_PICKUP_STOP_FEE_YR);

        if ($offers->isEmpty()) {
            $expiredOffersCount = PharmacyOffer::where('order_id', $order->id)
                ->where('status', 'submitted')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->count();

            return [
                'order_id' => $order->id,
                'active_offers_count' => 0,
                'expired_offers_count' => $expiredOffersCount,
                'delivery_pricing' => [
                    'base_fee' => round($baseFee, 2),
                    'extra_stop_fee' => round($extraStopFee, 2),
                ],
                'strategies' => [
                    'lowest_medicine_price' => $this->emptyStrategy(-1, 'أرخص سعر أدوية'),
                    'lowest_total_cost' => $this->emptyStrategy(-2, 'أقل إجمالي يدفع العميل (مع التوصيل)'),
                    'fewest_pharmacies' => $this->emptyStrategy(-3, 'أقل عدد صيدليات (صيدلية واحدة)'),
                ],
                'all_offers' => collect(),
            ];
        }

        // Strategy 1: Lowest Medicine Price (Pick the absolute cheapest available offer item for each requested medicine)
        $lowestMedicineStrategy = $this->buildLowestMedicinePriceStrategy($offers);

        // Strategy 2: Fewest Pharmacies (Find single pharmacy that has most items and cheapest single basket)
        $fewestPharmaciesStrategy = $this->buildFewestPharmaciesStrategy($offers);

        // Strategy 3: Lowest Total Cost (Balances medicine price with extra pickup stop delivery fees)
        $lowestTotalCostStrategy = $this->buildLowestTotalCostStrategy($lowestMedicineStrategy, $fewestPharmaciesStrategy);

        // Sort all offers ascending by price and attach dynamic single-stop delivery fee
        $singleStopDeliveryFee = $baseFee;
        $sortedOffers = $offers->sortBy(function ($o) {
            return (float) ($o->total_medicines_price > 0
                ? $o->total_medicines_price
                : $o->items->sum(fn ($it) => (int) $it->available_quantity * (float) $it->unit_price));
        })->values()->map(function ($offer) use ($singleStopDeliveryFee) {
            $medTotal = (float) ($offer->total_medicines_price > 0
                ? $offer->total_medicines_price
                : $offer->items->sum(fn ($it) => (int) $it->available_quantity * (float) $it->unit_price));
            $customerShare = $offer->items->contains(fn ($it) => (bool) $it->is_insurance_covered)
                ? (float) $offer->total_customer_share
                : ((float) $offer->total_customer_share > 0 ? (float) $offer->total_customer_share : $medTotal);
            $offer->setAttribute('delivery_fee', round($singleStopDeliveryFee, 2));
            $offer->setAttribute('total_price', round($customerShare + $singleStopDeliveryFee, 2));

            return $offer;
        });

        return [
            'order_id' => $order->id,
            'active_offers_count' => $offers->count(),
            'delivery_pricing' => [
                'base_fee' => round($baseFee, 2),
                'extra_stop_fee' => round($extraStopFee, 2),
            ],
            'strategies' => [
                'lowest_medicine_price' => $lowestMedicineStrategy,
                'lowest_total_cost' => $lowestTotalCostStrategy,
                'fewest_pharmacies' => $fewestPharmaciesStrategy,
            ],
            'all_offers' => $sortedOffers,
        ];
    }

    protected function emptyStrategy(int $id, string $name): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'items' => [],
            'total_medicines_price' => 0.0,
            'medicines_subtotal' => 0.0,
            'subtotal' => 0.0,
            'insurance_coverage' => 0.0,
            'customer_share' => 0.0,
            'delivery_fee' => 0.0,
            'total_price' => 0.0,
            'grand_total' => 0.0,
            'total' => 0.0,
            'pharmacy_count' => 0,
            'split_pharmacy_names' => [],
            'is_split_option' => false,
            'available_items_count' => 0,
            'total_items_count' => 0,
            'currency' => 'YR',
        ];
    }

    protected function formatStrategyItem(\App\Models\PharmacyOfferItem $item, \App\Models\PharmacyOffer $offer): array
    {
        $availabilityValue = $item->availability_status instanceof \App\Enums\OfferItemAvailability
            ? $item->availability_status->value
            : (string) ($item->availability_status ?? 'available');
        $effectiveShare = $item->is_insurance_covered
            ? max(0.0, (float) $item->customer_share_amount)
            : ((float) $item->customer_share_amount > 0
                ? (float) $item->customer_share_amount
                : ($item->available_quantity * (float) $item->unit_price));

        return [
            'id' => $item->id,
            'pharmacy_offer_item_id' => $item->id,
            'medicine_id' => $item->medicine_id,
            'medicine_name' => $item->medicine?->name ?? $item->medicine_name ?? 'دواء',
            'pharmacy_id' => $offer->pharmacy_id,
            'pharmacy_name' => $offer->pharmacy?->name ?? 'صيدلية معتمدة',
            'quantity' => $item->available_quantity,
            'available_quantity' => $item->available_quantity,
            'unit_price' => (float) $item->unit_price,
            'customer_share' => $effectiveShare,
            'is_alternative' => (bool) $item->is_alternative,
            'availability_status' => $availabilityValue,
            'alternative_description' => $item->alternative_description,
            'suggested_alternative_id' => $item->suggested_alternative_id,
            'suggested_alternative' => $item->suggestedAlternative ? [
                'id' => $item->suggestedAlternative->id,
                'name' => $item->suggestedAlternative->name,
                'price' => (float) $item->unit_price,
            ] : null,
        ];
    }

    protected function buildLowestMedicinePriceStrategy(Collection $offers): array
    {
        $selectedItems = [];
        $pharmacyNames = [];
        $medicinesSubtotal = 0.0;
        $insuranceCoverage = 0.0;
        $customerShare = 0.0;

        $itemsByMedicine = [];
        foreach ($offers as $offer) {
            foreach ($offer->items as $item) {
                $isAvail = $item->availability_status instanceof \App\Enums\OfferItemAvailability
                    ? $item->availability_status->isAvailable()
                    : ($item->availability_status !== 'unavailable');

                if ($isAvail && $item->available_quantity > 0) {
                    $groupKey = $item->medicine_id
                        ? 'id_'.$item->medicine_id
                        : 'name_'.mb_strtolower(trim((string) ($item->medicine_name ?? $item->id)));

                    $itemsByMedicine[$groupKey][] = [
                        'item' => $item,
                        'offer' => $offer,
                    ];
                }
            }
        }

        foreach ($itemsByMedicine as $availableOptions) {
            usort($availableOptions, function ($a, $b) {
                $shareA = $a['item']->is_insurance_covered
                    ? max(0.0, (float) $a['item']->customer_share_amount)
                    : ((float) $a['item']->customer_share_amount > 0
                        ? (float) $a['item']->customer_share_amount
                        : ($a['item']->available_quantity * (float) $a['item']->unit_price));
                $shareB = $b['item']->is_insurance_covered
                    ? max(0.0, (float) $b['item']->customer_share_amount)
                    : ((float) $b['item']->customer_share_amount > 0
                        ? (float) $b['item']->customer_share_amount
                        : ($b['item']->available_quantity * (float) $b['item']->unit_price));

                return $shareA <=> $shareB;
            });

            $best = $availableOptions[0];
            $item = $best['item'];
            $offer = $best['offer'];
            $formatted = $this->formatStrategyItem($item, $offer);

            $pharmacyNames[$offer->pharmacy_id] = $formatted['pharmacy_name'];
            $medicinesSubtotal += ($item->available_quantity * (float) $item->unit_price);
            $insuranceCoverage += (float) $item->insurance_coverage_amount;
            $customerShare += $formatted['customer_share'];
            $selectedItems[] = $formatted;
        }

        $pharmacyCount = max(1, count($pharmacyNames));
        $deliveryFeeBreakdown = $this->deliveryFeeCalculator->calculateFee($pharmacyCount);
        $deliveryFee = empty($selectedItems) ? 0.0 : $deliveryFeeBreakdown['total_delivery_fee'];
        $grandTotal = $customerShare + $deliveryFee;

        return [
            'id' => -1,
            'name' => 'أرخص سعر أدوية',
            'pharmacy_name' => count($pharmacyNames) === 1
                ? reset($pharmacyNames)
                : 'تجزئة ذكية موفرة ('.count($pharmacyNames).' صيدليات)',
            'pharmacy_address' => count($pharmacyNames) > 1 ? 'أكثر من صيدلية' : 'صيدلية واحدة',
            'split_pharmacy_names' => array_values($pharmacyNames),
            'items' => $selectedItems,
            'total_medicines_price' => round($medicinesSubtotal, 2),
            'medicines_subtotal' => round($medicinesSubtotal, 2),
            'insurance_coverage' => round($insuranceCoverage, 2),
            'customer_share' => round($customerShare, 2),
            'delivery_fee' => round($deliveryFee, 2),
            'total_price' => round($grandTotal, 2),
            'grand_total' => round($grandTotal, 2),
            'pharmacy_count' => empty($selectedItems) ? 0 : count($pharmacyNames),
            'is_split_option' => count($pharmacyNames) > 1,
            'available_items_count' => count($selectedItems),
            'total_items_count' => count($selectedItems),
            'currency' => 'YR',
        ];
    }

    /**
     * Prioritizes a single pharmacy covering the maximum items to minimize delivery stops,
     * breaking ties by the lowest total price.
     */
    protected function buildFewestPharmaciesStrategy(Collection $offers): array
    {
        $sortedOffers = $offers->sort(function ($a, $b) {
            $countA = $a->items->filter(function ($it) {
                return $it->availability_status instanceof \App\Enums\OfferItemAvailability
                    ? $it->availability_status->isAvailable()
                    : ($it->availability_status !== 'unavailable');
            })->count();

            $countB = $b->items->filter(function ($it) {
                return $it->availability_status instanceof \App\Enums\OfferItemAvailability
                    ? $it->availability_status->isAvailable()
                    : ($it->availability_status !== 'unavailable');
            })->count();

            if ($countA !== $countB) {
                return $countB <=> $countA;
            }

            $priceA = (float) ($a->total_medicines_price > 0
                ? $a->total_medicines_price
                : $a->items->sum(fn ($it) => (int) $it->available_quantity * (float) $it->unit_price));
            $priceB = (float) ($b->total_medicines_price > 0
                ? $b->total_medicines_price
                : $b->items->sum(fn ($it) => (int) $it->available_quantity * (float) $it->unit_price));

            return $priceA <=> $priceB;
        })->values();

        $bestOffer = $sortedOffers->first();
        if (! $bestOffer) {
            return $this->emptyStrategy(-3, 'أقل عدد صيدليات (صيدلية واحدة)');
        }

        $selectedItems = [];
        $medicinesSubtotal = 0.0;
        $insuranceCoverage = 0.0;
        $customerShare = 0.0;

        foreach ($bestOffer->items as $item) {
            $isAvail = $item->availability_status instanceof \App\Enums\OfferItemAvailability
                ? $item->availability_status->isAvailable()
                : ($item->availability_status !== 'unavailable');

            if ($isAvail && $item->available_quantity > 0) {
                $formatted = $this->formatStrategyItem($item, $bestOffer);
                $medicinesSubtotal += ($item->available_quantity * (float) $item->unit_price);
                $insuranceCoverage += (float) $item->insurance_coverage_amount;
                $customerShare += $formatted['customer_share'];
                $selectedItems[] = $formatted;
            }
        }

        $deliveryFeeBreakdown = $this->deliveryFeeCalculator->calculateFee(1);
        $deliveryFee = $deliveryFeeBreakdown['total_delivery_fee'];
        $grandTotal = $customerShare + $deliveryFee;

        return [
            'id' => $bestOffer->id,
            'pharmacy_id' => $bestOffer->pharmacy_id,
            'name' => 'أقل عدد صيدليات (صيدلية واحدة)',
            'pharmacy_name' => $bestOffer->pharmacy?->name ?? 'صيدلية واحدة مجمعة',
            'pharmacy_address' => $bestOffer->pharmacy?->address ?? 'صنعاء',
            'items' => $selectedItems,
            'total_medicines_price' => round($medicinesSubtotal, 2),
            'medicines_subtotal' => round($medicinesSubtotal, 2),
            'insurance_coverage' => round($insuranceCoverage, 2),
            'customer_share' => round($customerShare, 2),
            'delivery_fee' => round($deliveryFee, 2),
            'total_price' => round($grandTotal, 2),
            'grand_total' => round($grandTotal, 2),
            'pharmacy_count' => 1,
            'is_split_option' => false,
            'available_items_count' => count($selectedItems),
            'total_items_count' => count($selectedItems),
            'currency' => 'YR',
        ];
    }

    /**
     * Determines which overall option yields the lowest total out-of-pocket payment for the customer.
     */
    protected function buildLowestTotalCostStrategy(array $lowestMedicine, array $fewestPharmacies): array
    {
        $lowestMedTotal = $lowestMedicine['grand_total'] ?? PHP_FLOAT_MAX;
        $fewestPharmTotal = $fewestPharmacies['grand_total'] ?? PHP_FLOAT_MAX;

        if ($fewestPharmTotal <= $lowestMedTotal && ! empty($fewestPharmacies['items'])) {
            $strategy = $fewestPharmacies;
            $strategy['name'] = 'أقل إجمالي يدفع العميل (مع التوصيل)';
            $strategy['id'] = $fewestPharmacies['id'] ?? -2;

            return $strategy;
        }

        $strategy = $lowestMedicine;
        $strategy['name'] = 'أقل إجمالي يدفع العميل (مع التوصيل)';
        $strategy['id'] = -2;

        return $strategy;
    }
}
