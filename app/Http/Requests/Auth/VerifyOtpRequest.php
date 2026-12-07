<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Support\YemenPhone;
use Illuminate\Foundation\Http\FormRequest;

/**
 * التحقق من بيانات طلب التحقق من OTP.
 */
class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone') && is_string($this->input('phone'))) {
            $this->merge([
                'phone' => YemenPhone::normalize($this->input('phone')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            // الهاتف: لتحديد أي مستخدم يريد التحقق
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+[1-9]\d{7,14}$/',
            ],

            // OTP: 6 أرقام فقط
            'otp_code' => [
                'required',
                'string',
                'digits:6',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'phone.regex' => 'صيغة رقم الهاتف غير صحيحة.',
            'otp_code.required' => 'رمز التحقق مطلوب.',
            'otp_code.digits' => 'رمز التحقق يجب أن يتكون من 6 أرقام.',
        ];
    }
}
