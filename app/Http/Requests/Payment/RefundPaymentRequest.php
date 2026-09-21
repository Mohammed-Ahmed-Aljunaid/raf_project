<?php

declare(strict_types=1);

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Refund payment request.
 */
class RefundPaymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        // Only admins or the user who made the payment can refund it
        $user = $this->user();
        return $user !== null && ($user->hasRole('admin') || $this->userCanRefundPayment());
    }

    /**
     * Determine if the user can refund the payment (owner or admin).
     *
     * @return bool
     */
    protected function userCanRefundPayment(): bool
    {
        $paymentId = $this->input('payment_id');
        if (!$paymentId) {
            return false;
        }

        // Check if the payment exists and belongs to the user
        $payment = \App\Models\Payment::find($paymentId);

        return $payment !== null && $payment->user_id === $this->user()->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payment_id' => ['required', 'integer', 'exists:payments,id'],
            'amount' => ['sometimes', 'numeric', 'min:0.01', 'max:'.$this->getPaymentAmount()], // Can't refund more than the payment amount
            'reason' => ['sometimes', 'string', 'max:500'],
            // For wallet refunds, we might need to specify the wallet
            'wallet_id' => ['sometimes', 'integer', 'exists:wallets,id'],
        ];
    }

    /**
     * Get the amount of the payment being refunded (for validation).
     *
     * @return float|null
     */
    protected function getPaymentAmount(): ?float
    {
        $paymentId = $this->input('payment_id');
        if (!$paymentId) {
            return null;
        }

        $payment = \App\Models\Payment::find($paymentId);

        return $payment ? $payment->amount : null;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Trim string fields
        if ($this->has('reason')) {
            $this->merge(['reason' => trim($this->input('reason'))]);
        }

        // Ensure numeric fields are properly typed
        if ($this->has('amount')) {
            $this->merge(['amount' => floatval($this->input('amount'))]);
        }
        if ($this->has('wallet_id')) {
            $this->merge(['wallet_id' => intval($this->input('wallet_id'))]);
        }
    }
}