<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Enums\OrderSourceType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PharmacyOfferItem;
use App\Models\User;
use App\Services\DeliveryFeeCalculatorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * AcceptPharmacyOfferAction
 *
 * Implements order splitting and acceptance (Spec Sections 10, 11, 12):
 * - Assigns selected medicine items to specific pharmacies (Order Splitting).
 * - Locks reserved quantities at pharmacies.
 * - Computes final server-side delivery fees based on pickup stops count in Yemeni Rial (YR).
 * - Generates delivery OTP and transitions order to Confirmed status.
 */
class AcceptPharmacyOfferAction
{
    public function __construct(
        protected DeliveryFeeCalculatorService $deliveryFeeCalculator
    ) {}

    /**
     * Execute offer acceptance and splitting.
     *
     * @param list<array{
     *     pharmacy_offer_item_id: int,
     *     quantity?: int
     * }> $selections
     */
    public function execute(Order $order, User $customer, array $selections): Order
    {
        if ($order->customer_id !== $customer->id) {
            throw ValidationException::withMessages([
                'order' => ['غير مصرح لك بتأكيد هذا الطلب.'],
            ]);
        }

        if (empty($selections)) {
            throw ValidationException::withMessages([
                'selections' => ['يجب اختيار صنف واحد على الأقل للمتابعة.'],
            ]);
        }

        return DB::transaction(function () use ($order, $selections) {
            $order = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Processing])) {
                throw ValidationException::withMessages([
                    'order' => ['تم تأكيد هذا الطلب مسبقاً أو أنه غير مؤهل للاختيار.'],
                ]);
            }

            $distinctPharmacyIds = [];
            $medicinesSubtotal = 0.0;
            $insuranceCoverageTotal = 0.0;
            $customerShareTotal = 0.0;

            // Clear previous draft order items if any
            $order->orderItems()->delete();

            // Process each selected offer item
            foreach ($selections as $selection) {
                $offerItem = PharmacyOfferItem::with('pharmacyOffer', 'medicine')->findOrFail($selection['pharmacy_offer_item_id']);
                $offer = $offerItem->pharmacyOffer;

                if ($offer->isExpired()) {
                    throw ValidationException::withMessages([
                        'offer' => ["انتهت صلاحية عرض الصيدلية لهذا الدواء ({$offerItem->medicine->name}). يرجى تحديث العروض."],
                    ]);
                }

                $qty = isset($selection['quantity']) ? (int) $selection['quantity'] : $offerItem->available_quantity;
                $qty = min($qty, $offerItem->available_quantity);
                if ($qty <= 0) {
                    continue;
                }

                $pharmacyId = $offer->pharmacy_id;
                $distinctPharmacyIds[$pharmacyId] = true;

                $unitPrice = (float) $offerItem->unit_price;
                $itemSubtotal = $qty * $unitPrice;
                $coverage = (float) $offerItem->insurance_coverage_amount;
                $copay = (float) $offerItem->customer_share_amount;

                $medicinesSubtotal += $itemSubtotal;
                $insuranceCoverageTotal += $coverage;
                $customerShareTotal += ($copay > 0 ? $copay : $itemSubtotal);

                // Mark offer item as selected
                $offerItem->update(['is_selected_by_customer' => true]);

                // Create confirmed OrderItem with assigned pharmacy_id (Order Splitting)
                OrderItem::create([
                    'order_id' => $order->id,
                    'pharmacy_id' => $pharmacyId,
                    'medicine_id' => $offerItem->medicine_id,
                    'pharmacy_offer_item_id' => $offerItem->id,
                    'medicine_name' => $offerItem->medicine->name,
                    'concentration' => $offerItem->medicine->concentration,
                    'pharmaceutical_form' => $offerItem->medicine->dosage_form?->value ?? 'tablet',
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'total_price' => $itemSubtotal,
                    'unit_price_before_insurance' => $unitPrice,
                    'insurance_coverage_amount' => $coverage,
                    'customer_copay_amount' => $copay,
                    'is_alternative' => $offerItem->is_alternative,
                    'original_medicine_id' => $offerItem->is_alternative ? $offerItem->medicine_id : null,
                    'batch_number' => null,
                    'expiry_date' => $offerItem->expiration_date,
                    'item_status' => 'reserved',
                    'source' => OrderSourceType::Manual,
                ]);

                // Update offer status
                $offer->update(['status' => 'accepted_partially']);
            }

            // Calculate server-side delivery fee breakdown based on distinct pickup stops
            $pickupPointsCount = count($distinctPharmacyIds);
            $feeBreakdown = $this->deliveryFeeCalculator->calculateFee($pickupPointsCount);

            $baseDeliveryFee = $feeBreakdown['base_delivery_fee'];
            $extraPickupFees = $feeBreakdown['extra_pickup_fees'];
            $totalDeliveryFee = $feeBreakdown['total_delivery_fee'];
            $grandTotal = $customerShareTotal + $totalDeliveryFee;

            // Generate secure 6-digit delivery OTP for mutual driver-customer confirmation
            $deliveryOtp = (string) mt_rand(100000, 999999);

            // Update order financial summary and status
            $order->update([
                'status' => OrderStatus::Confirmed,
                'subtotal' => round($medicinesSubtotal, 2),
                'base_delivery_fee' => round($baseDeliveryFee, 2),
                'extra_pickup_fees' => round($extraPickupFees, 2),
                'delivery_fee' => round($totalDeliveryFee, 2),
                'total_pickup_points' => $pickupPointsCount,
                'total_amount' => round($grandTotal, 2),
                'delivery_otp' => $deliveryOtp,
                'confirmed_at' => now(),
            ]);

            return $order->load(['orderItems.pharmacy', 'orderItems.medicine']);
        });
    }
}
