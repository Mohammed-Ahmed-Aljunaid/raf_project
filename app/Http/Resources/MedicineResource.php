<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\DosageForm;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MedicineResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'active_ingredient' => $this->active_ingredient,
            'concentration' => $this->concentration,
            'dosage_form' => $this->dosage_form instanceof DosageForm
                ? $this->dosage_form->value
                : ($this->dosage_form?->value ?? (string) $this->dosage_form),
            'dosage_form_label' => $this->dosage_form instanceof DosageForm
                ? $this->dosage_form->label()
                : null,
            'requires_prescription' => (bool) $this->requires_prescription,
            'max_price' => $this->max_price !== null ? (float) $this->max_price : null,
            'manufacturer' => $this->manufacturer,
            'package_size' => $this->package_size,
            'description' => $this->description,
            'image_url' => $this->image_url,
            'thumb_url' => $this->thumb_url,
            'is_active' => (bool) $this->is_active,
            'available_forms' => $this->when(
                $this->resource->getAttribute('available_forms_payload') !== null,
                fn () => $this->resource->getAttribute('available_forms_payload')
            ),
            'alternatives' => $this->when(
                $this->resource->getAttribute('alternatives_payload') !== null,
                fn () => $this->resource->getAttribute('alternatives_payload')
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
