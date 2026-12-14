<?php

namespace App\Http\Controllers\Developer;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * UC-08: Menggunakan Visibilitas Premium (FR-08, FR-13)
 */
class PremiumController extends Controller
{
    public const PACKAGES = [
        7 => ['days' => 7, 'price' => 25000, 'label' => 'Paket Boost 7 Hari'],
        30 => ['days' => 30, 'price' => 80000, 'label' => 'Paket Spotlight 30 Hari'],
    ];

    public function index(Request $request): View
    {
        $projects = Project::where('developer_id', $request->user()->id)
            ->latest()
            ->get();

        return view('developer.premium.index', [
            'projects' => $projects,
            'packages' => self::PACKAGES,
        ]);
    }

    public function purchase(Request $request, Project $project, PaymentService $paymentService): RedirectResponse
    {
        if ($project->developer_id !== $request->user()->id) {
            abort(403);
        }

        $validated = $request->validate([
            'days' => ['required', 'in:7,30'],
            'payment_method' => ['required', 'in:QRIS,Virtual Account,E-Wallet'],
            'simulate_fail' => ['nullable', 'boolean'],
        ]);

        $pkg = self::PACKAGES[(int) $validated['days']];

        $transaction = $paymentService->processTransaction(
            user: $request->user(),
            type: 'Visibilitas Premium',
            amount: $pkg['price'],
            paymentMethod: $validated['payment_method'],
            projectId: $project->id,
            durationDays: $pkg['days'],
            simulateFailure: $request->boolean('simulate_fail'),
            notes: "{$pkg['label']} untuk proyek \"{$project->title}\""
        );

        if ($transaction->transaction_status !== 'Success') {
            return back()->with('toast_err', 'Pembayaran gagal atau ditolak. Visibilitas premium tidak diaktifkan.');
        }

        $project->activatePremium($pkg['days']);

        return back()->with('toast_ok', "Visibilitas premium aktif selama {$pkg['days']} hari! Proyek disematkan di posisi teratas.");
    }
}
