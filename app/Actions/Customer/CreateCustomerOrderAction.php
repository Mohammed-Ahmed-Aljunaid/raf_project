<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderAudit;
use App\Models\OrderItem;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * إنشاء طلب عميل جديد.
 */
class CreateCustomerOrderAction
{
    /**
     * Execute the action.
     *
     * @param  array<string, mixed>  $data  Validated data from the request
     * @return Order
     */
    public function execute(array $data): Order
    {
        // Ensure we have an authenticated user
        $user = Auth::user();
        if (! $user || ! $user->hasRole('customer')) {
            throw ValidationException::withMessages([
                'user' => ['غير مصرح به.'],
            ]);
        }

        return DB::transaction(function () use ($user, $data) {
            // Get the address to snapshot
            $address = CustomerAddress::findOrFail($data['address_id']);
            // Ensure the address belongs to the user
            if ($address->user_id !== $user->id) {
                throw ValidationException::withMessages([
                    'address_id' => ['العنوان غير صالح أو لا ينتمي لك.'],
                ]);
            }

            // Calculate totals from items
            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $subtotal += (float) $item['quantity'] * (float) $item['unit_price'];
            }

            // Use provided delivery_fee, discount, tax or default to 0
            $delivery_fee = $data['delivery_fee'] ?? 0.0;
            $discount_amount = $data['discount_amount'] ?? 0.0;
            $tax_amount = $data['tax_amount'] ?? 0.0;

            $total_amount = ($subtotal + $delivery_fee) - $discount_amount + $tax_amount;

            // Generate a unique order number (simple timestamp-based for now, can be improved)
            $orderNumber = 'ORD-' . now()->timestamp . '-' . rand(1000, 9999);

            // Create the order
            $order = Order::create([
                'customer_id' => $user->id,
                'prescription_id' => $data['prescription_id'] ?? null,
                'order_number' => $orderNumber,
                'status' => \App\Enums\OrderStatus::Pending->value,
                'payment_status' => \App\Enums\PaymentStatus::Pending->value,
                'subtotal' => $subtotal,
                'delivery_fee' => $delivery_fee,
                'total_amount' => $total_amount,
                'tax_amount' => $tax_amount,
                'discount_amount' => $discount_amount,
                'insurance_coverage' => $data['insurance_coverage'] ?? null,
                'customer_notes' => $data['customer_notes'] ?? null,
                // Snapshotting the address
                'address_label' => $address->label,
                'address_governorate' => $address->governorate,
                'address_district' => $address->district,
                'address_description' => $address->description,
                'address_landmark' => $address->landmark,
                'address_notes' => $address->notes,
                'address_latitude' => $address->latitude,
                'address_longitude' => $address->longitude,
                'address_is_default' => $address->is_default,
            ]);

            // Create order items
            foreach ($data['items'] as $itemData) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'prescription_id' => $itemData['prescription_id'] ?? null,
                    'medicine_name' => $itemData['medicine_name'],
                    'concentration' => $itemData['concentration'] ?? null,
                    'pharmaceutical_form' => $itemData['pharmaceutical_form'] ?? null,
                    'quantity' => (int) $itemData['quantity'],
                    'unit_price' => (float) $itemData['unit_price'],
                    'total_price' => (float) $itemData['quantity'] * (float) $itemData['unit_price'],
                    'source' => $itemData['source'],
                    'metadata' => null, // We can store additional metadata if needed
                ]);
            }

            // Update prescription status if provided
            if (! empty($data['prescription_id'])) {
                $prescription = Prescription::find($data['prescription_id']);
                if ($prescription && $prescription->user_id === $user->id) {
                    $prescription->update([
                        'status' => \App\Enums\PrescriptionStatus::Confirmed->value,
                        'confirmed_at' => now(),
                    ]);
                }
            }

            // Also update prescription status for any prescription_id in order items
            $prescriptionIds = array_column($data['items'], 'prescription_id');
            $prescriptionIds = array_filter(array_unique($prescriptionIds)); // Remove nulls and duplicates
            foreach ($prescriptionIds as $prescriptionId) {
                $prescription = Prescription::find($prescriptionId);
                if ($prescription && $prescription->user_id === $user->id) {
                    $prescription->update([
                        'status' => \App\Enums\PrescriptionStatus::Confirmed->value,
                        'confirmed_at' => now(),
                    ]);
                }
            }

            // Log the action
            OrderAudit::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'action' => 'order_created',
                'description' => "تم إنشاء طلب جديد رقم {$order->order_number}",
                'changes' => [
                    'before' => null,
                    'after' => $order->toArray(),
                ],
            ]);

            return $order;
        });
    }
}
