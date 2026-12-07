<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PrescriptionStatus;
use App\Models\CustomerAddress;
use App\Models\Medicine;
use App\Models\Order;
use App\Models\OrderAudit;
use App\Models\OrderItem;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
     */
    public function execute(array $data, ?User $user = null): Order
    {
        $user = $user ?? Auth::user();
        if (! $user || ! $user->hasRole('customer')) {
            throw ValidationException::withMessages([
                'user' => ['المستخدم غير مصرح به أو ليس عميلاً مسجلاً.'],
            ]);
        }

        return DB::transaction(function () use ($user, $data) {
            // 1. استخراج وفحص العنوان الخاص بالعميل عبر العلاقة المباشرة
            $address = $user->customerAddresses()->find($data['address_id']);
            if (! $address) {
                throw ValidationException::withMessages([
                    'address_id' => ['العنوان المحدد غير موجود أو لا ينتمي لحسابك.'],
                ]);
            }

            // 2. معالجة وتوحيد معرفات الروشتات المرفقة
            $prescriptionIds = [];
            if (! empty($data['prescription_ids']) && is_array($data['prescription_ids'])) {
                $prescriptionIds = array_map('intval', $data['prescription_ids']);
            } elseif (! empty($data['prescription_id'])) {
                $prescriptionIds = [(int) $data['prescription_id']];
            }

            // 3. التحقق من ملكية الروشتات عبر علاقة العميل المباشرة
            if (! empty($prescriptionIds)) {
                $ownedCount = $user->prescriptions()
                    ->whereIn('id', $prescriptionIds)
                    ->count();

                if ($ownedCount !== count($prescriptionIds)) {
                    throw ValidationException::withMessages([
                        'prescription_ids' => ['إحدى الوصفات الطبية المحددة غير صالحة أو لا تنتمي لحسابك.'],
                    ]);
                }
            }

            // Ensure order has either items or prescriptions (Spec Section 5-6)
            $hasItems = ! empty($data['items']) && is_array($data['items']) && count($data['items']) > 0;
            $hasPrescriptions = ! empty($prescriptionIds);

            if (! $hasItems && ! $hasPrescriptions) {
                throw ValidationException::withMessages([
                    'items' => ['يجب إضافة أدوية أو إرفاق روشتة طبية واحدة على الأقل لإنشاء الطلب.'],
                ]);
            }

            // 4. إنشاء سجل الطلب عبر علاقة العميل مباشرة برقم تسلسلي موحد
            $orderNumber = Order::generateNextOrderNumber();

            $order = $user->orders()->create([
                'prescription_id' => $prescriptionIds[0] ?? null,
                'order_number' => $orderNumber,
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
                'insurance_coverage' => ! empty($data['insurance_id']) ? ['insurance_id' => $data['insurance_id']] : null,
                'customer_notes' => $data['customer_notes'] ?? null,
                // Address snapshot
                'delivery_address_snapshot' => [
                    'label' => $address->label,
                    'governorate' => $address->governorate,
                    'district' => $address->district,
                    'description' => $address->description,
                    'landmark' => $address->landmark,
                    'notes' => $address->notes,
                    'latitude' => $address->latitude,
                    'longitude' => $address->longitude,
                    'is_default' => $address->is_default,
                ],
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

            // Attach prescriptions to pivot
            if (! empty($prescriptionIds)) {
                $order->prescriptions()->sync($prescriptionIds);

                // Transition only reviewed/ready prescriptions to Confirmed; keep freshly uploaded prescriptions as Uploaded
                Prescription::whereIn('id', $prescriptionIds)
                    ->whereIn('status', [PrescriptionStatus::Ready->value, PrescriptionStatus::NeedsReview->value])
                    ->update([
                        'status' => PrescriptionStatus::Confirmed->value,
                        'confirmed_at' => now(),
                    ]);
            }

            // Create Order Items if provided
            if ($hasItems) {
                foreach ($data['items'] as $itemData) {
                    $medId = $itemData['medicine_id'] ?? null;
                    $medicine = $medId ? Medicine::find($medId) : null;

                    OrderItem::create([
                        'order_id' => $order->id,
                        'medicine_id' => $medId,
                        'prescription_id' => $itemData['prescription_id'] ?? ($prescriptionIds[0] ?? null),
                        'medicine_name' => $itemData['medicine_name'] ?? ($medicine?->name ?? 'دواء'),
                        'concentration' => $itemData['concentration'] ?? ($medicine?->concentration ?? null),
                        'pharmaceutical_form' => $itemData['pharmaceutical_form'] ?? ($medicine?->dosage_form?->value ?? null),
                        'quantity' => (int) $itemData['quantity'],
                        'unit_price' => 0.00,
                        'total_price' => 0.00,
                        'source' => $itemData['source'] ?? 'manual',
                        'item_status' => 'pending',
                    ]);
                }
            }

            // Audit log
            OrderAudit::create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'action' => 'order_created',
                'description' => "تم إنشاء طلب جديد برقم {$order->order_number}",
                'changes' => [
                    'before' => null,
                    'after' => $order->toArray(),
                ],
            ]);

            return $order->fresh(['orderItems', 'prescriptions']);
        });
    }
}
