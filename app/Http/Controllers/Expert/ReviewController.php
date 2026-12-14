<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ReviewClaim;
use App\Models\ReviewResult;
use App\Services\EscrowService;
use App\Services\PaymentService;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * UC-05 (Mengirim Hasil Review), UC-16 (Sengketa), Expert::withdrawBalance()
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $expert = $request->user();

        $claims = ReviewClaim::with(['project.developer', 'project.reviewResult'])
            ->where('expert_id', $expert->id)
            ->latest()
            ->get();

        $stats = [
            'balance' => (float) $expert->balance,
            'reputation' => (int) $expert->reputation_score,
            'pending_claims' => $claims->where('claim_status', 'Pending')->count(),
            'validated_reviews' => ReviewResult::where('expert_id', $expert->id)
                ->where('review_status', 'Validated')
                ->count(),
        ];

        return view('expert.claims.index', compact('claims', 'stats'));
    }

    public function storeOrUpdate(Request $request, Project $project, ReviewService $reviewService): RedirectResponse
    {
        $action = $request->input('action', 'submit'); // 'draft' or 'submit'
        $isFinal = $action === 'submit';

        $rules = [
            'annotation' => ['nullable', 'string', 'max:5000'],
            'sandbox_fork_link' => ['nullable', 'url', 'max:255'],
            'comment' => [$isFinal ? 'required' : 'nullable', 'string', 'max:5000'],
            'problem_identification' => [$isFinal ? 'required' : 'nullable', 'string', 'max:5000'],
            'improvement_suggestion' => [$isFinal ? 'required' : 'nullable', 'string', 'max:5000'],
        ];

        $validated = $request->validate($rules, [
            'comment.required' => 'Komentar umum wajib diisi sebelum mengirim review',
            'problem_identification.required' => 'Identifikasi masalah wajib diisi sebelum mengirim review',
            'improvement_suggestion.required' => 'Saran perbaikan wajib diisi sebelum mengirim review',
            'sandbox_fork_link.url' => 'Tautan fork sandbox harus diawali http(s)://',
        ]);

        try {
            $reviewService->saveOrSubmitReview($project, $request->user(), $validated, $isFinal);

            return back()->with(
                'toast_ok',
                $isFinal
                    ? 'Hasil review berhasil dikirim ke Developer untuk divalidasi.'
                    : 'Draf review berhasil disimpan.'
            );
        } catch (Throwable $e) {
            return back()->withInput()->with('toast_err', $e->getMessage());
        }
    }

    public function raiseDispute(Request $request, Project $project, EscrowService $escrowService): RedirectResponse
    {
        if ($project->expert_id !== $request->user()->id) {
            abort(403);
        }

        try {
            $escrowService->markDisputed($project, $request->user());

            return back()->with('toast_ok', 'Sengketa diajukan. Admin akan meninjau bukti review dan mencairkan keputusan.');
        } catch (Throwable $e) {
            return back()->with('toast_err', $e->getMessage());
        }
    }

    public function withdraw(Request $request, PaymentService $paymentService): RedirectResponse
    {
        $expert = $request->user();

        $amount = \Illuminate\Support\Facades\DB::transaction(function () use ($expert, $paymentService) {
            $lockedExpert = \App\Models\User::whereKey($expert->id)->lockForUpdate()->firstOrFail();
            $currentBalance = (float) $lockedExpert->balance;

            if ($currentBalance <= 0) {
                return 0.0;
            }

            $paymentService->processTransaction(
                user: $lockedExpert,
                type: 'Penarikan Saldo',
                amount: $currentBalance,
                paymentMethod: 'Bank Transfer',
                notes: 'Penarikan saldo bounty Expert ke rekening terdaftar'
            );

            $lockedExpert->debitBalance($currentBalance);

            return $currentBalance;
        });

        if ($amount <= 0) {
            return back()->with('toast_err', 'Saldo Anda saat ini Rp 0.');
        }

        return back()->with('toast_ok', 'Penarikan saldo Rp '.number_format($amount, 0, ',', '.').' berhasil diproses.');
    }
}
