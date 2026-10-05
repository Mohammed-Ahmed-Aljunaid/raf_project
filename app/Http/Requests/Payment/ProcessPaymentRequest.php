<?php

declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Process payment request.
 */
class ProcessPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'string', Rule::in(['cash', 'wallet', 'insurance'])],
            // For wallet payments, we might need a wallet_id
            'wallet_id' => ['sometimes', 'integer', 'exists:wallets,id'],
            // For insurance payments, we might need an insurance_id and coverage details
            'insurance_id' => ['sometimes', 'integer', 'exists:insurances,id'],
            // Optional transaction ID from external provider (if applicable)
            'transaction_id' => ['sometimes', 'string', 'max:255'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Trim string fields
        if ($this->has('transaction_id')) {
            $this->merge(['transaction_id' => trim($this->input('transaction_id'))]);
        }

        // Ensure numeric fields are properly typed
        if ($this->has('amount')) {
            $this->merge(['amount' => floatval($this->input('amount'))]);
        }
        if ($this->has('wallet_id')) {
            $this->merge(['wallet_id' => intval($this->input('wallet_id'))]);
        }
        if ($this->has('insurance_id')) {
            $this->merge(['insurance_id' => intval($this->input('insurance_id'))]);
        }
    }
}
