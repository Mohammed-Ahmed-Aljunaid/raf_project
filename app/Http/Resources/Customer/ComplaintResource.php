<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Complaint resource.
 *
 * @property int $id
 * @property int|null $order_id
 * @property string $type
 * @property string $description
 * @property string $status
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */
class ComplaintResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'type' => $this->type,
            'type_label' => match ($this->type) {
                'wrong_medication' => __('Wrong Medication'),
                'damaged_package' => __('Damaged Package'),
                'wrong_quantity' => __('Wrong Quantity'),
                'expired_medication' => __('Expired Medication'),
                'payment_issue' => __('Payment Issue'),
                'insurance_issue' => __('Insurance Issue'),
                'not_delivered' => __('Not Delivered'),
                'other' => __('Other'),
                default => $this->type,
            },
            'description' => $this->description,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}