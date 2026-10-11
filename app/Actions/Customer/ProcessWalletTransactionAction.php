<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Process a wallet transaction (deposit, withdrawal, payment, refund).
 */
class ProcessWalletTransactionAction
{
    /**
     * Execute the action.
     */
    public function execute(Wallet $wallet, array $data): WalletTransaction
    {
        $type = $data['type'];
        $amount = (float) $data['amount'];
        $description = $data['description'] ?? null;

        // Calculate the new balance
        $newBalance = match ($type) {
            'deposit' => $wallet->balance + $amount,
            'withdrawal' => $wallet->balance - $amount,
            'payment' => $wallet->balance - $amount,
            'refund' => $wallet->balance + $amount,
            default => throw new \InvalidArgumentException("نوع المعاملة غير صالح: {$type}"),
        };

        // Ensure the balance does not go negative for withdrawal/payment
        if (in_array($type, ['withdrawal', 'payment']) && $newBalance < 0) {
            throw ValidationException::withMessages([
                'amount' => ['الرصيد في المحفظة غير كافٍ لإتمام العملية.'],
            ]);
        }

        // Use a transaction to update the wallet and create the transaction record atomically.
        return DB::transaction(function () use ($wallet, $type, $amount, $newBalance, $description) {
            // Update the wallet balance
            $wallet->update(['balance' => $newBalance]);

            // Create the transaction record
            return WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'description' => $description,
            ]);
        });
    }
}
