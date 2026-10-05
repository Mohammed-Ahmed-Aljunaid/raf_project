<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class LoginAction
{
    /**
     * تسجيل الدخول بالهاتف + كلمة المرور.
     */
    public function execute(string $phone, string $password): User
    {
        $user = User::query()->where('phone', $phone)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'phone' => ['بيانات الدخول غير صحيحة.'],
            ]);
        }

        if (! $user->isPhoneVerified()) {
            throw ValidationException::withMessages([
                'phone' => ['يرجى التحقق من رقم الهاتف أولاً (OTP).'],
            ]);
        }

        if ($user->isSuspended()) {
            throw ValidationException::withMessages([
                'phone' => ['الحساب موقوف. يرجى التواصل مع الدعم.'],
            ]);
        }

        return $user;
    }
}
