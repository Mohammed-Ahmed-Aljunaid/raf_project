<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * إنشاء طلب عنوان عميل جديد.
 */
class CreateCustomerAddressRequest extends FormRequest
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
            'label' => ['required', 'string', 'max:255'],
            'governorate' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:12.0,19.0'],
            'longitude' => ['nullable', 'numeric', 'between:41.5,54.5'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Prepare the data for validation.
     *
     * This method is used to cast and transform the input data before validation.
     */
    protected function prepareForValidation(): void
    {
        // Ensure boolean fields are properly cast
        if ($this->has('is_default')) {
            $this->merge([
                'is_default' => filter_var($this->input('is_default'), FILTER_VALIDATE_BOOLEAN),
            ]);
        }

        // Ensure numeric fields are cast to float
        if ($this->has('latitude')) {
            $this->merge([
                'latitude' => $this->input('latitude') === null
                ? null : (float) $this->input('latitude'),
            ]);
        }

        if ($this->has('longitude')) {
            $this->merge([
                'longitude' => $this->input('longitude') === null ?
                null : (float) $this->input('longitude'),
            ]);
        }
    }
}
