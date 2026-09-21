<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\PharmacyStatus;
use App\Enums\UserRole;
use App\Models\Pharmacy;
use App\Services\OtpService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * RegisterPharmacyAction handles the business logic for registering a new pharmacy.
 * It manages file storage, generates an OTP, persists the pharmacy, and assigns its role.
 */
final class RegisterPharmacyAction
{
    /**
     * Constructor injection: all dependencies are explicit and immutable.
     */
    public function __construct(
        private readonly OtpService $otpService
    ) {}

    /**
     * Execute the pharmacy registration use case.
     *
     * @param array<string, mixed> $data Validated input from RegisterPharmacyRequest.
     * @return array{pharmacy: Pharmacy, otp: string}
     */
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            // 1. Handle license file upload if present
            $licenseFilePath = null;
            if (isset($data['license_file']) && $data['license_file'] instanceof UploadedFile) {
                $licenseFilePath = $data['license_file']->store('pharmacies/licenses', 'public');
            }

            // 2. Generate OTP via domain service
            $otp = $this->otpService->generate();

            // 3. Create pharmacy entity
            $pharmacy = Pharmacy::query()->create([
                // Contact & Account
                'name'               => $data['name'],
                'phone'              => $data['phone'],
                'password'           => $data['password'], // Automatically hashed via model cast

                // Geolocation & Address
                'governorate'        => $data['governorate'],
                'district'           => $data['district'],
                'address'            => $data['address'],
                'latitude'           => $data['latitude'],
                'longitude'          => $data['longitude'],

                // License Data
                'license_number'     => $data['license_number'],
                'license_issued_at'  => $data['license_issued_at'],
                'license_expires_at' => $data['license_expires_at'],
                'license_file'       => $licenseFilePath,

                // Insurance Networks & Initial Status
                'insurance_networks' => $data['insurance_networks'] ?? null,
                'status'             => PharmacyStatus::UnderReview,

                // OTP Fields
                'otp_code_hash'      => $otp['hash'],
                'otp_expires_at'     => $otp['expiresAt'],
                'phone_verified_at'  => null,
            ]);

            // 4. Assign pharmacy role (Spatie RBAC)
            $pharmacy->assignRole(UserRole::Pharmacy->value);

            // 5. Return execution payload
            return [
                'pharmacy' => $pharmacy,
                'otp'      => $otp['otp'], // Plain OTP for SMS notification / Dev testing
            ];
        });
    }
}
