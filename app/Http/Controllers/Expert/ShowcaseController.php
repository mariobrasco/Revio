<?php

namespace App\Http\Controllers\Expert;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ReviewClaim;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * UC-02 (Melihat Showcase Proyek), UC-13 (Menyaring Proyek), UC-03 (Mengklaim Review Proyek)
 */
class ShowcaseController extends Controller
{
    public function index(Request $request): View
    {
        $expert = $request->user();
        $expertSkills = $expert->skills ?? [];

        $filter = $request->query('flt', 'all');
        $search = trim((string) $request->query('q', ''));
        $sort = $request->query('srt', 'new');

        $query = Project::with(['developer', 'claims'])
            ->where('project_status', 'Open')
            ->whereDoesntHave('claims', function ($q) use ($expert) {
                $q->where('expert_id', $expert->id)
                    ->where('claim_status', 'Rejected');
            });

        // UC-13: Filter by Expert's own skills or selected skill category
        if ($filter === 'mine' && ! empty($expertSkills)) {
            $query->whereIn('skill_category', $expertSkills);
        } elseif (in_array($filter, User::SKILLS, true)) {
            $query->where('skill_category', $filter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('skill_category', 'like', "%{$search}%")
                    ->orWhereHas('developer', fn ($dq) => $dq->where('name', 'like', "%{$search}%"));
            });
        }

        // FR-08: Premium projects always pinned at the top of showcase
        $query->orderByRaw('CASE WHEN premium_expiry IS NOT NULL AND premium_expiry > ? THEN 0 ELSE 1 END', [now()]);

        match ($sort) {
            'bounty' => $query->orderByDesc('bounty_amount'),
            'old' => $query->oldest(),
            default => $query->latest(),
        };

        $projects = $query->paginate(9)->withQueryString();

        $myClaimsByProject = ReviewClaim::where('expert_id', $expert->id)
            ->get()
            ->keyBy('project_id');

        return view('expert.showcase.index', [
            'projects' => $projects,
            'categories' => User::SKILLS,
            'expertSkills' => $expertSkills,
            'filter' => $filter,
            'search' => $search,
            'sort' => $sort,
            'myClaimsByProject' => $myClaimsByProject,
        ]);
    }

    public function claim(Request $request, Project $project, ReviewService $reviewService): RedirectResponse
    {
        $validated = $request->validate([
            'pitch_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $reviewService->submitClaim($project, $request->user(), $validated['pitch_note'] ?? null);

            return back()->with('toast_ok', 'Klaim review berhasil diajukan, menunggu persetujuan Developer.');
        } catch (Throwable $e) {
            return back()->with('toast_err', $e->getMessage());
        }
    }

    public function cancelClaim(Request $request, ReviewClaim $claim, NotificationService $notificationService): RedirectResponse
    {
        $expert = $request->user();
        if ($claim->expert_id !== $expert->id) {
            abort(403);
        }

        if ($claim->claim_status !== 'Pending') {
            return back()->with('toast_err', 'Klaim sudah diproses oleh Developer dan tidak dapat dibatalkan.');
        }

        $project = $claim->project;
        $claim->delete();

        $notificationService->notify(
            $project->developer_id,
            "{$expert->name} membatalkan pengajuan klaim untuk proyek \"{$project->title}\"."
        );

        return back()->with('toast_ok', 'Pengajuan klaim berhasil dibatalkan.');
    }
}
