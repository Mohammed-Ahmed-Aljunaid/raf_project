<?php

declare(strict_types=1);

namespace App\Actions\Customer;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Process a wallet transaction (deposit, withdrawal, payment, refund) with pessimistic locking.
 *
 * 🟩 من الوثيقة: القسم السابع — نظام المحفظة والمدفوعات الإلكترونية (البند ٦٤ و BR-010).
 */
class ProcessWalletTransactionAction
{
    /**
     * Execute the action atomically with pessimistic locking to prevent race conditions.
     *
     * @param  array{type: string, amount: float|int|string, description?: string|null}  $data
     */
    public function execute(Wallet $wallet, array $data): WalletTransaction
    {
        $type = $data['type'];
        $amount = (float) $data['amount'];
        $description = $data['description'] ?? null;

        return DB::transaction(function () use ($wallet, $type, $amount, $description) {
            $lockedWallet = Wallet::where('id', $wallet->id)->lockForUpdate()->firstOrFail();
            $currentBalance = (float) $lockedWallet->balance;

            $newBalance = match ($type) {
                'deposit', 'refund' => $currentBalance + $amount,
                'withdrawal', 'payment' => $currentBalance - $amount,
                default => throw new \InvalidArgumentException("نوع المعاملة غير صالح: {$type}"),
            };

            // Ensure the balance does not go negative for withdrawal/payment
            if (in_array($type, ['withdrawal', 'payment']) && $newBalance < 0) {
                throw ValidationException::withMessages([
                    'amount' => ['الرصيد في المحفظة غير كافٍ لإتمام العملية.'],
                ]);
            }

            // Update the wallet balance
            $lockedWallet->update(['balance' => $newBalance]);

            // Create the transaction record
            return WalletTransaction::create([
                'wallet_id' => $lockedWallet->id,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $newBalance,
                'description' => $description,
            ]);
        });
    }
}
