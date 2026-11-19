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
        // Load all active, non-expired offers with items and pharmacies
        $offers = PharmacyOffer::with(['pharmacy', 'items.medicine', 'items.suggestedAlternative'])
            ->where('order_id', $order->id)
            ->where('status', 'submitted')
            ->where('expires_at', '>', now())
            ->get();

        if ($offers->isEmpty()) {
            return [
                'order_id' => $order->id,
                'active_offers_count' => 0,
                'strategies' => [
                    'lowest_medicine_price' => ['items' => [], 'subtotal' => 0, 'delivery_fee' => 0, 'total' => 0, 'pharmacy_count' => 0],
                    'lowest_total_cost' => ['items' => [], 'subtotal' => 0, 'delivery_fee' => 0, 'total' => 0, 'pharmacy_count' => 0],
                    'fewest_pharmacies' => ['items' => [], 'subtotal' => 0, 'delivery_fee' => 0, 'total' => 0, 'pharmacy_count' => 0],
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

        // Sort all offers ascending by price so the customer sees the best price first
        $sortedOffers = $offers->sortBy(function ($o) {
            return (float) ($o->total_medicines_price > 0 ? $o->total_medicines_price : $o->items->sum('total_price'));
        })->values();

        return [
            'order_id' => $order->id,
            'active_offers_count' => $offers->count(),
            'strategies' => [
                'lowest_medicine_price' => $lowestMedicineStrategy,
                'lowest_total_cost' => $lowestTotalCostStrategy,
                'fewest_pharmacies' => $fewestPharmaciesStrategy,
            ],
            'all_offers' => $sortedOffers,
        ];
    }

    /**
     * Selects cheapest offer item per medicine, regardless of pharmacy count.
     */
    protected function buildLowestMedicinePriceStrategy(Collection $offers): array
    {
        $selectedItems = [];
        $pharmacyIds = [];
        $medicinesSubtotal = 0.0;
        $insuranceCoverage = 0.0;
        $customerShare = 0.0;

        // Group offer items by medicine_id
        $itemsByMedicine = [];
        foreach ($offers as $offer) {
            foreach ($offer->items as $item) {
                $isAvail = $item->availability_status instanceof \App\Enums\OfferItemAvailability
                    ? $item->availability_status->isAvailable()
                    : ($item->availability_status !== 'unavailable');

                if ($isAvail && $item->available_quantity > 0) {
                    $itemsByMedicine[$item->medicine_id][] = [
                        'item' => $item,
                        'pharmacy' => $offer->pharmacy,
                    ];
                }
            }
        }

        foreach ($itemsByMedicine as $medId => $availableOptions) {
            // Sort by effective customer price ascending
            usort($availableOptions, function ($a, $b) {
                $shareA = ((float) $a['item']->customer_share_amount > 0)
                    ? (float) $a['item']->customer_share_amount
                    : ($a['item']->available_quantity * (float) $a['item']->unit_price);
                $shareB = ((float) $b['item']->customer_share_amount > 0)
                    ? (float) $b['item']->customer_share_amount
                    : ($b['item']->available_quantity * (float) $b['item']->unit_price);

                return $shareA <=> $shareB;
            });
            $best = $availableOptions[0];
            $item = $best['item'];

            $effectiveShare = ((float) $item->customer_share_amount > 0)
                ? (float) $item->customer_share_amount
                : ($item->available_quantity * (float) $item->unit_price);

            $pharmacyIds[$item->pharmacyOffer->pharmacy_id] = true;
            $medicinesSubtotal += ($item->available_quantity * (float) $item->unit_price);
            $insuranceCoverage += (float) $item->insurance_coverage_amount;
            $customerShare += $effectiveShare;

            $selectedItems[] = [
                'id' => $item->id,
                'pharmacy_offer_item_id' => $item->id,
                'medicine_id' => $item->medicine_id,
                'pharmacy_id' => $item->pharmacyOffer->pharmacy_id,
                'pharmacy_name' => $best['pharmacy']?->name ?? 'صيدلية معتمدة',
                'quantity' => $item->available_quantity,
                'available_quantity' => $item->available_quantity,
                'unit_price' => (float) $item->unit_price,
                'customer_share' => $effectiveShare,
                'is_alternative' => $item->is_alternative,
                'availability_status' => 'available',
            ];
        }

        $pharmacyCount = count($pharmacyIds);
        $deliveryFeeBreakdown = $this->deliveryFeeCalculator->calculateFee($pharmacyCount);
        $deliveryFee = $deliveryFeeBreakdown['total_delivery_fee'];
        $grandTotal = $customerShare + $deliveryFee;

        return [
            'id' => -1,
            'name' => 'أرخص سعر أدوية',
            'pharmacy_name' => 'تجزئة ذكية موفرة (توزيع الأصناف)',
            'pharmacy_address' => 'أكثر من صيدلية',
            'items' => $selectedItems,
            'total_medicines_price' => round($medicinesSubtotal, 2),
            'medicines_subtotal' => round($medicinesSubtotal, 2),
            'insurance_coverage' => round($insuranceCoverage, 2),
            'customer_share' => round($customerShare, 2),
            'delivery_fee' => round($deliveryFee, 2),
            'total_price' => round($grandTotal, 2),
            'grand_total' => round($grandTotal, 2),
            'pharmacy_count' => $pharmacyCount,
            'is_split_option' => $pharmacyCount > 1,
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
        // Sort offers by item count descending, then total price ascending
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
                return $countB <=> $countA; // Highest available items first
            }

            $priceA = (float) ($a->total_medicines_price > 0 ? $a->total_medicines_price : $a->items->sum('total_price'));
            $priceB = (float) ($b->total_medicines_price > 0 ? $b->total_medicines_price : $b->items->sum('total_price'));

            return $priceA <=> $priceB; // Lowest price first on tie
        })->values();

        $bestOffer = $sortedOffers->first();
        if (! $bestOffer) {
            return ['items' => [], 'subtotal' => 0, 'delivery_fee' => 0, 'grand_total' => 0, 'pharmacy_count' => 0];
        }

        $selectedItems = [];
        $medicinesSubtotal = 0.0;
        $insuranceCoverage = 0.0;
        $customerShare = 0.0;

        foreach ($bestOffer->items as $item) {
            $isAvail = $item->availability_status instanceof \App\Enums\OfferItemAvailability
                ? $item->availability_status->isAvailable()
                : ($item->availability_status !== 'unavailable');

            if ($isAvail) {
                $effectiveShare = ((float) $item->customer_share_amount > 0)
                    ? (float) $item->customer_share_amount
                    : ($item->available_quantity * (float) $item->unit_price);

                $medicinesSubtotal += ($item->available_quantity * (float) $item->unit_price);
                $insuranceCoverage += (float) $item->insurance_coverage_amount;
                $customerShare += $effectiveShare;

                $selectedItems[] = [
                    'id' => $item->id,
                    'pharmacy_offer_item_id' => $item->id,
                    'medicine_id' => $item->medicine_id,
                    'pharmacy_id' => $bestOffer->pharmacy_id,
                    'pharmacy_name' => $bestOffer->pharmacy?->name ?? 'صيدلية معتمدة',
                    'quantity' => $item->available_quantity,
                    'available_quantity' => $item->available_quantity,
                    'unit_price' => (float) $item->unit_price,
                    'customer_share' => $effectiveShare,
                    'is_alternative' => $item->is_alternative,
                    'availability_status' => 'available',
                ];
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
