<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\Wallet;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Link a wallet to the customer.
 */
class LinkWalletAction
{
    /**
     * Execute the action.
     *
     * @param  string  $provider
     * @param  string  $accountNumber
     * @return \App\Models\Wallet
     */
    public function execute(string $provider, string $accountNumber): Wallet
    {
        $user = Auth::user();

        // Check if the user already has a wallet for this provider
        $existingWallet = Wallet::where('user_id', $user->id)
            ->where('provider', $provider)
            ->first();

        if ($existingWallet) {
            // Update the existing wallet
            $existingWallet->update([
                'account_number' => $accountNumber,
            ]);

            return $existingWallet;
        }

        // Create a new wallet
        return Wallet::create([
            'user_id' => $user->id,
            'provider' => $provider,
            'account_number' => $accountNumber,
            'balance' => 0.00,
        ]);
    }
}