<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Process wallet transaction request.
 */
class ProcessWalletTransactionRequest extends FormRequest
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
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Ensure amount is a float with two decimal places? We'll let the model casting handle it.
        // But we can round to two decimals if needed.
        $rawAmount = $this->input('amount');
        if ($this->has('amount') && is_numeric($rawAmount)) {
            $this->merge([
                'amount' => round((float) $rawAmount, 2),
            ]);
        }
    }
}
