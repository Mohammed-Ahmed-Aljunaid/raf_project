<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Enums\OrderItemStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PharmacyOfferStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PharmacyOffer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * إعادة بث طلب منتهي الصلاحية أو ملغى قبل الاعتماد كطلب عروض جديد للصيدليات.
 */
class ResendExpiredOrderAction
{
    public function execute(Order $sourceOrder, User $customer): Order
    {
        if ($sourceOrder->customer_id !== $customer->id) {
            throw ValidationException::withMessages([
                'order' => ['غير مصرح لك بإعادة إرسال هذا الطلب.'],
            ]);
        }

        if ($sourceOrder->confirmed_at !== null || ! in_array($sourceOrder->status, [OrderStatus::Pending, OrderStatus::Cancelled], true)) {
            throw ValidationException::withMessages([
                'order' => ['لا يمكن إعادة إرسال عروض لطلب تم اعتماده أو تنفيذه بالفعل.'],
            ]);
        }

        return DB::transaction(function () use ($sourceOrder, $customer): Order {
            $locked = Order::with(['orderItems', 'prescriptions'])
                ->where('id', $sourceOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newOrderNumber = Order::generateNextOrderNumber();

            /** @var Order $freshOrder */
            $freshOrder = $customer->orders()->create([
                'prescription_id' => $locked->prescription_id,
                'order_number' => $newOrderNumber,
                'status' => OrderStatus::Pending->value,
                'payment_status' => PaymentStatus::Pending->value,
                'subtotal' => 0.00,
                'delivery_fee' => 0.00,
                'base_delivery_fee' => 0.00,
                'extra_pickup_fees' => 0.00,
                'total_pickup_points' => 1,
                'total_amount' => 0.00,
                'tax_amount' => 0.00,
                'discount_amount' => 0.00,
                'insurance_coverage' => $locked->insurance_coverage,
                'customer_notes' => $locked->customer_notes,
                'delivery_address_snapshot' => $locked->delivery_address_snapshot,
                'address_label' => $locked->address_label,
                'address_governorate' => $locked->address_governorate,
                'address_district' => $locked->address_district,
                'address_description' => $locked->address_description,
                'address_landmark' => $locked->address_landmark,
                'address_notes' => $locked->address_notes,
                'address_latitude' => $locked->address_latitude,
                'address_longitude' => $locked->address_longitude,
                'address_is_default' => $locked->address_is_default,
            ]);

            foreach ($locked->orderItems as $item) {
                OrderItem::create([
                    'order_id' => $freshOrder->id,
                    'prescription_id' => $item->prescription_id,
                    'pharmacy_id' => null,
                    'medicine_id' => $item->medicine_id,
                    'medicine_name' => $item->medicine_name,
                    'concentration' => $item->concentration,
                    'pharmaceutical_form' => $item->pharmaceutical_form,
                    'quantity' => $item->quantity,
                    'unit_price' => 0.00,
                    'total_price' => 0.00,
                    'item_status' => OrderItemStatus::Pending->value,
                    'source' => $item->source?->value ?? $item->source ?? 'manual',
                    'metadata' => $item->metadata,
                ]);
            }

            $prescriptionIds = $locked->prescriptions->pluck('id')->all();
            if (! empty($prescriptionIds)) {
                $freshOrder->prescriptions()->sync($prescriptionIds);
            }

            // Close out expired offers & supersede the timed-out order cleanly
            PharmacyOffer::where('order_id', $locked->id)
                ->where('status', PharmacyOfferStatus::Submitted->value)
                ->update(['status' => PharmacyOfferStatus::Expired->value]);

            if ($locked->status === OrderStatus::Pending) {
                $locked->update([
                    'status' => OrderStatus::Cancelled->value,
                    'cancelled_reason' => 'انتهت مهلة العروض وتمت إعادة إرسال الطلب برقم '.$newOrderNumber,
                ]);
            }

            return $freshOrder->load(['orderItems', 'prescription', 'prescriptions']);
        });
    }
}

