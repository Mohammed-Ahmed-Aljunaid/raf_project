<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Enums\OrderSourceType;

/**
 * Order Item resource.
 *
 * @property int $id
 * @property int|null $prescription_id
 * @property string $medicine_name
 * @property string|null $concentration
 * @property string|null $pharmaceutical_form
 * @property int $quantity
 * @property string $unit_price
 * @property string $total_price
 * @property OrderSourceType $source
 * @property array|null $metadata
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */
class OrderItemResource extends JsonResource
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
            'prescription_id' => $this->prescription_id,
            'medicine_name' => $this->medicine_name,
            'concentration' => $this->concentration,
            'pharmaceutical_form' => $this->pharmaceutical_form,
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'total_price' => $this->total_price,
            'source' => [
                'value' => $this->source->value,
                'label' => $this->source->label(),
            ],
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}