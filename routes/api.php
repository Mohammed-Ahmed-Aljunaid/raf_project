<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\CustomerController;
use App\Http\Controllers\Api\V1\Auth\PharmacyController;

use App\Support\ApiResponse;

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
                'app'    => config('app.name'),
                'time'   => now()->toIso8601String(),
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
        // Existing auth endpoints (login, verify-otp, logout)
        Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
        Route::post('/login',      [AuthController::class, 'login']);
        Route::post('/logout', [AuthController::class, 'logout'])
            ->middleware('auth:sanctum');

        // Customer registration endpoint
        Route::post('/customer/register', [CustomerController::class, 'register']);

        // Customer OTP verification endpoint
        Route::post('/customer/verify-otp', [CustomerController::class, 'verifyOtp']);

        // Pharmacy authentication endpoints
        Route::post('/pharmacy/register', [PharmacyController::class, 'register']);
        Route::post('/pharmacy/send-otp', [PharmacyController::class, 'sendOtp']);
        Route::post('/pharmacy/verify-otp', [PharmacyController::class, 'verifyOtp']);
        Route::post('/pharmacy/login', [PharmacyController::class, 'login']);
    });

    /*
    |----------------------------------------------------------
    | Customer (تتطلب توكن)
    |----------------------------------------------------------
    */
    Route::middleware('auth:sanctum')->prefix('customer')->group(function () {
        // Profile
        Route::get('/profile', [\App\Http\Controllers\Api\V1\Customer\CustomerProfileController::class, 'show']);
        Route::put('/profile', [\App\Http\Controllers\Api\V1\Customer\CustomerProfileController::class, 'update']);

        // Addresses
        Route::apiResource('addresses', \App\Http\Controllers\Api\V1\Customer\CustomerAddressController::class)
            ->except(['update', 'destroy']); // We'll implement these later if needed

        // Address default setter
        Route::put('/addresses/{address}/set-default', [\App\Http\Controllers\Api\V1\Customer\CustomerAddressController::class, 'setDefault']);

        // Prescriptions
        Route::apiResource('prescriptions', \App\Http\Controllers\Api\V1\Customer\CustomerPrescriptionController::class)
            ->except(['update', 'destroy']); // We'll implement these later if needed

        // Insurance
        Route::apiResource('insurances', \App\Http\Controllers\Api\V1\Customer\CustomerInsuranceController::class)
            ->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::put('/insurances/{insurance}/set-active', [\App\Http\Controllers\Api\V1\Customer\CustomerInsuranceController::class, 'setActive']);

        // Notification Preferences
        Route::get('/notification-preferences', [\App\Http\Controllers\Api\V1\Customer\CustomerNotificationPreferenceController::class, 'index']);
        Route::put('/notification-preferences', [\App\Http\Controllers\Api\V1\Customer\CustomerNotificationPreferenceController::class, 'update']);

        // Orders
        Route::apiResource('orders', \App\Http\Controllers\Api\V1\Customer\CustomerOrderController::class)
            ->except(['update', 'destroy']); // We'll implement these later if needed

        // Order additions (we'll add specific endpoints for review, items, audit, cancellation, refund-request)
        // Note: We are using apiResource which already gives us index, store, show, update, destroy.
        // We are excepting update and destroy, so we have index, store, show.
        // We'll add the following:
        Route::get('/orders/{order}/items', [\App\Http\Controllers\Api\V1\Customer\CustomerOrderController::class, 'items']);
        Route::get('/orders/{order}/audit', [\App\Http\Controllers\Api\V1\Customer\CustomerOrderController::class, 'audit']);
        Route::post('/orders/{order}/cancel', [\App\Http\Controllers\Api\V1\Customer\CustomerOrderController::class, 'cancel']);
        Route::post('/orders/{order}/refund-request', [\App\Http\Controllers\Api\V1\Customer\CustomerOrderController::class, 'refundRequest']);
        // Note: We don't have a review endpoint for orders in the SRA, but we have for prescriptions. We'll leave it.

        // Read My Prescription Service
        Route::post('/prescription-reader/upload', [\App\Http\Controllers\Api\V1\Customer\PrescriptionReaderController::class, 'upload']);
        Route::post('/prescription-reader/analyze', [\App\Http\Controllers\Api\V1\Customer\PrescriptionReaderController::class, 'analyze']);
        Route::get('/prescription-reader/{id}/results', [\App\Http\Controllers\Api\V1\Customer\PrescriptionReaderController::class, 'results']);
        Route::post('/prescription-reader/{id}/convert-to-order', [\App\Http\Controllers\Api\V1\Customer\PrescriptionReaderController::class, 'convertToOrder']);

        // Support/Complaint
        Route::post('/complaints', [\App\Http\Controllers\Api\V1\Customer\CustomerComplaintController::class, 'store']);
        Route::post('/complaints/{complaint}/evidence', [\App\Http\Controllers\Api\V1\Customer\CustomerComplaintController::class, 'attachEvidence']);
        Route::get('/user/complaints', [\App\Http\Controllers\Api\V1\Customer\CustomerComplaintController::class, 'userComplaints']);
        Route::get('/complaints/{complaint}', [\App\Http\Controllers\Api\V1\Customer\CustomerComplaintController::class, 'show']);
        Route::get('/complaints/{complaint}/timeline', [\App\Http\Controllers\Api\V1\Customer\CustomerComplaintController::class, 'timeline']);
    });

    /*
    |----------------------------------------------------------
    | Pharmacy (Require Sanctum Token)
    |----------------------------------------------------------
    */
    Route::middleware('auth:sanctum')->prefix('pharmacy')->group(function () {
        // Profile
        Route::get('/profile', [\App\Http\Controllers\Api\V1\Pharmacy\PharmacyProfileController::class, 'show']);
        Route::put('/profile', [\App\Http\Controllers\Api\V1\Pharmacy\PharmacyProfileController::class, 'update']);

        // Insurance Coverages
        Route::post('/insurance-coverages', [\App\Http\Controllers\Api\V1\Pharmacy\PharmacyInsuranceCoverageController::class, 'store']);
        Route::get('/insurances/{insurance}/coverages', [\App\Http\Controllers\Api\V1\Pharmacy\PharmacyInsuranceCoverageController::class, 'index']);
    });
});
    Route::prefix('v1/auth/pharmacy')->group(function () {
        Route::post('/register', [PharmacyController::class, 'register']);
        Route::post('/send-otp', [PharmacyController::class, 'sendOtp']);
        Route::post('/verify-otp', [PharmacyController::class, 'verifyOtp']);
        Route::post('/login', [PharmacyController::class, 'login']);
    });
