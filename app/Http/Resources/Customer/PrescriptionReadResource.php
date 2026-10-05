<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Prescription Read resource.
 *
 * @property int $id
 * @property string|null $file_path
 * @property array|null $analysis_results
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PrescriptionReadResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'file_path' => $this->file_path,
            'analysis_results' => $this->analysis_results,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
