<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Support\YemenPhone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Send OTP request for pharmacy authentication.
 */
class SendPharmacyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^\+9677\d{8}$/'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge([
                'phone' => YemenPhone::normalize((string) $this->input('phone')),
            ]);
        }
    }
}
