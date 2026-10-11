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
    public function toArray(Request $request): array
    {
        $isArr = is_array($this->resource);

        $createdAt = $isArr ? ($this->resource['created_at'] ?? null) : $this->created_at;
        $updatedAt = $isArr ? ($this->resource['updated_at'] ?? null) : $this->updated_at;

        return [
            'id' => $isArr ? ($this->resource['id'] ?? null) : $this->id,
            'file_path' => $isArr ? ($this->resource['file_path'] ?? null) : $this->file_path,
            'analysis_results' => $isArr ? ($this->resource['analysis_results'] ?? null) : $this->analysis_results,
            'status' => $isArr ? ($this->resource['status'] ?? null) : $this->status,
            'created_at' => $createdAt instanceof \DateTimeInterface ? $createdAt->toIso8601String() : $createdAt,
            'updated_at' => $updatedAt instanceof \DateTimeInterface ? $updatedAt->toIso8601String() : $updatedAt,
        ];
    }
}
