<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;

/**
 * Component: Payment & Transaction Management (IPayment - FR-13, SM-05)
 */
class PaymentService
{
    public function processTransaction(
        User $user,
        string $type,
        float $amount,
        string $paymentMethod = 'QRIS',
        ?int $projectId = null,
        ?int $durationDays = null,
        bool $simulateFailure = false,
        ?string $notes = null
    ): Transaction {
        // SM-05: Initial -> Pending
        $transaction = Transaction::create([
            'user_id' => $user->id,
            'project_id' => $projectId,
            'transaction_type' => $type,
            'amount' => $amount,
            'payment_method' => $paymentMethod,
            'transaction_status' => 'Pending',
            'duration_days' => $durationDays,
            'notes' => $notes,
        ]);

        // SM-05: Pending -> Success | Failed
        return $this->verifyTransaction($transaction, $simulateFailure);
    }

    public function verifyTransaction(Transaction $transaction, bool $simulateFailure = false): Transaction
    {
        $transaction->transaction_status = $simulateFailure ? 'Failed' : 'Success';
        $transaction->save();

        return $transaction;
    }
}
