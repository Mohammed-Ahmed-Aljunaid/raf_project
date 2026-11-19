<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'prescription_id' => [
                'nullable',
                'integer',
                Rule::exists('prescriptions', 'id')->where(fn ($q) => $q->where('user_id', $this->user()?->id)),
            ],
            'prescription_ids' => ['nullable', 'array'],
            'prescription_ids.*' => [
                'integer',
                Rule::exists('prescriptions', 'id')->where(fn ($q) => $q->where('user_id', $this->user()?->id)),
            ],

            // Customer delivery address
            'address_id' => [
                'required',
                'integer',
                Rule::exists('customer_addresses', 'id')->where(fn ($q) => $q->where('user_id', $this->user()?->id)),
            ],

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
            'insurance_id' => [
                'nullable',
                'integer',
                Rule::exists('insurances', 'id')->where(fn ($q) => $q->where('user_id', $this->user()?->id)),
            ],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $hasItems = ! empty($this->input('items')) && is_array($this->input('items')) && count($this->input('items')) > 0;
            $hasPrescriptions = ! empty($this->input('prescription_ids')) || ! empty($this->input('prescription_id'));

            if (! $hasItems && ! $hasPrescriptions) {
                $validator->errors()->add('items', 'يجب إضافة أدوية أو إرفاق روشتة طبية واحدة على الأقل لإنشاء الطلب.');
            }
        });
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Auto-fill medicine_name and attributes from medicine_id if omitted
        if ($this->has('items') && is_array($this->input('items'))) {
            $items = $this->input('items');
            foreach ($items as $index => $item) {
                if (! empty($item['medicine_id']) && empty($item['medicine_name'])) {
                    $med = \App\Models\Medicine::find($item['medicine_id']);
                    if ($med) {
                        $items[$index]['medicine_name'] = $med->name;
                        $items[$index]['concentration'] = $items[$index]['concentration'] ?? $med->concentration;
                        $items[$index]['pharmaceutical_form'] = $items[$index]['pharmaceutical_form'] ?? ($med->dosage_form?->value ?? 'tablet');
                    }
                }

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
