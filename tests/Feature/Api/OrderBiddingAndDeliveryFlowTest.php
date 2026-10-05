<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Enums\OrderStatus;
use App\Enums\PharmacyStatus;
use App\Enums\PrescriptionStatus;
use App\Enums\UserRole;
use App\Models\CustomerAddress;
use App\Models\DeliveryEmployee;
use App\Models\Medicine;
use App\Models\Order;
use App\Models\Pharmacy;
use App\Models\Prescription;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderBiddingAndDeliveryFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Pharmacy $pharmacy;

    protected User $driver;

    protected User $dispatcher;

    protected DeliveryEmployee $deliveryEmployee;

    protected CustomerAddress $address;

    protected Medicine $medicine;

    protected Prescription $prescription;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        // 1. Create Customer
        $this->customer = User::create([
            'name' => 'عميل تجريبي',
            'phone' => '+967771111111',
            'governorate' => 'صنعاء',
            'district' => 'السبعين',
            'password' => 'Password123!',
            'phone_verified_at' => now(),
        ]);
        $this->customer->assignRole('customer');

        $this->address = CustomerAddress::create([
            'user_id' => $this->customer->id,
            'label' => 'المنزل',
            'governorate' => 'صنعاء',
            'district' => 'السبعين',
            'description' => 'بجوار حديقة السبعين',
            'latitude' => 15.3200000,
            'longitude' => 44.2100000,
            'is_default' => true,
        ]);

        $this->prescription = Prescription::create([
            'user_id' => $this->customer->id,
            'image_path' => 'prescriptions/rx1.jpg',
            'image_url' => 'http://localhost/storage/prescriptions/rx1.jpg',
            'is_readable' => true,
            'status' => PrescriptionStatus::Ready->value,
        ]);

        // 2. Create Medicine
        $this->medicine = Medicine::create([
            'name' => 'Panadol Extra',
            'active_ingredient' => 'Paracetamol',
            'concentration' => '500mg',
            'dosage_form' => 'tablet',
            'manufacturer' => 'GSK',
            'is_active' => true,
        ]);

        // 3. Create Pharmacy
        $this->pharmacy = Pharmacy::create([
            'name' => 'صيدلية النور',
            'phone' => '+967772222222',
            'governorate' => 'صنعاء',
            'district' => 'السبعين',
            'address' => 'شارع حدة',
            'latitude' => 15.3250000,
            'longitude' => 44.2150000,
            'license_number' => 'LIC-12345',
            'license_issued_at' => now()->subYear(),
            'license_expires_at' => now()->addYear(),
            'status' => PharmacyStatus::Approved->value,
            'order_acceptance' => true,
            'password' => 'Password123!',
            'phone_verified_at' => now(),
        ]);
        $this->pharmacy->assignRole('pharmacy');

        // 4. Create Driver & Employee
        $this->driver = User::create([
            'name' => 'كابتن محمد',
            'phone' => '+967773333333',
            'governorate' => 'صنعاء',
            'district' => 'السبعين',
            'password' => 'Password123!',
            'phone_verified_at' => now(),
        ]);
        $this->driver->assignRole(UserRole::Driver->value);

        $this->deliveryEmployee = DeliveryEmployee::create([
            'user_id' => $this->driver->id,
            'employee_number' => 'EMP-001',
            'name' => 'كابتن محمد',
            'phone' => $this->driver->phone,
            'license_number' => 'DRV-12345',
            'vehicle_type' => 'motorcycle',
            'vehicle_plate' => '12345-صنعاء',
            'is_available' => true,
            'is_active' => true,
        ]);
        // 5. Create Dispatcher
        $this->dispatcher = User::create([
            'name' => 'مسؤول التوزيع',
            'phone' => '+967774444444',
            'governorate' => 'صنعاء',
            'district' => 'السبعين',
            'password' => 'Password123!',
            'phone_verified_at' => now(),
        ]);
        $this->dispatcher->assignRole(UserRole::Dispatcher->value);
    }

    /**
     * Test full lifecycle: Order creation -> Pharmacy offer -> Customer selection -> Driver inspection & OTP delivery.
     */
    public function test_full_bidding_and_delivery_lifecycle(): void
    {
        // Step 1: Customer creates order with items and prescription
        Sanctum::actingAs($this->customer);

        $orderPayload = [
            'address_id' => $this->address->id,
            'prescription_ids' => [$this->prescription->id],
            'delivery_time_preference' => 'asap',
            'customer_notes' => 'يرجى التوصيل بأسرع وقت',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'medicine_name' => $this->medicine->name,
                    'concentration' => '500mg',
                    'pharmaceutical_form' => 'tablet',
                    'quantity' => 2,
                    'source' => 'manual',
                ],
            ],
        ];

        $createResponse = $this->postJson('/api/v1/customer/orders', $orderPayload);
        $createResponse->assertStatus(201)
            ->assertJsonPath('success', true);

        $orderId = (int) $createResponse->json('data.id');
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'customer_id' => $this->customer->id,
            'status' => 'pending',
        ]);

        // Step 2: Pharmacy discovers incoming orders
        Sanctum::actingAs($this->pharmacy);

        $incomingResponse = $this->getJson('/api/v1/pharmacy/orders/incoming');
        $incomingResponse->assertOk()
            ->assertJsonPath('success', true);

        // Step 3: Pharmacy submits itemized offer with pricing in YR
        $offerPayload = [
            'delivery_distance_km' => 1.2,
            'notes' => 'متوفر بالكامل من الوكيل الرسمي',
            'items' => [
                [
                    'medicine_id' => $this->medicine->id,
                    'availability_status' => 'available',
                    'available_quantity' => 2,
                    'unit_price' => 1500.00,
                    'batch_number' => 'BATCH-2026-A',
                    'expiry_date' => now()->addMonths(18)->format('Y-m-d'),
                ],
            ],
        ];

        $submitOfferResponse = $this->postJson("/api/v1/pharmacy/orders/{$orderId}/submit-offer", $offerPayload);
        $submitOfferResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_medicines_price', '3000.00');

        $offerId = (int) $submitOfferResponse->json('data.id');
        $offerItemId = (int) $submitOfferResponse->json('data.items.0.id');

        // Step 4: Customer views offer comparison
        Sanctum::actingAs($this->customer);

        $offersResponse = $this->getJson("/api/v1/customer/orders/{$orderId}/offers");
        $offersResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.active_offers_count', 1);

        // Step 5: Customer selects offer (Accept & confirm order)
        $selectPayload = [
            'selections' => [
                [
                    'pharmacy_offer_id' => $offerId,
                    'pharmacy_offer_item_id' => $offerItemId,
                ],
            ],
        ];

        $confirmResponse = $this->postJson("/api/v1/customer/orders/{$orderId}/select-offers", $selectPayload);
        $confirmResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'confirmed');

        $order = Order::find($orderId);
        $this->assertEquals(OrderStatus::Confirmed, $order->status);
        $this->assertNotNull($order->delivery_otp);
        $deliveryOtp = $order->delivery_otp;

        // Step 6: Dispatcher assigns delivery task
        Sanctum::actingAs($this->dispatcher);
        $assignResponse = $this->postJson('/api/v1/delivery-tasks', [
            'order_id' => $orderId,
            'delivery_employee_id' => $this->deliveryEmployee->id,
        ]);
        $assignResponse->assertStatus(201)
            ->assertJsonPath('success', true);

        $taskId = (int) $assignResponse->json('data.id');

        // Step 7: Driver views assigned task and runs inspection wizard
        Sanctum::actingAs($this->driver);

        $assignedTasksResponse = $this->getJson('/api/v1/delivery-tasks/assigned');
        $assignedTasksResponse->assertOk()
            ->assertJsonPath('success', true);

        $taskDetailsResponse = $this->getJson("/api/v1/delivery-tasks/{$taskId}");
        $taskDetailsResponse->assertOk();

        $taskMedicineId = (int) $taskDetailsResponse->json('data.medicines.0.id');
        $pickupStopId = (int) $taskDetailsResponse->json('data.pickup_stops.0.id');

        // 7a. Driver verifies medicine packaging and validity (<6 months rule)
        $verifyMedResponse = $this->postJson("/api/v1/delivery-tasks/medicines/{$taskMedicineId}/verify", [
            'quantity_actual' => 2,
            'expiration_date' => now()->addMonths(18)->format('Y-m-d'),
            'barcode_scanned' => 'BARCODE-998811',
            'driver_notes' => 'سليم تماماً وتاريخ صلاحية أكثر من سنة ونصف',
        ]);
        $verifyMedResponse->assertOk()
            ->assertJsonPath('success', true);

        // 7b. Driver completes pickup at pharmacy stop
        $completePickupResponse = $this->postJson("/api/v1/delivery-tasks/pickups/{$pickupStopId}/complete");
        $completePickupResponse->assertOk()
            ->assertJsonPath('success', true);

        // Step 8: Driver confirms delivery to customer using OTP
        $confirmDeliveryResponse = $this->postJson("/api/v1/delivery-tasks/{$taskId}/confirm-delivery", [
            'otp' => $order->fresh()->delivery_otp,
        ]);
        $confirmDeliveryResponse->assertOk()
            ->assertJsonPath('success', true);

        $this->assertEquals(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->delivered_at);
    }

    /**
     * Test order cancellation rules and fee deductions (Spec Section 14).
     */
    public function test_order_cancellation_rules(): void
    {
        Sanctum::actingAs($this->customer);

        // Create order
        $createResponse = $this->postJson('/api/v1/customer/orders', [
            'address_id' => $this->address->id,
            'items' => [
                [
                    'medicine_name' => 'Aspirin',
                    'quantity' => 1,
                ],
            ],
        ]);
        $orderId = (int) $createResponse->json('data.id');

        // Cancel while Pending: 100% free cancellation
        $cancelResponse = $this->postJson("/api/v1/customer/orders/{$orderId}/cancel", [
            'reason' => 'طلبت بالخطأ وأريد إلغاء الطلب فوراً',
        ]);

        $cancelResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.operational_fee_deducted', 0)
            ->assertJsonPath('data.order.status', 'cancelled');
    }
}
