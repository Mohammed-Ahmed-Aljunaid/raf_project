<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * يُشكّل بيانات المستخدم المُرسلة في الاستجابة.
 *
 * لماذا موجود؟
 * - يمنع تسريب حقول حساسة (otp_code_hash, password...)
 * - يثبّت شكل الاستجابة (Flutter يعتمد عليه)
 * - إذا أضفنا حقلاً جديداً في users، لن يظهر تلقائياً هنا
 *
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'phone'             => $this->phone,
            'email'             => $this->email,
            'governorate'       => $this->governorate,
            'district'          => $this->district,

            // نعيد قيمة الـ Enum كنص (active/pending/suspended)
            'status'            => $this->status instanceof \App\Enums\UserStatus
                                    ? $this->status->value
                                    : $this->status,

            // هل الهاتف مُفعّل؟
            'phone_verified'    => $this->isPhoneVerified(),

            // وقت التحقق (بصيغة ISO 8601 لـ Flutter)
            'phone_verified_at' => $this->dateToIso($this->phone_verified_at),

            // أدوار المستخدم (من Spatie)
            'roles'             => $this->getRoleNames(),

            'created_at'        => $this->dateToIso($this->created_at),
            'updated_at'        => $this->dateToIso($this->updated_at),
        ];
    }

    /**
     * Convert a date value to ISO 8601 string.
     *
     * @param  mixed  $date
     * @return string|null
     */
    private function dateToIso($date): ?string
    {
        if ($date === null) {
            return null;
        }

        /** @phpstan-var \Carbon\Carbon $date */
        $date = \Carbon\Carbon::parse($date);

        return $date->toIso8601String();
    }
}