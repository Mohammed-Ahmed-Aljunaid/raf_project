<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Enums\WalletTransactionType;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wallet Transaction resource.
 *
 * @property int $id
 * @property WalletTransactionType $type
 * @property string $amount
 * @property string $balance_after
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class WalletTransactionResource extends JsonResource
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
            'type' => $this->type instanceof WalletTransactionType ? [
                'value' => $this->type->value,
                'label' => $this->type->label(),
            ] : [
                'value' => (string) $this->type,
                'label' => (string) $this->type,
            ],
            'amount' => $this->amount,
            'balance_after' => $this->balance_after,
            'description' => $this->description,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
