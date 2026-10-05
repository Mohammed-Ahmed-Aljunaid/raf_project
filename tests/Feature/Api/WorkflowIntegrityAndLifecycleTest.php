<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Enums\DeliveryTaskStatus;
use App\Enums\DosageForm;
use App\Enums\OrderSourceType;
use App\Enums\OrderStatus;
use App\Enums\PharmacyStatus;
use App\Models\DeliveryEmployee;
use App\Models\DeliveryTask;
use App\Models\DeliveryTaskMedicine;
use App\Models\Medicine;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pharmacy;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkflowIntegrityAndLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Pharmacy $pharmacy;

    protected User $driverUser;

    protected DeliveryEmployee $deliveryEmployee;

    protected Medicine $medicine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        // 1. Customer
        $this->customer = User::create([
            'name' => 'عميل تجريبي',
            'phone' => '+967771234567',
            'governorate' => 'صنعاء',
            'district' => 'السبعين',
            'password' => 'Password123!',
            'phone_verified_at' => now(),
        ]);
        $this->customer->assignRole('customer');

        // 2. Pharmacy
        $this->pharmacy = Pharmacy::create([
            'name' => 'صيدلية النور النموذجية',
            'phone' => '+967772222222',
            'governorate' => 'صنعاء',
            'district' => 'السبعين',
            'address' => 'شارع حدة',
            'latitude' => 15.3300000,
            'longitude' => 44.2000000,
            'password' => 'Password123!',
            'license_number' => 'LIC-TEST-2026',
            'license_issued_at' => now()->subYear(),
            'license_expires_at' => now()->addYear(),
            'status' => PharmacyStatus::Approved,
            'phone_verified_at' => now(),
        ]);
        $this->pharmacy->assignRole('pharmacy');

        // 3. Driver
        $this->driverUser = User::create([
            'name' => 'سائق التوصيل',
            'phone' => '+967773333333',
            'governorate' => 'صنعاء',
            'district' => 'السبعين',
            'password' => 'Password123!',
            'phone_verified_at' => now(),
        ]);
        $this->driverUser->assignRole('driver');

        $this->deliveryEmployee = DeliveryEmployee::create([
            'user_id' => $this->driverUser->id,
            'employee_number' => 'DRV-101',
            'name' => 'سائق التوصيل',
            'phone' => '+967773333333',
            'vehicle_type' => 'دراجة نارية',
            'vehicle_plate' => '1234-صنعاء',
            'is_available' => true,
            'is_active' => true,
        ]);

        // 4. Medicine
        $this->medicine = Medicine::create([
            'name' => 'Panadol Extra',
            'active_ingredient' => 'Paracetamol 500mg, Caffeine 65mg',
            'concentration' => '500mg / 65mg',
            'dosage_form' => DosageForm::TABLET,
            'package_size' => '24 Tablets',
            'manufacturer' => 'GSK',
            'requires_prescription' => false,
            'is_active' => true,
        ]);
    }

    public function test_pharmacy_insurance_networks_management(): void
    {
        Sanctum::actingAs($this->pharmacy);

        // 1. Add network
        $response = $this->postJson('/api/v1/pharmacy/insurance-networks', [
            'insurance_company_name' => 'شركة التضامن للتأمين',
            'network_name' => 'الشبكة الذهبية Gold',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('pharmacy_insurance_networks', [
            'pharmacy_id' => $this->pharmacy->id,
            'insurance_company_name' => 'شركة التضامن للتأمين',
            'network_name' => 'الشبكة الذهبية Gold',
        ]);

        // Verify sync on pharmacy model
        $this->pharmacy->refresh();
        $this->assertStringContainsString('الشبكة الذهبية Gold', (string) $this->pharmacy->insurance_networks);

        // 2. List networks
        $listResponse = $this->getJson('/api/v1/pharmacy/insurance-networks');
        $listResponse->assertOk()
            ->assertJsonCount(1, 'data');

        // 3. Delete network
        $networkId = $listResponse->json('data.0.id');
        $deleteResponse = $this->deleteJson("/api/v1/pharmacy/insurance-networks/{$networkId}");
        $deleteResponse->assertOk();

        $this->assertDatabaseMissing('pharmacy_insurance_networks', ['id' => $networkId]);
    }

    public function test_pharmacy_confirm_reservation_and_report_stockout(): void
    {
        // Setup confirmed order with item belonging to pharmacy
        $order = Order::create([
            'order_number' => 'ORD-TEST-001',
            'customer_id' => $this->customer->id,
            'status' => OrderStatus::Confirmed,
            'delivery_fee' => 1200.00,
            'total_amount' => 5200.00,
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'pharmacy_id' => $this->pharmacy->id,
            'medicine_id' => $this->medicine->id,
            'medicine_name' => $this->medicine->name,
            'concentration' => $this->medicine->concentration,
            'pharmaceutical_form' => 'tablet',
            'quantity' => 2,
            'unit_price' => 2000.00,
            'total_price' => 4000.00,
            'unit_price_before_insurance' => 2000.00,
            'item_status' => 'pending',
            'source' => OrderSourceType::Manual,
        ]);

        Sanctum::actingAs($this->pharmacy);

        // 1. Confirm reservation
        $resResponse = $this->postJson("/api/v1/pharmacy/orders/{$order->id}/confirm-reservation", [
            'notes' => 'تم تجهيز الدواء وتغليفه برقم الطلب.',
        ]);

        $resResponse->assertOk();
        $this->assertDatabaseHas('order_items', [
            'id' => $orderItem->id,
            'item_status' => 'reserved',
        ]);

        // 2. Report sudden stockout (needs restocking - Spec Point 45)
        $stockoutResponse = $this->postJson("/api/v1/pharmacy/orders/{$order->id}/report-stockout", [
            'order_item_id' => $orderItem->id,
            'reason' => 'نفدت الكمية من المخزن ولم نتمكن من تجهيز هذا الصنف.',
        ]);

        $stockoutResponse->assertOk();
        $this->assertDatabaseHas('order_items', [
            'id' => $orderItem->id,
            'item_status' => 'needs_restocking',
        ]);

        $order->refresh();
        $this->assertEquals(OrderStatus::NeedsRestocking, $order->status);
    }

    public function test_driver_reports_pickup_issue_at_pharmacy(): void
    {
        $order = Order::create([
            'order_number' => 'ORD-TEST-002',
            'customer_id' => $this->customer->id,
            'status' => OrderStatus::Processing,
            'delivery_fee' => 1200.00,
            'total_amount' => 5200.00,
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'pharmacy_id' => $this->pharmacy->id,
            'medicine_id' => $this->medicine->id,
            'medicine_name' => $this->medicine->name,
            'concentration' => $this->medicine->concentration,
            'pharmaceutical_form' => 'tablet',
            'quantity' => 1,
            'unit_price' => 1500.00,
            'total_price' => 1500.00,
            'unit_price_before_insurance' => 1500.00,
            'item_status' => 'reserved',
            'source' => OrderSourceType::Manual,
        ]);

        $deliveryTask = DeliveryTask::create([
            'order_id' => $order->id,
            'delivery_employee_id' => $this->deliveryEmployee->id,
            'status' => DeliveryTaskStatus::Assigned,
        ]);

        $taskMedicine = DeliveryTaskMedicine::create([
            'delivery_task_id' => $deliveryTask->id,
            'order_item_id' => $orderItem->id,
            'quantity_expected' => 1,
        ]);

        Sanctum::actingAs($this->driverUser);

        // Driver reports issue during pickup
        $response = $this->postJson("/api/v1/delivery-tasks/medicines/{$taskMedicine->id}/report-issue", [
            'reason' => 'expired',
            'notes' => 'تاريخ الصلاحية منتهي منذ أسبوعين.',
        ]);

        $response->assertOk();
        $this->assertDatabaseHas('delivery_tasks', [
            'id' => $deliveryTask->id,
            'status' => DeliveryTaskStatus::ProblemReported->value,
        ]);

        $this->assertDatabaseHas('delivery_task_medicines', [
            'id' => $taskMedicine->id,
            'is_verified' => false,
        ]);
    }

    public function test_customer_live_order_tracking(): void
    {
        $order = Order::create([
            'order_number' => 'ORD-TRACK-003',
            'customer_id' => $this->customer->id,
            'status' => OrderStatus::OutForDelivery,
            'delivery_fee' => 800.00,
            'total_amount' => 4500.00,
            'delivery_otp' => '654321',
            'delivery_address_snapshot' => [
                'governorate' => 'صنعاء',
                'district' => 'السبعين',
                'description' => 'بجوار الحديقة',
            ],
        ]);

        $deliveryTask = DeliveryTask::create([
            'order_id' => $order->id,
            'delivery_employee_id' => $this->deliveryEmployee->id,
            'status' => DeliveryTaskStatus::OutForDelivery,
        ]);

        Sanctum::actingAs($this->customer);

        $response = $this->getJson("/api/v1/customer/orders/{$order->id}/tracking");

        $response->assertOk()
            ->assertJsonPath('data.order_number', 'ORD-TRACK-003')
            ->assertJsonPath('data.delivery_otp', '654321')
            ->assertJsonPath('data.driver.name', 'سائق التوصيل')
            ->assertJsonPath('data.driver.vehicle_type', 'دراجة نارية');
    }
}
