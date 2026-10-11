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
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $this->status,
            'status_label' => $this->status?->label() ?? (string) $this->status,
            'payment_status' => $this->payment_status,
            'payment_status_label' => $this->payment_status?->label() ?? (string) $this->payment_status,
            'total_amount' => $this->total_amount,
            'created_at' => $this->created_at,
            // We might want to show the address label for quick reference
            'address_label' => $this->address_label,
        ];
    }
}
