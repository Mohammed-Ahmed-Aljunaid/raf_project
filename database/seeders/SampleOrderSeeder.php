<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DosageForm;
use App\Enums\OrderSourceType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Medicine;
use App\Models\Order;
use App\Models\OrderAudit;
use App\Models\OrderItem;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SampleOrderSeeder extends Seeder
{
    public function run(): void
    {
        // 1. إنشاء عميل تجريبي
        $customer = User::query()->updateOrCreate(
            ['phone' => '+967770001122'],
            [
                'name' => 'طارق الحميري',
                'email' => 'customer.tariq@raf.local',
                'governorate' => 'صنعاء',
                'district' => 'السبعين',
                'password' => Hash::make('Secret123!'),
                'phone_verified_at' => now(),
                'status' => UserStatus::Active,
            ]
        );
        $customer->syncRoles([UserRole::Customer->value]);

        // جلب صيدليات معتمدة أو متوفرة
        $pharmacy1 = Pharmacy::query()->first();
        $pharmacy2 = Pharmacy::query()->skip(1)->first() ?? $pharmacy1;

        // جلب أو إنشاء دواءين تجريبيين
        $med1 = Medicine::query()->firstOrCreate(
            ['name' => 'Augmentin 1g'],
            [
                'active_ingredient' => 'Amoxicillin / Clavulanic acid',
                'concentration' => '1000mg',
                'dosage_form' => DosageForm::TABLET,
                'is_active' => true,
            ]
        );

        $med2 = Medicine::query()->firstOrCreate(
            ['name' => 'Panadol Extra'],
            [
                'active_ingredient' => 'Paracetamol / Caffeine',
                'concentration' => '500mg',
                'dosage_form' => DosageForm::TABLET,
                'is_active' => true,
            ]
        );

        // 2. طلب بحالة NeedsRestocking (يحتاج إعادة توفير فوري - البند 45)
        $orderRestock = Order::query()->updateOrCreate(
            ['order_number' => 'ORD-2026-RESTOCK-01'],
            [
                'customer_id' => $customer->id,
                'status' => OrderStatus::NeedsRestocking,
                'payment_status' => PaymentStatus::Pending,
                'subtotal' => 4500.00,
                'delivery_fee' => 1200.00,
                'total_amount' => 5700.00,
                'total_pickup_points' => 1,
                'delivery_otp' => '482910',
                'delivery_address_snapshot' => [
                    'label' => 'المنزل',
                    'governorate' => 'صنعاء',
                    'district' => 'السبعين',
                    'description' => 'شارع حدة - خلف مركز سيتي ماكس',
                    'latitude' => 15.3211,
                    'longitude' => 44.1950,
                ],
                'customer_notes' => 'يرجى التوصيل على وجه السرعة لحالة طارئة',
                'internal_notes' => 'أبلغت الصيدلية بنفاد صنف Augmentin فجأة بعد التأكيد، يتطلب تدخلاً سريعاً من العمليات لإعادة توفيره.',
            ]
        );

        OrderItem::query()->firstOrCreate(
            [
                'order_id' => $orderRestock->id,
                'medicine_name' => 'Augmentin 1g',
            ],
            [
                'pharmacy_id' => $pharmacy1?->id,
                'medicine_id' => $med1->id,
                'concentration' => '1000mg',
                'pharmaceutical_form' => 'أقراص',
                'quantity' => 2,
                'unit_price' => 2250.00,
                'total_price' => 4500.00,
                'source' => OrderSourceType::Manual,
            ]
        );

        OrderAudit::query()->firstOrCreate(
            [
                'order_id' => $orderRestock->id,
                'action' => 'pharmacy_reported_stockout',
            ],
            [
                'user_id' => null,
                'description' => 'أبلغت الصيدلية عن نفاد الصنف - تحولت حالة الطلب آلياً إلى يحتاج إعادة توفير (needs_restocking)',
                'changes' => [
                    'old_status' => OrderStatus::Confirmed->value,
                    'new_status' => OrderStatus::NeedsRestocking->value,
                ],
                'ip_address' => '127.0.0.1',
            ]
        );

        // 3. طلب متعدد الصيدليات جاري التجهيز (Order Splitting - محطتي استلام)
        $orderSplit = Order::query()->updateOrCreate(
            ['order_number' => 'ORD-2026-SPLIT-02'],
            [
                'customer_id' => $customer->id,
                'status' => OrderStatus::Processing,
                'payment_status' => PaymentStatus::Paid,
                'subtotal' => 6200.00,
                'delivery_fee' => 1800.00,
                'base_delivery_fee' => 1200.00,
                'extra_pickup_fees' => 600.00,
                'total_pickup_points' => 2,
                'total_amount' => 8000.00,
                'delivery_otp' => '918234',
                'confirmed_at' => now()->subMinutes(25),
                'delivery_address_snapshot' => [
                    'label' => 'العمل',
                    'governorate' => 'صنعاء',
                    'district' => 'التحرير',
                    'description' => 'عمارة برج الأوقاف - الدور الرابع',
                    'latitude' => 15.3560,
                    'longitude' => 44.2050,
                ],
                'internal_notes' => 'تم تقسيم الطلب على صيدليتين لعدم توفر الصنف الثاني لدى الصيدلية الأولى.',
            ]
        );

        OrderItem::query()->firstOrCreate(
            [
                'order_id' => $orderSplit->id,
                'medicine_name' => 'Augmentin 1g',
            ],
            [
                'pharmacy_id' => $pharmacy1?->id,
                'medicine_id' => $med1->id,
                'concentration' => '1000mg',
                'pharmaceutical_form' => 'أقراص',
                'quantity' => 1,
                'unit_price' => 2250.00,
                'total_price' => 2250.00,
                'source' => OrderSourceType::Prescription,
            ]
        );

        OrderItem::query()->firstOrCreate(
            [
                'order_id' => $orderSplit->id,
                'medicine_name' => 'Panadol Extra',
            ],
            [
                'pharmacy_id' => $pharmacy2?->id,
                'medicine_id' => $med2->id,
                'concentration' => '500mg',
                'pharmaceutical_form' => 'أقراص',
                'quantity' => 3,
                'unit_price' => 1300.00,
                'total_price' => 3950.00,
                'source' => OrderSourceType::Prescription,
            ]
        );

        // 4. طلب مكتمل ومُسلّم
        $orderDelivered = Order::query()->updateOrCreate(
            ['order_number' => 'ORD-2026-DELIVERED-03'],
            [
                'customer_id' => $customer->id,
                'status' => OrderStatus::Delivered,
                'payment_status' => PaymentStatus::Paid,
                'subtotal' => 2600.00,
                'delivery_fee' => 1200.00,
                'total_amount' => 3800.00,
                'total_pickup_points' => 1,
                'delivery_otp' => '551290',
                'confirmed_at' => now()->subHours(3),
                'picked_up_at' => now()->subHours(2),
                'delivered_at' => now()->subHours(1),
                'delivery_address_snapshot' => [
                    'label' => 'المنزل',
                    'governorate' => 'صنعاء',
                    'district' => 'السبعين',
                    'description' => 'الحي السياسي - شارع 14 أكتوبر',
                    'latitude' => 15.3400,
                    'longitude' => 44.2000,
                ],
            ]
        );
    }
}
