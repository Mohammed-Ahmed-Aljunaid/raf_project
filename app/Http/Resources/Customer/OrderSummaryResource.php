<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * طلب العميل - ملخص (للائحة الطلبات).
 *
 * @mixin Order
 */
class OrderSummaryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $snapshot = $this->delivery_address_snapshot;
        $addressText = $snapshot['description'] ?? ($snapshot['street'] ?? ($this->address_description ?? ($this->address_district ?? 'صنعاء')));

        $loadedOffers = $this->relationLoaded('pharmacyOffers') ? $this->pharmacyOffers : null;
        $totalOffersCount = (int) ($this->pharmacy_offers_count ?? ($loadedOffers ? $loadedOffers->count() : $this->pharmacyOffers()->count()));
        $activeOffersCount = $loadedOffers
            ? $loadedOffers->filter(fn ($offer) => ($offer->status?->value ?? $offer->status) === 'submitted' && ($offer->expires_at === null || $offer->expires_at->isFuture()))->count()
            : $this->pharmacyOffers()
                ->where('status', 'submitted')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->count();
        $expiredOffersCount = $loadedOffers
            ? $loadedOffers->filter(fn ($offer) => in_array(($offer->status?->value ?? $offer->status), ['submitted', 'expired'], true) && ($offer->expires_at !== null && $offer->expires_at->isPast() || ($offer->status?->value ?? $offer->status) === 'expired'))->count()
            : $this->pharmacyOffers()
                ->where(function ($q): void {
                    $q->where('status', 'expired')
                        ->orWhere(fn ($sub) => $sub->where('status', 'submitted')->whereNotNull('expires_at')->where('expires_at', '<=', now()));
                })
                ->count();

        $rawStatus = $this->status?->value ?? (string) $this->status;
        $effectiveStatus = $rawStatus;
        $effectiveStatusLabel = $this->status?->label() ?? (string) $this->status;

        $isExpired = $rawStatus === 'pending'
            && $this->confirmed_at === null
            && $activeOffersCount === 0
            && ($expiredOffersCount > 0 || ($totalOffersCount === 0 && $this->created_at !== null && $this->created_at->lte(now()->subHours(24))));

        if ($isExpired) {
            $effectiveStatus = 'expired';
            $effectiveStatusLabel = 'انتهت مهلة العروض — أعد إرسال الطلب';
        } elseif ($rawStatus === 'pending' && $activeOffersCount > 0) {
            $effectiveStatusLabel = 'عروض الأسعار متاحة للمقارنة';
        } elseif ($rawStatus === 'confirmed') {
            $effectiveStatusLabel = 'تم اعتماد العرض — قيد التجهيز والتوصيل';
        }

        $exposeActiveOffers = $rawStatus === 'pending' && ! $isExpired && $this->confirmed_at === null;

        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $effectiveStatus,
            'status_label' => $effectiveStatusLabel,
            'payment_status' => $this->payment_status?->value ?? (string) $this->payment_status,
            'payment_status_label' => $this->payment_status?->label() ?? (string) $this->payment_status,
            'subtotal' => $this->subtotal !== null ? (float) $this->subtotal : 0.0,
            'delivery_fee' => $this->delivery_fee !== null ? (float) $this->delivery_fee : 1000.0,
            'total_amount' => $this->total_amount !== null ? (float) $this->total_amount : 0.0,
            'items_count' => $this->orderItems ? $this->orderItems->count() : 1,
            'offers_count' => $exposeActiveOffers ? $activeOffersCount : 0,
            'active_offers_count' => $exposeActiveOffers ? $activeOffersCount : 0,
            'expired_offers_count' => $expiredOffersCount,
            'total_offers_count' => $totalOffersCount,
            'is_expired' => $isExpired,
            'can_resend_offers' => $isExpired || ($rawStatus === 'cancelled' && $this->confirmed_at === null),
            'is_split' => (bool) (($this->total_pickup_points ?? 1) > 1),
            'delivery_address' => $addressText,
            'address_label' => $snapshot['label'] ?? ($this->address_label ?? 'العنوان'),
            'delivery_otp' => $this->delivery_otp,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
