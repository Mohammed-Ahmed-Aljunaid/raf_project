<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use App\Enums\WalletProvider;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wallet resource.
 *
 * @property int $id
 * @property WalletProvider $provider
 * @property string $account_number
 * @property string $balance
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class WalletResource extends JsonResource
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
            'provider' => $this->provider instanceof WalletProvider ? [
                'value' => $this->provider->value,
                'label' => $this->provider->label(),
            ] : [
                'value' => (string) $this->provider,
                'label' => (string) $this->provider,
            ],
            'account_number' => $this->account_number,
            'balance' => $this->balance,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
