<?php

namespace App\Http\Controllers\Developer;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ReviewClaim;
use App\Models\User;
use App\Services\EscrowService;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = $request->query('status', 'Semua');

        $allProjects = Project::with([
            'expert',
            'pendingClaims.expert.reviewResults',
            'reviewResult',
        ])
            ->where('developer_id', $user->id)
            ->latest()
            ->get();

        $projects = $statusFilter === 'Semua'
            ? $allProjects
            : $allProjects->where('project_status', $statusFilter);

        $stats = [
            'balance' => (float) $user->balance,
            'locked' => (float) $allProjects->whereIn('bounty_status', ['Locked', 'Disputed'])->sum('bounty_amount'),
            'pending_validation' => $allProjects->where('project_status', 'Pending Validation')->count(),
            'completed' => $allProjects->where('project_status', 'Completed')->count(),
        ];

        return view('developer.projects.index', compact('projects', 'allProjects', 'stats', 'statusFilter'));
    }

    public function create(Request $request): View
    {
        return view('developer.projects.create', [
            'categories' => User::SKILLS,
            'balance' => (float) $request->user()->balance,
        ]);
    }

    /**
     * UC-01 & UC-12: Upload project and lock bounty in escrow.
     */
    public function store(Request $request, EscrowService $escrowService): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'repository_link' => ['required', 'url', 'max:255'],
            'sandbox_link' => ['required', 'url', 'max:255'],
            'skill_category' => ['required', Rule::in(User::SKILLS)],
            'bounty_amount' => ['required', 'numeric', 'min:10000'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'max:2048'],
            'simulate_error' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Judul proyek wajib diisi',
            'repository_link.required' => 'Tautan repository wajib diisi',
            'repository_link.url' => 'Tautan repository harus diawali http(s)://',
            'sandbox_link.required' => 'Tautan cloud sandbox wajib diisi',
            'sandbox_link.url' => 'Tautan sandbox harus diawali http(s)://',
            'bounty_amount.required' => 'Nominal bounty wajib diisi',
            'bounty_amount.min' => 'Nominal bounty minimal Rp 10.000',
        ]);

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $imagePaths[] = $image->store('projects', 'public');
            }
        }
        $validated['preview_images'] = $imagePaths;

        try {
            $escrowService->lockBounty(
                $request->user(),
                $validated,
                $request->boolean('simulate_error')
            );

            return redirect()->route('developer.projects.index')
                ->with('toast_ok', 'Proyek berhasil diunggah. Dana bounty terkunci aman di escrow.');
        } catch (Throwable $e) {
            return back()->withInput()->with('toast_err', $e->getMessage());
        }
    }

    /**
     * UC-02 / Marketplace browse for Developer
     */
    public function browse(Request $request): View
    {
        $query = Project::with('developer');

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('skill_category', 'like', "%{$search}%")
                    ->orWhereHas('developer', fn ($dq) => $dq->where('name', 'like', "%{$search}%"));
            });
        }

        $category = $request->query('cat', 'all');
        if (in_array($category, User::SKILLS, true)) {
            $query->where('skill_category', $category);
        }

        $sort = $request->query('sort', 'new');
        // Premium projects pinned first (FR-08)
        $query->orderByRaw('CASE WHEN premium_expiry IS NOT NULL AND premium_expiry > ? THEN 0 ELSE 1 END', [now()]);

        match ($sort) {
            'bounty' => $query->orderByDesc('bounty_amount'),
            'old' => $query->oldest(),
            default => $query->latest(),
        };

        $projects = $query->paginate(9)->withQueryString();

        return view('developer.projects.browse', [
            'projects' => $projects,
            'categories' => User::SKILLS,
            'category' => $category,
            'sort' => $sort,
            'search' => $search,
        ]);
    }

    /**
     * UC-04: Developer approves Expert claim
     */
    public function approveClaim(Request $request, ReviewClaim $claim, ReviewService $reviewService): RedirectResponse
    {
        try {
            $reviewService->approveClaim($claim, $request->user());

            return back()->with('toast_ok', 'Expert disetujui dan mendapatkan akses ke proyek.');
        } catch (Throwable $e) {
            return back()->with('toast_err', $e->getMessage());
        }
    }

    /**
     * UC-06 & UC-14: Developer validates review and triggers bounty release
     */
    public function validateReview(Request $request, Project $project, ReviewService $reviewService): RedirectResponse
    {
        try {
            $reviewService->validateReview(
                $project,
                $request->user(),
                $request->boolean('simulate_error')
            );

            return back()->with('toast_ok', 'Review divalidasi, dana bounty cair ke Expert (dipotong komisi 2,5%), dan reputasi Expert naik.');
        } catch (Throwable $e) {
            return back()->with('toast_err', $e->getMessage());
        }
    }

    /**
     * UC-06 Alternative Flow: Developer requests review revision
     */
    public function requestRevision(Request $request, Project $project, ReviewService $reviewService): RedirectResponse
    {
        try {
            $reviewService->requestRevision($project, $request->user(), $request->input('revision_note'));

            return back()->with('toast_ok', 'Permintaan revisi dikirim ke Expert.');
        } catch (Throwable $e) {
            return back()->with('toast_err', $e->getMessage());
        }
    }

    /**
     * UC-16 Alternative Flow: Developer raises dispute
     */
    public function raiseDispute(Request $request, Project $project, EscrowService $escrowService): RedirectResponse
    {
        if ($project->developer_id !== $request->user()->id) {
            abort(403);
        }

        try {
            $escrowService->markDisputed($project, $request->user());

            return back()->with('toast_ok', 'Sengketa diajukan. Dana bounty ditahan sampai Admin memutuskan.');
        } catch (Throwable $e) {
            return back()->with('toast_err', $e->getMessage());
        }
    }
}
