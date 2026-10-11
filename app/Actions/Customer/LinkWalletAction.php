<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\Auth;

/**
 * Link or update a wallet for the customer.
 */
class LinkWalletAction
{
    /**
     * Execute the action.
     */
    public function execute(string $provider, string $accountNumber, ?User $user = null): Wallet
    {
        $user = $user ?? Auth::user();

        return Wallet::query()->updateOrCreate(
            ['user_id' => $user->id, 'provider' => $provider],
            ['account_number' => $accountNumber]
        );
    }
}
