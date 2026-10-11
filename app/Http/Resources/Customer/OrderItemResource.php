<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Enums\OrderSourceType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class OrderItemResource extends JsonResource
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
            'prescription_id' => $this->prescription_id,
            'medicine_name' => $this->medicine_name,
            'concentration' => $this->concentration,
            'pharmaceutical_form' => $this->pharmaceutical_form,
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'total_price' => $this->total_price,
            'source' => $this->source ? [
                'value' => $this->source->value,
                'label' => $this->source->label(),
            ] : null,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
