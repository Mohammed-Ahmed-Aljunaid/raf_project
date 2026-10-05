<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use App\Enums\WalletProvider;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Link wallet request.
 */
class LinkWalletRequest extends FormRequest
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
            'provider' => ['required', 'string', Rule::enum(WalletProvider::class)],
            'account_number' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Trim string fields
        if ($this->has('provider')) {
            $this->merge(['provider' => strtolower($this->input('provider'))]);
        }
        if ($this->has('account_number')) {
            $this->merge(['account_number' => trim($this->input('account_number'))]);
        }
    }
}
