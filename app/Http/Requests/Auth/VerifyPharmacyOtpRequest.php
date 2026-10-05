<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Verify OTP request for pharmacy authentication.
 */
class VerifyPharmacyOtpRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // This endpoint is public (no authentication required) for verifying OTP.
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^(\+967|00967)?[5-7]\d{7}$/'],
            'otp' => ['required', 'string', 'size:6'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Trim the phone and OTP
        if ($this->has('phone')) {
            $this->merge(['phone' => trim($this->input('phone'))]);
        }
        if ($this->has('otp')) {
            $this->merge(['otp' => trim($this->input('otp'))]);
        }
    }
}
