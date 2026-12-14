<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ReviewClaim;
use App\Models\ReviewResult;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Components: Review Claim & Approval (IReviewClaim) + Review Management & Validation (IReviewManagement)
 * Covers: UC-03, UC-04, UC-05, UC-06
 */
class ReviewService
{
    public function __construct(
        protected EscrowService $escrowService,
        protected NotificationService $notificationService,
    ) {}

    /**
     * UC-03 & SM-03: Expert submits a claim on an Open project.
     */
    public function submitClaim(Project $project, User $expert, ?string $pitchNote = null): ReviewClaim
    {
        if ($project->project_status !== 'Open') {
            throw new RuntimeException('Proyek sudah disetujui untuk Expert lain atau tidak lagi terbuka.');
        }

        $existing = ReviewClaim::where('project_id', $project->id)
            ->where('expert_id', $expert->id)
            ->first();

        if ($existing) {
            throw new RuntimeException('Anda sudah mengajukan klaim pada proyek ini.');
        }

        $claim = ReviewClaim::create([
            'project_id' => $project->id,
            'expert_id' => $expert->id,
            'claim_status' => 'Pending',
            'pitch_note' => $pitchNote,
        ]);

        $this->notificationService->notify(
            $project->developer_id,
            "{$expert->name} mengajukan klaim review untuk \"{$project->title}\".",
            route('developer.projects.index')
        );

        return $claim;
    }

    /**
     * UC-04 & SM-03: Developer approves one Expert claim and auto-rejects competing claims.
     */
    public function approveClaim(ReviewClaim $claim, User $developer): Project
    {
        $project = $claim->project;

        if ($project->developer_id !== $developer->id) {
            throw new RuntimeException('Anda tidak memiliki akses menyetujui klaim proyek ini.');
        }

        if ($project->project_status !== 'Open') {
            throw new RuntimeException('Proyek ini sudah memiliki Expert yang disetujui.');
        }

        return DB::transaction(function () use ($claim, $project) {
            // Approve chosen claim
            $claim->claim_status = 'Approved';
            $claim->save();

            // Auto-reject all other pending claims on the same project (SM-03 Rule 3)
            $rejectedClaims = ReviewClaim::where('project_id', $project->id)
                ->where('id', '!=', $claim->id)
                ->where('claim_status', 'Pending')
                ->get();

            foreach ($rejectedClaims as $other) {
                $other->claim_status = 'Rejected';
                $other->save();

                $this->notificationService->notify(
                    $other->expert_id,
                    "Klaim Anda untuk proyek \"{$project->title}\" tidak dipilih oleh Developer.",
                    route('expert.claims.index')
                );
            }

            // Transition Project SM-01: Open -> In Review
            $project->project_status = 'In Review';
            $project->expert_id = $claim->expert_id;
            $project->save();

            $this->notificationService->notify(
                $claim->expert_id,
                "Klaim Anda untuk \"{$project->title}\" disetujui! Anda kini dapat mengakses repository & menulis review.",
                route('expert.claims.index')
            );

            return $project;
        });
    }

    /**
     * UC-05 & SM-04: Expert saves draft or submits completed review.
     */
    public function saveOrSubmitReview(Project $project, User $expert, array $data, bool $submitFinal = true): ReviewResult
    {
        if ($project->expert_id !== $expert->id) {
            throw new RuntimeException('Anda tidak berhak menulis review pada proyek ini.');
        }

        if (! $project->checkProjectSource()) {
            throw new RuntimeException('Sumber proyek (repository atau cloud sandbox) tidak dapat dibuka.');
        }

        return DB::transaction(function () use ($project, $expert, $data, $submitFinal) {
            $claim = ReviewClaim::where('project_id', $project->id)
                ->where('expert_id', $expert->id)
                ->where('claim_status', 'Approved')
                ->first();

            $review = ReviewResult::firstOrNew([
                'project_id' => $project->id,
                'expert_id' => $expert->id,
            ]);

            $review->review_claim_id = $claim?->id;
            $review->annotation = $data['annotation'] ?? null;
            $review->comment = $data['comment'] ?? null;
            $review->problem_identification = $data['problem_identification'] ?? null;
            $review->improvement_suggestion = $data['improvement_suggestion'] ?? null;
            $review->sandbox_fork_link = $data['sandbox_fork_link'] ?? null;

            if ($submitFinal) {
                $review->review_status = 'Submitted';
                $review->submit_date = now();
                $review->save();

                // SM-01: In Review -> Pending Validation
                $project->project_status = 'Pending Validation';
                $project->save();

                $this->notificationService->notify(
                    $project->developer_id,
                    "Hasil review untuk \"{$project->title}\" telah dikirim oleh {$expert->name}. Silakan lakukan validasi.",
                    route('developer.projects.index')
                );
            } else {
                if ($review->review_status !== 'Needs Revision') {
                    $review->review_status = 'Draft';
                }
                $review->save();
            }

            return $review;
        });
    }

    /**
     * UC-06 & UC-14: Developer validates review -> triggers bounty release & reputation update.
     */
    public function validateReview(Project $project, User $developer, bool $simulateGatewayError = false): Project
    {
        if ($project->developer_id !== $developer->id) {
            throw new RuntimeException('Anda tidak berhak memvalidasi proyek ini.');
        }

        if ($project->project_status !== 'Pending Validation' || ! $project->reviewResult) {
            throw new RuntimeException('Belum ada hasil review yang siap divalidasi.');
        }

        if ($project->bounty_status === 'Disputed') {
            throw new RuntimeException('Proyek sedang dalam status sengketa dan menunggu keputusan Admin.');
        }

        return DB::transaction(function () use ($project, $simulateGatewayError) {
            $review = $project->reviewResult;
            $review->review_status = 'Validated';
            $review->validated_date = now();
            $review->save();

            return $this->escrowService->releaseBounty($project, $simulateGatewayError);
        });
    }

    /**
     * UC-06 Alternative Flow & SM-04: Developer requests revision from Expert.
     */
    public function requestRevision(Project $project, User $developer, ?string $revisionNote = null): ReviewResult
    {
        if ($project->developer_id !== $developer->id) {
            throw new RuntimeException('Anda tidak berhak meminta revisi pada proyek ini.');
        }

        $review = $project->reviewResult;
        if (! $review) {
            throw new RuntimeException('Hasil review tidak ditemukan.');
        }

        return DB::transaction(function () use ($project, $review, $revisionNote) {
            $note = trim((string) $revisionNote) ?: 'Mohon lengkapi detail analisis dan saran perbaikan.';

            $review->review_status = 'Needs Revision';
            $review->revision_note = $note;
            $review->save();

            // SM-01: Pending Validation -> In Review
            $project->project_status = 'In Review';
            $project->save();

            $this->notificationService->notify(
                $project->expert_id,
                "Review \"{$project->title}\" memerlukan revisi: {$note}",
                route('expert.claims.index')
            );

            return $review;
        });
    }
}
