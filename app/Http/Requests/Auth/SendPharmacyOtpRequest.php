<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Send OTP request for pharmacy authentication.
 */
class SendPharmacyOtpRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // This endpoint is public (no authentication required) for sending OTP.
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
            'phone' => ['required', 'string', 'regex:/^(\+967|00967)?[5-7]\d{7}$/', 'unique:pharmacies,phone'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Normalize the phone number: remove spaces, dashes, and ensure it starts with +967 or 00967 or just the number.
        if ($this->has('phone')) {
            $phone = $this->input('phone');

            // Remove all non-digit characters
            $phone = preg_replace('/\D/', '', $phone);

            // If the number starts with 967 and is 9 digits, add the + or 00 prefix? We'll keep as is and let the regex handle.
            // We'll store the normalized phone number (without + or 00) but the regex in rules expects the format.
            // We'll merge the normalized phone (just digits) and let the regex in the rule handle the validation.
            // However, the regex in the rule allows for an optional +967 or 00967 prefix and then 9 digits starting with 5-7.
            // We'll store the phone as the user entered it, but we can also store it in a normalized way.
            // For simplicity, we'll just trim and let the regex do the validation.

            // Trim whitespace
            $phone = trim($phone);

            $this->merge(['phone' => $phone]);
        }
    }
}
