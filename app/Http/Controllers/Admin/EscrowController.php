<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Transaction;
use App\Services\EscrowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * UC-16: Mengelola Mekanisme Escrow (FR-14, SM-02)
 */
class EscrowController extends Controller
{
    public function index(Request $request): View
    {
        $bountyFilter = $request->query('bs', 'Semua');

        $allProjects = Project::with(['developer', 'expert', 'resolver'])
            ->latest()
            ->get();

        $projects = $bountyFilter === 'Semua'
            ? $allProjects
            : $allProjects->where('bounty_status', $bountyFilter);

        $stats = [
            'held' => (float) $allProjects->whereIn('bounty_status', ['Locked', 'Disputed'])->sum('bounty_amount'),
            'released' => (float) $allProjects->where('bounty_status', 'Released')->sum('bounty_amount'),
            'commission' => (float) $allProjects->sum('commission_amount'),
            'disputed' => $allProjects->where('bounty_status', 'Disputed')->count(),
        ];

        $transactions = Transaction::with(['user', 'project'])
            ->latest()
            ->take(30)
            ->get();

        return view('admin.escrow.index', compact('projects', 'stats', 'bountyFilter', 'transactions'));
    }

    public function resolveDispute(Request $request, Project $project, EscrowService $escrowService): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:Release,Refund'],
            'resolution_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $escrowService->resolveDispute(
                $project,
                $request->user(),
                $validated['decision'],
                $validated['resolution_note'] ?? null
            );

            return back()->with('toast_ok', 'Sengketa berhasil diselesaikan dan dicatat pada audit log escrow.');
        } catch (Throwable $e) {
            return back()->with('toast_err', $e->getMessage());
        }
    }
}
