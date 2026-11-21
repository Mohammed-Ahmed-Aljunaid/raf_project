<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\PharmacyStatus;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class LoginAction
{
    /**
     * توليد كافة الأشكال المحتملة لرقم الهاتف اليمني لضمان التطابق التام بغض النظر عن طريقة إدخاله
     * (+967xxxxxxxxx, 00967xxxxxxxxx, 0xxxxxxxxx, xxxxxxxxx).
     *
     * @return list<string>
     */
    public static function generatePhoneVariants(string $phone): array
    {
        $clean = preg_replace('/[^\d]/', '', $phone);
        if (str_starts_with($clean, '967')) {
            $local = substr($clean, 3);
        } else {
            $local = ltrim($clean, '0');
        }

        return array_values(array_unique([
            $phone,
            $clean,
            $local,
            '+967' . $local,
            '00967' . $local,
            '0' . $local,
        ]));
    }

    /**
     * تسجيل الدخول الموحد بالهاتف + كلمة المرور (يدعم المستخدمين والكباتن والصيدليات).
     */
    public function execute(string $phone, string $password): User|Pharmacy
    {
        $variants = self::generatePhoneVariants($phone);

        // 1. فحص جدول المستخدمين أولاً (العملاء، كباتن التوصيل، الإدارة)
        $user = User::query()->whereIn('phone', $variants)->first();

        if ($user) {
            if (! Hash::check($password, $user->password)) {
                throw ValidationException::withMessages([
                    'phone' => ['بيانات الدخول غير صحيحة.'],
                ]);
            }

            // إذا كان المستخدم كابتن توصيل مسجلاً من الإدارة أو موظفاً معتمداً، يتم تفعيل هاتفه تلقائياً
            if (! $user->isPhoneVerified()) {
                if ($user->hasRole(['driver', 'admin', 'dispatcher', 'operations', 'support']) ||
                    $user->deliveryEmployee()->exists() ||
                    $user->status === \App\Enums\UserStatus::Active) {
                    $user->forceFill(['phone_verified_at' => now()])->save();
                } else {
                    throw ValidationException::withMessages([
                        'phone' => ['يرجى التحقق من رقم الهاتف أولاً (OTP).'],
                    ]);
                }
            }

            if ($user->isSuspended()) {
                throw ValidationException::withMessages([
                    'phone' => ['تم تجميد هذا الحساب من قبل إدارة المنصة. يرجى التواصل مع الدعم.'],
                ]);
            }

            // فحص كابتن التوصيل إن كان معطلاً
            if ($user->deliveryEmployee()->exists()) {
                $employee = $user->deliveryEmployee;
                if ($employee && ! $employee->is_active) {
                    throw ValidationException::withMessages([
                        'phone' => ['حساب موظف التوصيل غير منشط حالياً من قبل الإدارة.'],
                    ]);
                }
            }

            return $user;
        }

        // 2. إذا لم يكن مستخدماً عاماً، نفحص جدول الصيدليات المعتمدة
        $pharmacy = Pharmacy::query()->whereIn('phone', $variants)->first();

        if ($pharmacy) {
            if (! Hash::check($password, $pharmacy->password)) {
                throw ValidationException::withMessages([
                    'phone' => ['بيانات الدخول غير صحيحة.'],
                ]);
            }

            if (! $pharmacy->isPhoneVerified()) {
                if ($pharmacy->status === PharmacyStatus::Approved || $pharmacy->status === PharmacyStatus::Active) {
                    $pharmacy->forceFill(['phone_verified_at' => now()])->save();
                } else {
                    throw ValidationException::withMessages([
                        'phone' => ['يرجى تأكيد رقم هاتف الصيدلية أولاً برمز التحقق.'],
                    ]);
                }
            }

            if ($pharmacy->status === PharmacyStatus::Suspended) {
                throw ValidationException::withMessages([
                    'phone' => ['تم إيقاف حساب الصيدلية مؤقتاً لمخالفة الشروط، يرجى مراجعة إدارة المنصة.'],
                ]);
            }

            if ($pharmacy->status === PharmacyStatus::Rejected) {
                throw ValidationException::withMessages([
                    'phone' => ['تم رفض ترخيص الصيدلية: ' . ($pharmacy->rejection_reason ?: 'يرجى مراجعة إدارة المنصة.')],
                ]);
            }

            return $pharmacy;
        }

        // 3. إذا لم يوجد في أي من الجدولين
        throw ValidationException::withMessages([
            'phone' => ['بيانات الدخول غير صحيحة.'],
        ]);
    }
}
