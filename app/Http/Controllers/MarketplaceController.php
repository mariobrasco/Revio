<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ReviewClaim;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function home(): View
    {
        $experts = User::query()
            ->where('role', 'Expert')
            ->where('account_status', 'Active')
            ->where('portfolio_public', true)
            ->withCount([
                'reviewResults as validated_reviews_count' => fn ($q) => $q->where('review_status', 'Validated'),
            ])
            ->orderByRaw('CASE WHEN subscription_expiry IS NOT NULL AND subscription_expiry > ? THEN 0 ELSE 1 END', [now()])
            ->orderByDesc('reputation_score')
            ->take(4)
            ->get();

        $bounties = Project::query()
            ->with('developer')
            ->withCount('pendingClaims')
            ->where('project_status', 'Open')
            ->where('bounty_status', 'Locked')
            ->orderByRaw('CASE WHEN premium_expiry IS NOT NULL AND premium_expiry > ? THEN 0 ELSE 1 END', [now()])
            ->latest()
            ->take(4)
            ->get();

        $featuredBounty = $bounties->first();

        $categoryCounts = Project::query()
            ->where('project_status', 'Open')
            ->where('bounty_status', 'Locked')
            ->selectRaw('skill_category, COUNT(*) as total')
            ->groupBy('skill_category')
            ->pluck('total', 'skill_category');

        $platformStats = [
            'open_bounties' => Project::where('project_status', 'Open')->where('bounty_status', 'Locked')->count(),
            'active_experts' => User::where('role', 'Expert')->where('account_status', 'Active')->count(),
            'locked_escrow' => (float) Project::whereIn('bounty_status', ['Locked', 'Disputed'])->sum('bounty_amount'),
        ];

        return view('marketplace.home', [
            'experts' => $experts,
            'bounties' => $bounties,
            'featuredBounty' => $featuredBounty,
            'categories' => User::SKILLS,
            'categoryCounts' => $categoryCounts,
            'platformStats' => $platformStats,
        ]);
    }

    public function browse(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $category = $request->query('cat', 'all');
        $type = $request->query('type', 'all'); // 'all' | 'bounties' | 'experts'
        $sort = $request->query('sort', 'terbaru'); // 'terbaru' | 'bounty' | 'reputasi'
        $onlyPremium = $request->boolean('premium');

        if (! in_array($type, ['all', 'bounties', 'experts'], true)) {
            $type = 'all';
        }

        if (! in_array($sort, ['terbaru', 'bounty', 'reputasi'], true)) {
            $sort = 'terbaru';
        }

        $bounties = collect();
        $experts = collect();

        if ($type === 'all' || $type === 'bounties') {
            $bountyQuery = Project::query()
                ->with('developer')
                ->withCount('pendingClaims')
                ->where('project_status', 'Open')
                ->where('bounty_status', 'Locked');

            if (in_array($category, User::SKILLS, true)) {
                $bountyQuery->where('skill_category', $category);
            }

            if ($onlyPremium) {
                $bountyQuery->whereNotNull('premium_expiry')->where('premium_expiry', '>', now());
            }

            if ($search !== '') {
                $bountyQuery->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('skill_category', 'like', "%{$search}%")
                        ->orWhereHas('developer', fn ($dq) => $dq->where('name', 'like', "%{$search}%"));
                });
            }

            $bountyQuery->orderByRaw('CASE WHEN premium_expiry IS NOT NULL AND premium_expiry > ? THEN 0 ELSE 1 END', [now()]);

            if ($sort === 'bounty') {
                $bountyQuery->orderByDesc('bounty_amount');
            } else {
                $bountyQuery->latest();
            }

            $bounties = $type === 'bounties'
                ? $bountyQuery->paginate(12)->withQueryString()
                : $bountyQuery->take(8)->get();
        }

        if (($type === 'all' || $type === 'experts') && ! $onlyPremium) {
            $expertQuery = User::query()
                ->where('role', 'Expert')
                ->where('account_status', 'Active')
                ->where('portfolio_public', true)
                ->withCount([
                    'reviewResults as validated_reviews_count' => fn ($q) => $q->where('review_status', 'Validated'),
                ]);

            if (in_array($category, User::SKILLS, true)) {
                $expertQuery->whereJsonContains('skills', $category);
            }

            if ($search !== '') {
                $expertQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('portfolio_headline', 'like', "%{$search}%")
                        ->orWhere('portfolio_bio', 'like', "%{$search}%")
                        ->orWhereJsonContains('skills', $search);
                });
            }

            $expertQuery->orderByRaw('CASE WHEN subscription_expiry IS NOT NULL AND subscription_expiry > ? THEN 0 ELSE 1 END', [now()]);

            if ($sort === 'reputasi') {
                $expertQuery->orderByDesc('reputation_score');
            } elseif ($sort === 'terbaru') {
                $expertQuery->latest();
            } else {
                $expertQuery->orderByDesc('reputation_score');
            }

            $experts = $type === 'experts'
                ? $expertQuery->paginate(12)->withQueryString()
                : $expertQuery->take(8)->get();
        }

        return view('marketplace.browse', [
            'search' => $search,
            'category' => $category,
            'type' => $type,
            'sort' => $sort,
            'onlyPremium' => $onlyPremium,
            'categories' => User::SKILLS,
            'bounties' => $bounties,
            'experts' => $experts,
        ]);
    }

    public function showBounty(Request $request, Project $project): View
    {
        $project->load(['developer', 'expert', 'pendingClaims.expert', 'reviewResult']);
        $viewer = $request->user();

        $myClaim = null;
        if ($viewer && $viewer->role === 'Expert') {
            $myClaim = ReviewClaim::where('project_id', $project->id)
                ->where('expert_id', $viewer->id)
                ->first();
        }

        $canSeeSourceLinks = $viewer && (
            $viewer->id === $project->developer_id
            || $viewer->id === $project->expert_id
            || $viewer->role === 'Admin'
        );

        $relatedBounties = Project::query()
            ->with('developer')
            ->withCount('pendingClaims')
            ->where('id', '!=', $project->id)
            ->where('project_status', 'Open')
            ->where('bounty_status', 'Locked')
            ->where('skill_category', $project->skill_category)
            ->latest()
            ->take(4)
            ->get();

        return view('marketplace.bounty-show', [
            'project' => $project,
            'myClaim' => $myClaim,
            'canSeeSourceLinks' => $canSeeSourceLinks,
            'relatedBounties' => $relatedBounties,
        ]);
    }

    public function showExpert(Request $request, User $user): View
    {
        if ($user->role !== 'Expert' || $user->account_status !== 'Active') {
            abort(404);
        }

        $viewer = $request->user();
        $isOwner = $viewer && $viewer->id === $user->id;
        $isAdmin = $viewer && $viewer->role === 'Admin';

        if (! $user->portfolio_public && ! $isOwner && ! $isAdmin) {
            abort(403, 'Expert ini menyembunyikan portofolionya dari publik.');
        }

        $reviews = $user->getValidatedReviews(false);

        // UC-09: Contact info & downloadable CV PDF require owner, Admin, Developer with claim/project, or subscribed Perusahaan
        $canViewPrivateContact = false;
        if ($isOwner || $isAdmin) {
            $canViewPrivateContact = true;
        } elseif ($viewer && $viewer->role === 'Perusahaan' && $viewer->checkSubscription()) {
            $canViewPrivateContact = true;
        } elseif ($viewer && $viewer->role === 'Developer') {
            $canViewPrivateContact = Project::where('developer_id', $viewer->id)
                ->where(function ($q) use ($user) {
                    $q->where('expert_id', $user->id)
                        ->orWhereHas('claims', fn ($cq) => $cq->where('expert_id', $user->id));
                })
                ->exists();
        }

        return view('marketplace.expert-show', [
            'expert' => $user,
            'reviews' => $reviews,
            'canViewPrivateContact' => $canViewPrivateContact,
            'avgDepthScore' => $user->getAverageDepthScore(),
            'totalProblems' => $user->getTotalProblemsIdentified(),
        ]);
    }

    public function terms(): View
    {
        return view('marketplace.legal', ['page' => 'terms']);
    }

    public function privacy(): View
    {
        return view('marketplace.legal', ['page' => 'privacy']);
    }
}
