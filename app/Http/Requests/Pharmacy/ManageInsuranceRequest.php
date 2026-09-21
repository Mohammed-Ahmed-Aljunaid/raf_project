<?php

declare(strict_types=1);

namespace App\Http\Requests\Pharmacy;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/**
 * Manage pharmacy insurance request.
 */
class ManageInsuranceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('pharmacy');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'insurance_id' => ['sometimes', 'integer', 'exists:insurances,id'],
            'medication_name' => ['required', 'string', 'max:255'],
            'generic_name' => ['nullable', 'string', 'max:255'],
            'brand_name' => ['nullable', 'string', 'max:255'],
            'coverage_percentage' => ['required', 'numeric', 'between:0,100'],
            'copay_amount' => ['nullable', 'numeric', 'min:0'],
            'deductible_applicable' => ['nullable', 'boolean'],
            'prior_authorization_required' => ['nullable', 'boolean'],
            'step_therapy_required' => ['nullable', 'boolean'],
            'quantity_limit' => ['nullable', 'integer', 'min:1'],
            'quantity_limit_unit' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Trim string fields
        if ($this->has('medication_name')) {
            $this->merge(['medication_name' => trim($this->input('medication_name'))]);
        }
        if ($this->has('generic_name')) {
            $this->merge(['generic_name' => trim($this->input('generic_name'))]);
        }
        if ($this->has('brand_name')) {
            $this->merge(['brand_name' => trim($this->input('brand_name'))]);
        }
        if ($this->has('notes')) {
            $this->merge(['notes' => trim($this->input('notes'))]);
        }

        // Ensure numeric fields are properly typed
        if ($this->has('coverage_percentage')) {
            $this->merge(['coverage_percentage' => floatval($this->input('coverage_percentage'))]);
        }
        if ($this->has('copay_amount')) {
            $this->merge(['copay_amount' => floatval($this->input('copay_amount'))]);
        }
        if ($this->has('quantity_limit')) {
            $this->merge(['quantity_limit' => intval($this->input('quantity_limit'))]);
        }
    }
}