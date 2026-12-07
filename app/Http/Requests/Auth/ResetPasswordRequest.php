<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Support\YemenPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reset password request validation (supports email token or phone OTP recovery).
 */
class ResetPasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];
        if ($this->filled('email') && is_string($this->input('email'))) {
            $merged['email'] = trim($this->input('email'));
        }
        if ($this->filled('phone') && is_string($this->input('phone'))) {
            $merged['phone'] = YemenPhone::normalize($this->input('phone'));
        }
        if ($this->filled('token') && is_string($this->input('token'))) {
            $token = trim($this->input('token'));
            $merged['token'] = $token;
            if (! $this->filled('otp') && $this->filled('phone')) {
                $merged['otp'] = $token;
            }
        }
        if ($this->filled('otp') && is_string($this->input('otp'))) {
            $merged['otp'] = trim($this->input('otp'));
        }
        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => [
                'nullable',
                'required_without:phone',
                'string',
                'email',
                'max:255',
            ],
            'phone' => [
                'nullable',
                'required_without:email',
                'string',
                'max:20',
                'regex:/^\+[1-9]\d{7,14}$/',
            ],
            'token' => [
                'nullable',
                'required_with:email',
                'string',
            ],
            'otp' => [
                'nullable',
                'required_with:phone',
                'string',
                'digits:6',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'يرجى إدخال البريد الإلكتروني أو رقم الهاتف.',
            'phone.required_without' => 'يرجى إدخال رقم الهاتف أو البريد الإلكتروني.',
            'phone.regex' => 'صيغة رقم الهاتف غير صحيحة.',
            'token.required_with' => 'رمز إعادة التعيين مطلوب.',
            'otp.required_with' => 'رمز التحقق (OTP) مطلوب.',
            'otp.digits' => 'رمز التحقق يجب أن يتكون من 6 أرقام.',
            'password.required' => 'كلمة المرور الجديدة مطلوبة.',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
        ];
    }
}
