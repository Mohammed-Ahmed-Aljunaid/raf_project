<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/**
 * Manage customer insurance request.
 */
class ManageInsuranceRequest extends FormRequest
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
        $rules = [
            'company_name' => ['required', 'string', 'max:255'],
            'network_or_plan' => ['required', 'string', 'max:255'],
            'membership_number' => ['required', 'string', 'max:50', Rule::unique('insurances')->ignore($this->route('insurance'))->whereNull('deleted_at')],
            'policy_number' => ['nullable', 'string', 'max:50'],
            'card_image' => ['nullable', File::image()->max(5120)], // 5MB max
            'expiration_date' => ['required', 'date', 'after_or_equal:today'],
            'policy_holder_info' => ['nullable', 'array'],
            'policy_holder_info.*' => ['nullable', 'string'],
        ];

        // If we are updating and the membership_number is not changing, we don't need to validate unique again.
        // The Rule::unique above already handles ignoring the current insurance.

        return $rules;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Trim string fields
        if ($this->has('company_name')) {
            $this->merge(['company_name' => trim($this->input('company_name'))]);
        }
        if ($this->has('network_or_plan')) {
            $this->merge(['network_or_plan' => trim($this->input('network_or_plan'))]);
        }
        if ($this->has('membership_number')) {
            $this->merge(['membership_number' => trim($this->input('membership_number'))]);
        }
        if ($this->has('policy_number')) {
            $this->merge(['policy_number' => trim($this->input('policy_number'))]);
        }

        // Ensure policy_holder_info is an array if present
        if ($this->has('policy_holder_info') && ! is_array($this->input('policy_holder_info'))) {
            $this->merge(['policy_holder_info' => json_decode($this->input('policy_holder_info'), true)]);
        }
    }
}
