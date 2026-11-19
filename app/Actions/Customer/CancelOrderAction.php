<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * CancelOrderAction
 *
 * Implements cancellation rules and operational fee calculations across order lifecycles:
 * - Free cancellation during drafting, searching, and offer review (Point 58).
 * - Full refund if confirmed before preparation / driver assignment (Point 59).
 * - Operational fee retention if preparation started or driver assigned (Point 60).
 * - Blocks automatic cancellation once driver has picked up medicines (Point 61).
 * (Spec Section 14, Points 58-66).
 */
class CancelOrderAction
{
    /**
     * Execute order cancellation.
     *
     * @param  User  $user  User initiating the cancellation (Customer or Admin)
     * @return array{
     *     order: Order,
     *     operational_fee_deducted: float,
     *     refundable_amount: float,
     *     message: string
     * }
     */
    public function execute(Order $order, User $user, string $reason): array
    {
        // Guard 1: Once medicines are in driver custody, automatic cancellation is prohibited (Point 61)
        if ($order->status === OrderStatus::OutForDelivery || $order->status === OrderStatus::Delivered) {
            throw ValidationException::withMessages([
                'order' => ['لا يمكن إلغاء الطلب تلقائياً بعد استلام الأدوية من الصيدلية وخروجها مع السائق. يرجى التواصل مع فريق العمليات.'],
            ]);
        }

        if ($order->isFinal()) {
            throw ValidationException::withMessages([
                'order' => ['هذا الطلب في حالة نهائية مسبقاً ولا يمكن إلغاؤه.'],
            ]);
        }

        return DB::transaction(function () use ($order, $user, $reason) {
            $operationalFee = 0.0;
            $paidTotal = (float) $order->total_amount;

            // Scenario A: Free cancellation before pharmacy reservation / confirmation (Point 58)
            if ($order->status === OrderStatus::Pending || $order->status === OrderStatus::Processing && ! $order->confirmed_at) {
                $operationalFee = 0.0;
                $refundableAmount = $paidTotal;
                $message = 'تم إلغاء الطلب بالكامل دون أي رسوم تشغيلية.';
            }
            // Scenario B: Preparation started or driver assigned: retain delivery fees as operational cost (Point 60)
            elseif ($order->status === OrderStatus::Confirmed || $order->status === OrderStatus::Processing) {
                $operationalFee = (float) $order->delivery_fee;
                $refundableAmount = max(0.0, $paidTotal - $operationalFee);
                $message = "تم إلغاء الطلب مع احتساب رسوم تشغيلية قدرها {$operationalFee} ريال يمني لتغطية تكاليف التجهيز.";
            } else {
                $operationalFee = 0.0;
                $refundableAmount = $paidTotal;
                $message = 'تم إلغاء الطلب بنجاح.';
            }

            // Auto-refund to customer wallet if paid via electronic wallet
            $walletPayment = $order->payments()
                ->where('method', 'wallet')
                ->whereIn('status', [\App\Enums\PaymentStatus::Paid, 'paid', 'completed'])
                ->first();

            $isWalletPaid = $walletPayment !== null;

            if ($isWalletPaid && $refundableAmount > 0) {
                $wallet = \App\Models\Wallet::where('user_id', $order->customer_id)->first();
                if ($wallet) {
                    app(\App\Actions\Customer\ProcessWalletTransactionAction::class)->execute($wallet, [
                        'type' => 'refund',
                        'amount' => $refundableAmount,
                        'description' => "استرداد مالي تلقائي للطلب الملغى برقم: {$order->order_number}",
                    ]);
                    $walletPayment->update(['status' => 'refunded']);
                }
            }

            // Release pharmacy reservations and update items
            $order->orderItems()->update(['item_status' => 'cancelled']);

            // Expire / cancel submitted pharmacy offers
            $order->pharmacyOffers()->update(['status' => 'cancelled']);

            // Cancel active delivery task and release driver
            foreach ($order->deliveryTasks as $deliveryTask) {
                if ($deliveryTask->status !== \App\Enums\DeliveryTaskStatus::Delivered && $deliveryTask->status !== \App\Enums\DeliveryTaskStatus::Cancelled) {
                    $deliveryTask->update([
                        'status' => \App\Enums\DeliveryTaskStatus::Cancelled,
                    ]);
                    if ($deliveryTask->deliveryEmployee) {
                        $deliveryTask->deliveryEmployee->update(['is_available' => true]);
                    }
                }
            }

            // Update order status
            $order->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_reason' => $reason,
                'cancelled_by' => $user->id,
            ]);

            return [
                'order' => $order->fresh(),
                'operational_fee_deducted' => round($operationalFee, 2),
                'refundable_amount' => round($refundableAmount, 2),
                'message' => $message,
            ];
        });
    }
}
