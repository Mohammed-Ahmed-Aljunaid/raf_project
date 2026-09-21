<?php

declare(strict_types=1);

namespace App\Http\Resources\Customer;

use Illuminate\Http\Resources\Json\JsonResource;
use App\Enums\WalletProvider;

/**
 * Wallet resource.
 *
 * @property int $id
 * @property WalletProvider $provider
 * @property string $account_number
 * @property string $balance
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */
class WalletResource extends JsonResource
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
            'provider' => [
                'value' => $this->provider->value,
                'label' => $this->provider->label(),
            ],
            'account_number' => $this->account_number,
            'balance' => $this->balance,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}