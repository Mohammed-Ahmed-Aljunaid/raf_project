<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Multiple prescriptions support (Spec Section 15) or legacy single prescription
            'prescription_id' => ['nullable', 'exists:prescriptions,id'],
            'prescription_ids' => ['nullable', 'array'],
            'prescription_ids.*' => ['integer', 'exists:prescriptions,id'],

            // Customer delivery address
            'address_id' => ['required', 'exists:customer_addresses,id'],

            // Delivery time preference (Spec Section 6, Point 20)
            'delivery_time_preference' => ['nullable', 'string', 'in:asap,today,scheduled'],

            // Order items (optional if pure prescription order, required otherwise)
            'items' => ['nullable', 'array'],
            'items.*.medicine_id' => ['nullable', 'exists:medicines,id'],
            'items.*.medicine_name' => ['required_with:items', 'string', 'max:255'],
            'items.*.concentration' => ['nullable', 'string', 'max:100'],
            'items.*.pharmaceutical_form' => ['nullable', 'string', 'max:100'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.source' => ['nullable', 'in:manual,prescription,smart_assistant,pharmacist_entry'],

            // Optional notes
            'customer_notes' => ['nullable', 'string', 'max:1000'],

            // Insurance document if using insurance (Spec Section 7)
            'insurance_id' => ['nullable', 'exists:insurances,id'],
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
