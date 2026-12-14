<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * UC-09: Mengakses Portofolio Talenta (FR-09, FR-13)
 */
class TalentController extends Controller
{
    public const MONTHLY_SUBSCRIPTION_PRICE = 150000;

    public function index(Request $request): View
    {
        $company = $request->user();
        $hasActiveSubscription = $company->checkSubscription();

        $talents = collect();
        $skillFilter = $request->query('skill', 'all');
        $search = trim((string) $request->query('q', ''));

        if ($hasActiveSubscription) {
            $query = User::query()
                ->where('role', 'Expert')
                ->where('account_status', 'Active')
                ->orderByRaw('CASE WHEN subscription_expiry IS NOT NULL AND subscription_expiry > ? THEN 0 ELSE 1 END', [now()])
                ->orderByDesc('reputation_score');

            if (in_array($skillFilter, User::SKILLS, true)) {
                $query->whereJsonContains('skills', $skillFilter);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('portfolio_headline', 'like', "%{$search}%");
                });
            }

            $talents = $query->get();
        }

        return view('company.talent.index', [
            'company' => $company,
            'hasActiveSubscription' => $hasActiveSubscription,
            'talents' => $talents,
            'categories' => User::SKILLS,
            'skillFilter' => $skillFilter,
            'search' => $search,
            'subscriptionPrice' => self::MONTHLY_SUBSCRIPTION_PRICE,
        ]);
    }

    public function subscribe(Request $request, PaymentService $paymentService): RedirectResponse
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:QRIS,Virtual Account,E-Wallet'],
            'simulate_fail' => ['nullable', 'boolean'],
        ]);

        $company = $request->user();

        $transaction = $paymentService->processTransaction(
            user: $company,
            type: 'Langganan Bulanan',
            amount: self::MONTHLY_SUBSCRIPTION_PRICE,
            paymentMethod: $validated['payment_method'],
            durationDays: 30,
            simulateFailure: $request->boolean('simulate_fail'),
            notes: 'Langganan Akses Portofolio Talenta (30 Hari)'
        );

        if ($transaction->transaction_status !== 'Success') {
            return back()->with('toast_err', 'Pembayaran langganan gagal atau ditolak. Akses portofolio tetap dikunci.');
        }

        $company->activateSubscription(30);

        return back()->with('toast_ok', 'Langganan bulanan aktif selama 30 hari! Seluruh portofolio talenta kini terbuka.');
    }
}
