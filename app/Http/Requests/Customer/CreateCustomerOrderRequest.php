<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

/**
 * إنشاء طلب عميل جديد.
 */
class CreateCustomerOrderRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Optional prescription_id if the order is based on a prescription
            'prescription_id' => ['nullable', 'exists:prescriptions,id'],

            // Customer address for this order (can be a new address or existing)
            'address_id' => ['required', 'exists:customer_addresses,id'],

            // Order items
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_name' => ['required', 'string', 'max:255'],
            'items.*.concentration' => ['nullable', 'string', 'max:100'],
            'items.*.pharmaceutical_form' => ['nullable', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.source' => ['required', 'in:manual,prescription,smart_assistant,pharmacist_entry'],

            // Optional notes
            'customer_notes' => ['nullable', 'string'],

            // Insurance information (if any)
            'insurance_coverage' => ['nullable', 'array'],
            'insurance_coverage.*.provider' => ['nullable', 'string'],
            'insurance_coverage.*.coverage_percent' => ['nullable', 'numeric', 'between:0,100'],

            // Delivery fee (if we want to allow overriding, otherwise we calculate)
            'delivery_fee' => ['nullable', 'numeric', 'min:0'],

            // Discount amount (if any)
            'discount_amount' => ['nullable', 'numeric', 'min:0'],

            // Tax amount (if any)
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Cast numeric fields in items
        if ($this->has('items')) {
            $items = $this->input('items');
            foreach ($items as $index => $item) {
                if (isset($item['quantity'])) {
                    $items[$index]['quantity'] = (int) $item['quantity'];
                }
                if (isset($item['unit_price'])) {
                    $items[$index]['unit_price'] = (float) $item['unit_price'];
                }
            }
            $this->merge(['items' => $items]);
        }

        // Cast numeric fields for insurance_coverage
        if ($this->has('insurance_coverage')) {
            $coverage = $this->input('insurance_coverage');
            foreach ($coverage as $index => $item) {
                if (isset($item['coverage_percent'])) {
                    $coverage[$index]['coverage_percent'] = (float) $item['coverage_percent'];
                }
            }
            $this->merge(['insurance_coverage' => $coverage]);
        }

        // Cast delivery_fee, discount_amount, tax_amount to float
        foreach (['delivery_fee', 'discount_amount', 'tax_amount'] as $field) {
            if ($this->has($field)) {
                $this->merge([
                    $field => $this->input($field) === null ? null : (float) $this->input($field),
                ]);
            }
        }
    }
}