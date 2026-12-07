<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\PharmacyController;
use App\Http\Controllers\Api\V1\Customer\CustomerAddressController;
use App\Http\Controllers\Api\V1\Customer\CustomerComplaintController;
use App\Http\Controllers\Api\V1\Customer\CustomerInsuranceController;
use App\Http\Controllers\Api\V1\Customer\CustomerNotificationPreferenceController;
use App\Http\Controllers\Api\V1\Customer\CustomerOrderController;
use App\Http\Controllers\Api\V1\Customer\CustomerOrderOfferController;
use App\Http\Controllers\Api\V1\Customer\CustomerOrderTrackingController;
use App\Http\Controllers\Api\V1\Customer\CustomerPrescriptionController;
use App\Http\Controllers\Api\V1\Customer\CustomerProfileController;
use App\Http\Controllers\Api\V1\Customer\CustomerWalletController;
use App\Http\Controllers\Api\V1\Customer\PrescriptionReaderController;
use App\Http\Controllers\Api\V1\DeliveryTaskController;
use App\Http\Controllers\Api\V1\MedicineController;
use App\Http\Controllers\Api\V1\Pharmacy\PharmacyDashboardController;
use App\Http\Controllers\Api\V1\Pharmacy\PharmacyNetworkController;
use App\Http\Controllers\Api\V1\Pharmacy\PharmacyOfferController;
use App\Http\Controllers\Api\V1\Pharmacy\PharmacyProfileController;
use App\Http\Controllers\Api\V1\Pharmacy\PharmacyWorkingHoursController;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    /*
    |----------------------------------------------------------
    | Health Check
    |----------------------------------------------------------
    */
    Route::get('/health', function () {
        return ApiResponse::success(
            data: [
                'status' => 'ok',
                'app' => config('app.name'),
                'time' => now()->toIso8601String(),
            ],
            message: 'النظام يعمل بشكل سليم'
        );
    });

    /*
    |----------------------------------------------------------
    | Auth (لا تتطلب توكن)
    |----------------------------------------------------------
    */
    Route::prefix('auth')->group(function () {
        // Unified auth endpoints (login, verify-otp, resend-otp, logout)
        Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
        Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/logout', [AuthController::class, 'logout'])
            ->middleware('auth:sanctum');
        Route::get('/me', [AuthController::class, 'me'])
            ->middleware(['auth:sanctum', 'check.status']);

        // Password reset endpoints
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);

        // Customer registration endpoints
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/customer/register', [AuthController::class, 'register']);

        // Customer OTP verification endpoint
        Route::post('/customer/verify-otp', [AuthController::class, 'verifyOtp']);

        // Pharmacy authentication endpoints
        Route::post('/pharmacy/register', [PharmacyController::class, 'register']);
        Route::post('/pharmacy/send-otp', [PharmacyController::class, 'sendOtp']);
        Route::post('/pharmacy/verify-otp', [PharmacyController::class, 'verifyOtp']);
        Route::post('/pharmacy/login', [PharmacyController::class, 'login']);
    });

    /*
    |----------------------------------------------------------
    | Medicines & Autocomplete Suggestions
    |----------------------------------------------------------
    */
    Route::get('medicines/suggestions', [MedicineController::class, 'suggestions'])->name('medicines.suggestions');
    Route::get('catalog/drugs/search', [MedicineController::class, 'index'])->name('catalog.drugs.search');
    Route::apiResource('medicines', MedicineController::class)
        ->only(['index', 'show']);
    Route::middleware(['auth:sanctum', 'check.status', 'actor.role:admin,operations'])
        ->post('medicines', [MedicineController::class, 'store'])
        ->name('medicines.store');

    /*
    |----------------------------------------------------------
    | Customer (تتطلب توكن + فحص حالة التنشيط + دور العميل حصراً)
    |----------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'check.status', 'actor.role:customer'])->prefix('customer')->group(function () {
        // Profile
        Route::get('/profile', [CustomerProfileController::class, 'show']);
        Route::put('/profile', [CustomerProfileController::class, 'update']);

        // Addresses
        Route::apiResource('addresses', CustomerAddressController::class)
            ->except(['update', 'destroy']); // We'll implement these later if needed

        // Address default setter
        Route::put('/addresses/{address}/set-default', [CustomerAddressController::class, 'setDefault']);

        // Prescriptions
        Route::apiResource('prescriptions', CustomerPrescriptionController::class)
            ->except(['update', 'destroy']); // We'll implement these later if needed

        // Insurance
        Route::apiResource('insurances', CustomerInsuranceController::class)
            ->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::get('/insurance-policies', [CustomerInsuranceController::class, 'index']);
        Route::post('/insurance-policies', [CustomerInsuranceController::class, 'store']);
        Route::put('/insurances/{insurance}/set-active', [CustomerInsuranceController::class, 'setActive']);

        // Notification Preferences
        Route::get('/notification-preferences', [CustomerNotificationPreferenceController::class, 'index']);
        Route::put('/notification-preferences', [CustomerNotificationPreferenceController::class, 'update']);

        // Wallets
        Route::get('/wallets', [CustomerWalletController::class, 'index']);
        Route::post('/wallets', [CustomerWalletController::class, 'store']);
        Route::get('/wallets/{wallet}', [CustomerWalletController::class, 'show']);
        Route::post('/wallets/{wallet}/add-funds', [CustomerWalletController::class, 'addFunds']);
        Route::post('/wallets/{wallet}/withdraw', [CustomerWalletController::class, 'withdraw']);
        Route::get('/wallets/{wallet}/transactions', [CustomerWalletController::class, 'transactions']);

        // Orders
        Route::apiResource('orders', CustomerOrderController::class)
            ->except(['update', 'destroy']);
        Route::get('/orders/{order}/items', [CustomerOrderController::class, 'items']);
        Route::get('/orders/{order}/audit', [CustomerOrderController::class, 'audit']);
        Route::get('/orders/{order}/tracking', [CustomerOrderTrackingController::class, 'show']);
        Route::post('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel']);
        Route::post('/orders/{order}/resend-offers', [CustomerOrderController::class, 'resendOffers']);
        Route::post('/orders/{order}/refund-request', [CustomerOrderController::class, 'refundRequest']);

        // Order Bidding & Offer Selection (Spec Sections 10-12)
        Route::get('/orders/{orderId}/offers', [CustomerOrderOfferController::class, 'getOffers']);
        Route::post('/orders/{orderId}/select-offers', [CustomerOrderOfferController::class, 'selectOffers']);

        // Read My Prescription Service
        Route::post('/prescription-reader/upload', [PrescriptionReaderController::class, 'upload']);
        Route::post('/prescription-reader/analyze', [PrescriptionReaderController::class, 'analyze']);
        Route::get('/prescription-reader/{id}/results', [PrescriptionReaderController::class, 'results']);
        Route::get('/prescription-reader/results', [PrescriptionReaderController::class, 'results']);
        Route::post('/prescription-reader/{id}/convert-to-order', [PrescriptionReaderController::class, 'convertToOrder']);
        Route::post('/prescription-reader/convert-to-order', [PrescriptionReaderController::class, 'convertToOrder']);

        // Support/Complaint & Disputes (SRA Section 12)
        Route::post('/complaints', [CustomerComplaintController::class, 'store']);
        Route::post('/disputes', [CustomerComplaintController::class, 'store']);
        Route::post('/complaints/{complaint}/evidence', [CustomerComplaintController::class, 'attachEvidence']);
        Route::get('/user/complaints', [CustomerComplaintController::class, 'userComplaints']);
        Route::get('/complaints/{complaint}', [CustomerComplaintController::class, 'show']);
        Route::get('/complaints/{complaint}/timeline', [CustomerComplaintController::class, 'timeline']);
    });

    // Direct Complaints & Disputes (SRA Section 12 — User models only, isolated from Pharmacy IDs)
    Route::middleware(['auth:sanctum', 'check.status', 'actor.role:user'])->group(function () {
        Route::post('/complaints', [CustomerComplaintController::class, 'store']);
        Route::post('/disputes', [CustomerComplaintController::class, 'store']);
        Route::post('/complaints/{complaint}/evidence', [CustomerComplaintController::class, 'attachEvidence']);
        Route::get('/user/complaints', [CustomerComplaintController::class, 'userComplaints']);
        Route::get('/complaints/{complaint}', [CustomerComplaintController::class, 'show']);
        Route::get('/complaints/{complaint}/timeline', [CustomerComplaintController::class, 'timeline']);
    });

    /*
    |----------------------------------------------------------
    | Pharmacy (Require Sanctum Token, Pharmacy Model & Status Check)
    |----------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'check.status', 'actor.role:pharmacy'])->prefix('pharmacy')->group(function () {
        // Profile & Basic Info (Accessible to newly registered and under_review pharmacies)
        Route::get('/profile', [PharmacyProfileController::class, 'show']);
        Route::put('/profile', [PharmacyProfileController::class, 'update']);
        Route::get('/notifications/unread-count', [PharmacyDashboardController::class, 'unreadNotificationCount']);
        Route::get('/working-hours', [PharmacyWorkingHoursController::class, 'show']);

        // Insurance Networks
        Route::get('/insurance-networks', [PharmacyNetworkController::class, 'index']);
        Route::post('/insurance-networks', [PharmacyNetworkController::class, 'store']);
        Route::delete('/insurance-networks/{id}', [PharmacyNetworkController::class, 'destroy']);

        // Operational & Bidding Endpoints (Require Official Admin/Approver Approval)
        Route::middleware('pharmacy.approved')->group(function () {
            Route::put('/working-hours', [PharmacyWorkingHoursController::class, 'updateWorkingHours']);
            Route::put('/order-acceptance', [PharmacyWorkingHoursController::class, 'toggleOrderAcceptance']);
            Route::get('/dashboard/stats', [PharmacyDashboardController::class, 'stats']);
            Route::get('/orders/recent', [PharmacyDashboardController::class, 'recentOrders']);
            Route::get('/offers/pending', [PharmacyDashboardController::class, 'pendingOffers']);
            Route::get('/orders/incoming', [PharmacyOfferController::class, 'incomingRequests']);
            Route::get('/orders/{orderId}', [PharmacyOfferController::class, 'showOrder']);
            Route::post('/orders/{orderId}/submit-offer', [PharmacyOfferController::class, 'submitOffer']);
            Route::post('/orders/{orderId}/confirm-reservation', [PharmacyOfferController::class, 'confirmReservation']);
            Route::post('/orders/{orderId}/report-stockout', [PharmacyOfferController::class, 'reportStockout']);
            Route::get('/offers', [PharmacyOfferController::class, 'myOffers']);
        });
    });

    /*
    |----------------------------------------------------------
    | Delivery Tasks (Require Sanctum Token & Role/Actor Isolation)
    |----------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'check.status', 'actor.role:user'])->prefix('delivery-tasks')->group(function () {
        // Driver Assigned Tasks & Live Geolocation
        Route::middleware('actor.role:driver')->group(function () {
            Route::get('/assigned', [DeliveryTaskController::class, 'assigned'])->name('delivery-tasks.assigned');
            Route::post('/{delivery_task}/location', [DeliveryTaskController::class, 'updateLocation'])->name('delivery-tasks.update-location');
        });

        // Dispatcher / Operations Task Assignment
        Route::middleware('actor.role:dispatcher,operations,admin')->group(function () {
            Route::post('/', [DeliveryTaskController::class, 'store'])->name('delivery-tasks.store');
        });

        // Task Details (Assigned Driver, Order Customer, or Staff — ownership enforced in controller)
        Route::middleware('actor.role:driver,customer,dispatcher,operations,admin,support')->group(function () {
            Route::get('/{delivery_task}', [DeliveryTaskController::class, 'show'])->name('delivery-tasks.show');
        });

        // Driver Pickup Wizard, Issue Reporting & Final OTP Delivery
        Route::middleware('actor.role:driver,dispatcher,operations,admin')->group(function () {
            Route::post('/medicines/{medicineId}/verify', [DeliveryTaskController::class, 'verifyMedicineItem'])->name('delivery-tasks.verify-medicine');
            Route::post('/medicines/{medicineId}/report-issue', [DeliveryTaskController::class, 'reportPickupIssue'])->name('delivery-tasks.report-issue');
            Route::post('/pickups/{pickupId}/complete', [DeliveryTaskController::class, 'completePickupStop'])->name('delivery-tasks.complete-pickup');
            Route::post('/{delivery_task}/confirm-delivery', [DeliveryTaskController::class, 'confirmDelivery'])->name('delivery-tasks.confirm-delivery');
        });
    });

    /*
    |----------------------------------------------------------
    | Operations & Dispatch Management (Require Operations or Admin Role)
    |----------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'check.status', 'actor.role:operations,admin'])->prefix('operations')->group(function () {
        Route::post('/orders/{order}/re-fulfill', [\App\Http\Controllers\Api\V1\Operations\OperationsOrderController::class, 'reFulfill']);
    });
});
