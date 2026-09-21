<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\LinkWalletRequest;
use App\Http\Requests\Customer\ProcessWalletTransactionRequest;
use App\Actions\Customer\LinkWalletAction;
use App\Actions\Customer\ProcessWalletTransactionAction;
use App\Http\Resources\Customer\WalletResource;
use App\Http\Resources\Customer\WalletTransactionResource;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Customer Wallet Controller.
 */
class CustomerWalletController extends Controller
{
    /**
     * Display a listing of the customer's wallets.
     */
    public function index()
    {
        $user = Auth::user();
        $wallets = Wallet::where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->get();

        return WalletResource::collection($wallets);
    }

    /**
     * Store a newly linked wallet.
     */
    public function store(LinkWalletRequest $request, LinkWalletAction $action)
    {
        $data = $request->validated();
        $wallet = $action->execute($data['provider'], $data['account_number']);

        return new WalletResource($wallet);
    }

    /**
     * Display the specified wallet.
     */
    public function show(Wallet $wallet)
    {
        // Ensure the wallet belongs to the authenticated user
        if ($wallet->user_id !== Auth::id()) {
            abort(403);
        }

        return new WalletResource($wallet);
    }

    /**
     * Add funds to the specified wallet.
     */
    public function addFunds(Wallet $wallet, ProcessWalletTransactionRequest $request, ProcessWalletTransactionAction $action)
    {
        // Ensure the wallet belongs to the authenticated user
        if ($wallet->user_id !== Auth::id()) {
            abort(403);
        }

        $data = $request->validated();
        $data['type'] = 'deposit';

        $transaction = $action->execute($wallet, $data);

        return new WalletTransactionResource($transaction);
    }

    /**
     * Withdraw funds from the specified wallet.
     */
    public function withdraw(Wallet $wallet, ProcessWalletTransactionRequest $request, ProcessWalletTransactionAction $action)
    {
        // Ensure the wallet belongs to the authenticated user
        if ($wallet->user_id !== Auth::id()) {
            abort(403);
        }

        $data = $request->validated();
        $data['type'] = 'withdrawal';

        $transaction = $action->execute($wallet, $data);

        return new WalletTransactionResource($transaction);
    }

    /**
     * Get the transaction history for the specified wallet.
     */
    public function transactions(Wallet $wallet)
    {
        // Ensure the wallet belongs to the authenticated user
        if ($wallet->user_id !== Auth::id()) {
            abort(403);
        }

        $transactions = $wallet->transactions()
            ->whereNull('deleted_at')
            ->latest()
            ->get();

        return WalletTransactionResource::collection($transactions);
    }
}