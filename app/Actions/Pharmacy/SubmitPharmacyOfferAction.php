<?php

declare(strict_types=1);

namespace App\Actions\Pharmacy;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Pharmacy;
use App\Models\PharmacyOffer;
use App\Models\PharmacyOfferItem;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * SubmitPharmacyOfferAction
 *
 * Enables accredited pharmacies to submit itemized price quotes and availability for an order.
 * (Spec Section 10, Points 34-37).
 */
class SubmitPharmacyOfferAction
{
    /**
     * Default validity duration for pharmacy offers in minutes (24 hours to give customers sufficient time to review and accept).
     */
    public const OFFER_VALIDITY_MINUTES = 1440;

    /**
     * Resolve configured offer validity duration in minutes from system settings.
     */
    public static function resolveOfferValidityMinutes(): int
    {
        return max(1, (int) SystemSetting::get('pharmacy_offer_timeout_minutes', self::OFFER_VALIDITY_MINUTES));
    }

    /**
     * Execute the action.
     *
     * @param  User  $pharmacyUser  Authenticated pharmacy user
     * @param  Order  $order  The target customer order
     * @param array{
     *     items: list<array{
     *         medicine_id?: int|null,
     *         medicine_name?: string|null,
     *         availability_status: string,
     *         available_quantity: int,
     *         unit_price: float,
     *         is_alternative?: bool,
     *         suggested_alternative_id?: int|null,
     *         alternative_description?: string|null,
     *         expiration_date?: string|null,
     *         is_insurance_covered?: bool,
     *         insurance_coverage_amount?: float,
     *         customer_share_amount?: float,
     *         pharmacist_notes?: string|null
     *     }>,
     *     general_notes?: string|null
     * } $data
     */
    public function execute(Authenticatable|User|Pharmacy $pharmacyUser, Order $order, array $data): PharmacyOffer
    {
        // Guard: Pharmacy must be online / accepting orders to submit a new quote
        if ($pharmacyUser instanceof Pharmacy && ! $pharmacyUser->isAcceptingOrders()) {
            throw ValidationException::withMessages([
                'order_acceptance' => ['لا يمكن تقديم عروض أسعار جديدة بينما الصيدلية غير متصلة. يرجى تفعيل استقبال الطلبات أولاً.'],
            ]);
        }

        // Guard: Order must be open for offers
        if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Processing])) {
            throw ValidationException::withMessages([
                'order' => ['عفواً، لا يمكن تقديم عروض أسعار على هذا الطلب نظراً لتأكيده أو إلغائه.'],
            ]);
        }

        // Guard: Check if pharmacy has already submitted an active offer
        $existingOffer = PharmacyOffer::where('order_id', $order->id)
            ->where('pharmacy_id', $pharmacyUser->id)
            ->whereIn('status', ['submitted', 'accepted_partially', 'accepted_fully'])
            ->first();

        if ($existingOffer && ! $existingOffer->isExpired()) {
            throw ValidationException::withMessages([
                'offer' => ['لقد قمت بتقديم عرض نشط مسبقاً لهذا الطلب.'],
            ]);
        }

        return DB::transaction(function () use ($pharmacyUser, $order, $data) {
            $totalPrice = 0.0;
            $totalCoverage = 0.0;
            $totalCustomerShare = 0.0;

            // Pre-calculate financial totals across all items
            foreach ($data['items'] as $item) {
                if ($item['availability_status'] !== 'unavailable') {
                    $qty = (int) $item['available_quantity'];
                    $price = (float) $item['unit_price'];
                    $itemTotal = $qty * $price;
                    $coverage = (float) ($item['insurance_coverage_amount'] ?? 0.0);
                    $customerShare = (float) ($item['customer_share_amount'] ?? $itemTotal);

                    $totalPrice += $itemTotal;
                    $totalCoverage += $coverage;
                    $totalCustomerShare += $customerShare;
                }
            }

            // Create the PharmacyOffer header
            $offer = PharmacyOffer::create([
                'order_id' => $order->id,
                'pharmacy_id' => $pharmacyUser->id,
                'status' => 'submitted',
                'total_medicines_price' => round($totalPrice, 2),
                'total_insurance_coverage' => round($totalCoverage, 2),
                'total_customer_share' => round($totalCustomerShare, 2),
                'expires_at' => now()->addMinutes(self::resolveOfferValidityMinutes()),
                'general_notes' => $data['general_notes'] ?? null,
            ]);

            // Create each item record
            foreach ($data['items'] as $item) {
                $defaultCustomerShare = ($item['availability_status'] !== 'unavailable')
                    ? ((int) $item['available_quantity'] * (float) $item['unit_price'])
                    : 0.0;

                PharmacyOfferItem::create([
                    'pharmacy_offer_id' => $offer->id,
                    'medicine_id' => ! empty($item['medicine_id']) ? (int) $item['medicine_id'] : null,
                    'medicine_name' => $item['medicine_name'] ?? null,
                    'availability_status' => $item['availability_status'],
                    'available_quantity' => (int) $item['available_quantity'],
                    'unit_price' => (float) $item['unit_price'],
                    'is_alternative' => ! empty($item['is_alternative']),
                    'suggested_alternative_id' => $item['suggested_alternative_id'] ?? null,
                    'alternative_description' => $item['alternative_description'] ?? null,
                    'expiration_date' => $item['expiration_date'] ?? null,
                    'is_insurance_covered' => ! empty($item['is_insurance_covered']),
                    'insurance_coverage_amount' => (float) ($item['insurance_coverage_amount'] ?? 0.0),
                    'customer_share_amount' => (float) ($item['customer_share_amount'] ?? $defaultCustomerShare),
                    'pharmacist_notes' => $item['pharmacist_notes'] ?? null,
                    'is_selected_by_customer' => false,
                ]);
            }

            return $offer->load('items');
        });
    }
}
