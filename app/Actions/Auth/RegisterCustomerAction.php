<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Facades\DB;

/**
 * RegisterCustomerAction handles the business logic for registering a new customer.
 * It generates an OTP, creates the user, assigns the default role, and returns the result.
 */
final class RegisterCustomerAction
{
    /**
     * Constructor injection: all dependencies are explicit and immutable.
     */
    public function __construct(
        private readonly OtpService $otpService
    ) {}

    /**
     * Execute the registration use case.
     *
     * @param array $data Validated input from the Request DTO.
     * @return array Result containing the created User and plain OTP (for SMS/dev).
     */
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            // 1. Generate OTP via service (single responsibility)
            $otp = $this->otpService->generate();

            // 2. Create user entity
            $user = User::query()->create([
                'name'          => $data['name'],
                'phone'         => $data['phone'],
                'governorate'   => $data['governorate'],
                'district'      => $data['district'],
                'email'         => $data['email'] ?? null,
                'password'      => $data['password'], // will be hashed via model cast

                // OTP fields
                'otp_code_hash' => $otp['hash'],
                'otp_expires_at'=> $otp['expiresAt'],
                'phone_verified_at' => null,


                'status'        => UserStatus::Pending->value,
            ]);

           $user->assignRole(UserRole::Customer->value);

            // 4. Return what the controller needs
            return [
                'user' => $user,
                'otp'  => $otp['otp'], // plain OTP for SMS/dev
            ];
        });
    }
}
