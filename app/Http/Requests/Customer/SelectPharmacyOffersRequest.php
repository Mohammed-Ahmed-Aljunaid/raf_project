<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use App\Enums\OfferItemAvailability;
use App\Models\PharmacyOffer;
use App\Models\PharmacyOfferItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * SelectPharmacyOffersRequest
 *
 * Validates customer's selection of medicines and order splitting across pharmacies (Spec Section 11).
 * Supports both whole-offer selection ('offer_id') and itemized selections ('selections').
 */
class SelectPharmacyOffersRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Prepare the data for validation.
     * Expands whole-offer selection scoped strictly to the target order ID.
     */
    protected function prepareForValidation(): void
    {
        $routeOrderId = (int) $this->route('orderId');
        $rawSelections = $this->input('selections');
        $topOfferId = $this->input('offer_id');
        $expandedSelections = [];

        if (is_array($rawSelections)) {
            foreach ($rawSelections as $selection) {
                if (! is_array($selection)) {
                    continue;
                }

                $itemId = $selection['pharmacy_offer_item_id'] ?? null;
                $offerId = $selection['offer_id'] ?? null;

                if (! empty($itemId) && is_numeric($itemId) && (int) $itemId > 0) {
                    $expandedSelections[] = [
                        'pharmacy_offer_item_id' => (int) $itemId,
                        'quantity' => isset($selection['quantity']) ? (int) $selection['quantity'] : 1,
                    ];
                } elseif (! empty($offerId) && is_numeric($offerId) && (int) $offerId > 0) {
                    $this->expandOfferIntoSelections((int) $offerId, $routeOrderId, $expandedSelections);
                }
            }
        }

        if (empty($expandedSelections) && ! empty($topOfferId) && is_numeric($topOfferId) && (int) $topOfferId > 0) {
            $this->expandOfferIntoSelections((int) $topOfferId, $routeOrderId, $expandedSelections);
        }

        $this->merge(['selections' => $expandedSelections]);
    }

    /**
     * Expand an entire offer into available item selections only if it belongs to the target order.
     *
     * @param  list<array{pharmacy_offer_item_id: int, quantity: int}>  $expandedSelections
     */
    private function expandOfferIntoSelections(int $offerId, int $orderId, array &$expandedSelections): void
    {
        $offer = PharmacyOffer::with('items')
            ->where('id', $offerId)
            ->when($orderId > 0, fn ($q) => $q->where('order_id', $orderId))
            ->first();

        if (! $offer) {
            return;
        }

        foreach ($offer->items as $item) {
            $isUnavailable = ($item->availability_status instanceof OfferItemAvailability)
                ? $item->availability_status === OfferItemAvailability::Unavailable
                : $item->availability_status === 'unavailable';

            if (! $isUnavailable && $item->available_quantity > 0) {
                $expandedSelections[] = [
                    'pharmacy_offer_item_id' => $item->id,
                    'quantity' => $item->available_quantity,
                ];
            }
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $routeOrderId = (int) $this->route('orderId');

        return [
            'offer_id' => ['nullable'],
            'selections' => ['required', 'array', 'min:1'],
            'selections.*.pharmacy_offer_item_id' => [
                'required',
                'integer',
                Rule::exists('pharmacy_offer_items', 'id'),
                function (string $attribute, mixed $value, \Closure $fail) use ($routeOrderId): void {
                    if ($routeOrderId <= 0) {
                        return;
                    }

                    $belongsToOrder = PharmacyOfferItem::query()
                        ->where('id', (int) $value)
                        ->whereHas('pharmacyOffer', fn ($q) => $q->where('order_id', $routeOrderId))
                        ->exists();

                    if (! $belongsToOrder) {
                        $fail('الصنف الدوائي المختار لا يتبع أي عرض مسجل لهذا الطلب.');
                    }
                },
            ],
            'selections.*.quantity' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Custom validation error messages in Arabic.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'selections.required' => 'يرجى اختيار صنف دوائي واحد على الأقل للمتابعة.',
            'selections.min' => 'يجب تحديد عرض صيدلية أو صنف واحد على الأقل.',
            'selections.*.pharmacy_offer_item_id.required' => 'معرف صنف العرض الدوائي مطلوب.',
            'selections.*.pharmacy_offer_item_id.exists' => 'الصنف الدوائي المختار غير متاح في عروض الصيدلية.',
        ];
    }
}
