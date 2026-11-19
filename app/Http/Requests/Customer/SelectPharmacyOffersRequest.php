<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use App\Enums\OfferItemAvailability;
use App\Models\PharmacyOffer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
     * Expands whole-offer selection or legacy mobile payload into itemized selections.
     */
    protected function prepareForValidation(): void
    {
        $rawSelections = $this->input('selections');
        $topOfferId = $this->input('offer_id');
        $expandedSelections = [];

        // 1. معالجة العناصر المفصلة إن وجدت
        if (is_array($rawSelections)) {
            foreach ($rawSelections as $selection) {
                if (! is_array($selection)) {
                    continue;
                }

                $itemId = $selection['pharmacy_offer_item_id'] ?? null;
                $offerId = $selection['offer_id'] ?? null;

                // إذا كان الصنف محدداً بمعرف صحيح
                if (! empty($itemId) && is_numeric($itemId) && (int) $itemId > 0) {
                    $expandedSelections[] = [
                        'pharmacy_offer_item_id' => (int) $itemId,
                        'quantity' => isset($selection['quantity']) ? (int) $selection['quantity'] : 1,
                    ];
                }
                // إذا تم تمرير معرف عرض متكامل (Whole Offer)
                elseif (! empty($offerId) && is_numeric($offerId) && (int) $offerId > 0) {
                    $offer = PharmacyOffer::with('items')->find((int) $offerId);
                    if ($offer) {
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
                }
            }
        }

        // 2. إذا كانت القائمة فارغة ولكن تم تمرير offer_id في المستوى الرئيسي
        if (empty($expandedSelections) && ! empty($topOfferId) && is_numeric($topOfferId) && (int) $topOfferId > 0) {
            $offer = PharmacyOffer::with('items')->find((int) $topOfferId);
            if ($offer) {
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
        }

        // 3. Fallback: إذا كانت ما تزال فارغة، نبحث عن أي عرض نشط للطلب في المسار
        if (empty($expandedSelections)) {
            $routeOrderId = (int) $this->route('orderId');
            if ($routeOrderId > 0) {
                $fallbackOffer = PharmacyOffer::with('items')
                    ->where('order_id', $routeOrderId)
                    ->where('status', 'submitted')
                    ->latest()
                    ->first();

                if ($fallbackOffer) {
                    foreach ($fallbackOffer->items as $item) {
                        if ($item->available_quantity > 0) {
                            $expandedSelections[] = [
                                'pharmacy_offer_item_id' => $item->id,
                                'quantity' => $item->available_quantity,
                            ];
                        }
                    }
                }
            }
        }

        $this->merge(['selections' => $expandedSelections]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'offer_id' => ['nullable'],
            'selections' => ['required', 'array', 'min:1'],
            'selections.*.pharmacy_offer_item_id' => ['required', 'integer', 'exists:pharmacy_offer_items,id'],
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
