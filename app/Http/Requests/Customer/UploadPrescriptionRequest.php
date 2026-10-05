<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'patient_name' => ['nullable', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string'],
            // For the smart assistant expected count
            'expected_medicines_count' => ['nullable', 'integer', 'min:1'],
            'is_not_sure' => ['sometimes', 'boolean'],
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

        // Cast integer fields
        if ($this->has('expected_medicines_count')) {
            $this->merge([
                'expected_medicines_count' => $this->input('expected_medicines_count') === null
                    ? null
                    : (int) $this->input('expected_medicines_count'),
            ]);
        }
    }
}
