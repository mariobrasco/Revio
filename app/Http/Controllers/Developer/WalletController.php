<?php

namespace App\Http\Controllers\Developer;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Class Diagram: Developer::topUpBalance() (UC-12 Alternative Flow, FR-13)
 */
class WalletController extends Controller
{
    public function topUp(Request $request, PaymentService $paymentService): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:10000'],
            'payment_method' => ['required', 'in:QRIS,Virtual Account,E-Wallet'],
            'simulate_fail' => ['nullable', 'boolean'],
        ], [
            'amount.required' => 'Nominal top-up wajib diisi',
            'amount.min' => 'Nominal top-up minimal Rp 10.000',
        ]);

        $amount = round((float) $validated['amount'], 2);
        $user = $request->user();

        $transaction = $paymentService->processTransaction(
            user: $user,
            type: 'Top-Up',
            amount: $amount,
            paymentMethod: $validated['payment_method'],
            simulateFailure: $request->boolean('simulate_fail'),
            notes: 'Top-up saldo akun Developer'
        );

        if ($transaction->transaction_status !== 'Success') {
            return back()->with('toast_err', 'Pembayaran top-up gagal atau ditolak.');
        }

        $user->creditBalance($amount);

        return back()->with('toast_ok', 'Top-up saldo berhasil: Rp '.number_format($amount, 0, ',', '.'));
    }
}
