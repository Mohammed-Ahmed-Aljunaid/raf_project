<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use App\Enums\ComplaintType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerComplaintRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null || auth()->check();
    }

    /**
     * Prepare data before validation to resolve order_number or numeric ID.
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('order_id')) {
            $input = trim((string) $this->input('order_id'));
            $userId = $this->user()?->id ?? auth()->id();

            // Prioritize matching order_number (including zero-padded ORD-XXXX suffix) before falling back to numeric ID
            $baseQuery = \App\Models\Order::query()->where('customer_id', $userId);
            $normalizedSuffix = ltrim($input, 'ORD-#- ');
            $paddedSuffix = ($normalizedSuffix !== '' && ctype_digit($normalizedSuffix))
                ? str_pad($normalizedSuffix, 4, '0', STR_PAD_LEFT)
                : null;

            $order = (clone $baseQuery)
                ->where(function ($q) use ($input, $normalizedSuffix, $paddedSuffix) {
                    $q->where('order_number', $input)
                      ->orWhere('order_number', 'ORD-' . $normalizedSuffix);
                    if ($paddedSuffix !== null) {
                        $q->orWhere('order_number', 'ORD-' . $paddedSuffix);
                    }
                })
                ->first();

            if (! $order && ctype_digit($input)) {
                $order = (clone $baseQuery)->where('id', (int) $input)->first();
            }

            if ($order) {
                $this->merge(['order_id' => $order->id]);
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id ?? auth()->id();

        return [
            'order_id' => [
                'nullable',
                Rule::exists('orders', 'id')->where(function ($query) use ($userId) {
                    $query->where('customer_id', $userId);
                }),
            ],
            'type' => ['required', Rule::enum(ComplaintType::class)],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'evidence' => ['nullable', 'array', 'max:5'],
            'evidence.*' => ['file', 'mimes:jpeg,png,jpg,webp,pdf', 'max:10240'],
        ];
    }

    /**
     * Custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'order_id.exists' => 'رقم الطلب غير موجود أو لا يتبع حسابك الحالي. يرجى ترك الحقل فارغاً إن كانت الشكوى عامة.',
            'type.required' => 'نوع الشكوى مطلوب إجبارياً.',
            'description.min' => 'يجب كتابة وصف تفصيلي للمشكلة لا يقل عن 5 أحرف.',
            'evidence.*.max' => 'حجم ملف الإثبات لا يجب أن يتجاوز 10 ميجابايت.',
        ];
    }
}

