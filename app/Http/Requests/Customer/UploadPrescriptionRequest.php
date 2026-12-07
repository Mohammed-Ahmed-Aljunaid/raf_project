<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * رفع وصفة طبية جديدة.
 */
class UploadPrescriptionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // The user must be authenticated (customer)
        return $this->user() !== null && $this->user()->hasRole('customer');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'max:10240'], // 10MB max
            'address_id' => [
                'nullable',
                'integer',
                Rule::exists('customer_addresses', 'id')->where(fn ($q) => $q->where('user_id', $this->user()?->id)),
            ],
            'patient_name' => ['nullable', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string'],
            // Support both aliases for expected medicine count
            'expected_medicines_count' => ['nullable', 'integer', 'min:1'],
            'estimated_medicine_count' => ['nullable', 'integer', 'min:1'],
            'is_not_sure' => ['sometimes', 'boolean'],
            'customer_count_not_sure' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Cast boolean fields
        if ($this->has('is_not_sure')) {
            $this->merge([
                'is_not_sure' => filter_var($this->input('is_not_sure'), FILTER_VALIDATE_BOOLEAN),
            ]);
        }

        if ($this->has('customer_count_not_sure')) {
            $this->merge([
                'customer_count_not_sure' => filter_var($this->input('customer_count_not_sure'), FILTER_VALIDATE_BOOLEAN),
            ]);
        }

        // Cast integer fields
        if ($this->has('expected_medicines_count') && $this->input('expected_medicines_count') !== null) {
            $this->merge([
                'expected_medicines_count' => (int) $this->input('expected_medicines_count'),
            ]);
        }

        if ($this->has('estimated_medicine_count') && $this->input('estimated_medicine_count') !== null) {
            $this->merge([
                'estimated_medicine_count' => (int) $this->input('estimated_medicine_count'),
            ]);
        }
    }
}
