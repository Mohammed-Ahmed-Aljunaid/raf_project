<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Support\YemenPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Forgot password request validation (supports email link or phone OTP recovery).
 */
class ForgotPasswordRequest extends FormRequest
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
        ];
    }

    public function messages(): array
    {
        return [
            'email.required_without' => 'يرجى إدخال البريد الإلكتروني أو رقم الهاتف.',
            'email.email' => 'صيغة البريد الإلكتروني غير صالحة.',
            'phone.required_without' => 'يرجى إدخال رقم الهاتف أو البريد الإلكتروني.',
            'phone.regex' => 'صيغة رقم الهاتف غير صحيحة.',
        ];
    }
}
