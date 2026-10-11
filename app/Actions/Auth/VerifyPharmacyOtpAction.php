<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\Pharmacy;
use App\Services\OtpService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/**
 * Verify OTP for pharmacy registration or login.
 */
class VerifyPharmacyOtpAction
{
    public function __construct(
        private readonly OtpService $otpService
    ) {}

    /**
     * Handle the request.
     *
     * @param  string  $phone  The pharmacy phone number
     * @param  string  $otp  The OTP provided by the user
     * @return array<string, mixed>
     */
    public function execute(string $phone, string $otp): array
    {
        $pharmacy = Pharmacy::query()->where('phone', $phone)->first();

        if ($pharmacy) {
            $expiresAt = $pharmacy->otp_expires_at ? Carbon::parse($pharmacy->otp_expires_at) : null;

            if (! $this->otpService->isValid($otp, $pharmacy->otp_code_hash, $expiresAt)) {
                throw ValidationException::withMessages([
                    'otp' => ['رمز التحقق غير صحيح أو منتهي الصلاحية.'],
                ]);
            }

            $pharmacy->update([
                'phone_verified_at' => now(),
                'otp_code_hash' => null,
                'otp_expires_at' => null,
            ]);

            return [
                'pharmacy' => $pharmacy,
                'message' => 'تم التحقق من رقم الهاتف بنجاح.',
                'is_new' => false,
            ];
        }

        // Check cache for new unregistered pharmacy
        $cachedHash = Cache::get("pharmacy_otp_{$phone}");

        if (! $cachedHash || ! $this->otpService->matches($otp, $cachedHash)) {
            throw ValidationException::withMessages([
                'otp' => ['رمز التحقق غير صحيح أو انتهت صلاحيته.'],
            ]);
        }

        Cache::forget("pharmacy_otp_{$phone}");

        return [
            'message' => 'تم التحقق من رقم الهاتف بنجاح ويمكن متابعة التسجيل.',
            'is_new' => true,
        ];
    }
}
