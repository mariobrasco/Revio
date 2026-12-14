<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Component: Escrow & Bounty Management (IEscrow, IEscrowAdmin)
 * Covers: UC-12 (Lock Bounty), UC-07 (2.5% Commission), UC-14 (Release Bounty), UC-16 (Escrow & Disputes)
 */
class EscrowService
{
    public function __construct(
        protected PaymentService $paymentService,
        protected ReputationService $reputationService,
        protected NotificationService $notificationService,
    ) {}

    /**
     * UC-01 & UC-12: Lock Developer bounty funds in escrow upon project upload.
     */
    public function lockBounty(User $developer, array $projectData, bool $simulateGatewayError = false): Project
    {
        $bounty = round((float) $projectData['bounty_amount'], 2);

        if (! $developer->hasSufficientBalance($bounty)) {
            throw new RuntimeException('Saldo tidak mencukupi untuk mengunci dana bounty.');
        }

        if ($simulateGatewayError) {
            throw new RuntimeException('Gagal mengunggah proyek. Koneksi gerbang pembayaran terputus, dana tidak dikunci.');
        }

        return DB::transaction(function () use ($developer, $projectData, $bounty) {
            $lockedDeveloper = User::whereKey($developer->id)->lockForUpdate()->firstOrFail();

            if (! $lockedDeveloper->hasSufficientBalance($bounty)) {
                throw new RuntimeException('Saldo tidak mencukupi untuk mengunci dana bounty.');
            }

            $lockedDeveloper->debitBalance($bounty);

            $project = Project::create([
                'developer_id' => $lockedDeveloper->id,
                'title' => $projectData['title'],
                'repository_link' => $projectData['repository_link'],
                'sandbox_link' => $projectData['sandbox_link'],
                'skill_category' => $projectData['skill_category'],
                'bounty_amount' => $bounty,
                'project_status' => 'Open',
                'bounty_status' => 'Locked',
                'locked_date' => now(),
                'preview_images' => $projectData['preview_images'] ?? [],
            ]);

            $this->paymentService->processTransaction(
                user: $lockedDeveloper,
                type: 'Kunci Bounty',
                amount: $bounty,
                paymentMethod: 'Escrow System',
                projectId: $project->id,
                notes: "Escrow terkunci untuk proyek \"{$project->title}\""
            );

            return $project;
        });
    }

    /**
     * UC-07 & UC-14: Deduct 2.5% commission and release net bounty to Expert.
     */
    public function releaseBounty(Project $project, bool $simulateGatewayError = false): Project
    {
        if ($project->bounty_status === 'Released' || $project->bounty_status === 'Refunded') {
            throw new RuntimeException('Dana proyek ini sudah diproses sebelumnya.');
        }

        if ($simulateGatewayError) {
            throw new RuntimeException('Sistem pembayaran mengalami gangguan internal. Pencairan tertunda, dana tetap aman di escrow.');
        }

        return DB::transaction(function () use ($project) {
            $lockedProject = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();

            if ($lockedProject->bounty_status === 'Released' || $lockedProject->bounty_status === 'Refunded') {
                throw new RuntimeException('Dana proyek ini sudah diproses sebelumnya.');
            }

            $commission = $lockedProject->calculateCommission();
            $netAmount = $lockedProject->netBountyAmount();
            $expert = User::whereKey($lockedProject->expert_id)->lockForUpdate()->firstOrFail();

            $expert->creditBalance($netAmount);

            $lockedProject->commission_amount = $commission;
            $lockedProject->bounty_status = 'Released';
            $lockedProject->project_status = 'Completed';
            $lockedProject->released_date = now();
            $lockedProject->save();

            $this->paymentService->processTransaction(
                user: $expert,
                type: 'Pencairan Bounty',
                amount: $netAmount,
                paymentMethod: 'Escrow System',
                projectId: $lockedProject->id,
                notes: "Pencairan bounty \"{$lockedProject->title}\" (Komisi platform: Rp ".number_format($commission, 0, ',', '.').')'
            );

            $this->reputationService->updateReputation($expert, 10);

            $this->notificationService->notify(
                $expert->id,
                "Bounty \"{$lockedProject->title}\" cair Rp ".number_format($netAmount, 0, ',', '.').' (komisi 2,5% dipotong). Reputasi +10!',
                route('expert.claims.index')
            );

            return $lockedProject;
        });
    }

    /**
     * UC-16: Mark project bounty as Disputed pending Admin investigation.
     */
    public function markDisputed(Project $project, User $initiator): Project
    {
        if ($project->bounty_status !== 'Locked') {
            throw new RuntimeException('Hanya dana berstatus Locked yang dapat disengketakan.');
        }

        $project->bounty_status = 'Disputed';
        $project->save();

        $otherPartyId = $initiator->id === $project->developer_id
            ? $project->expert_id
            : $project->developer_id;

        if ($otherPartyId) {
            $this->notificationService->notify(
                $otherPartyId,
                "Sengketa diajukan untuk proyek \"{$project->title}\". Dana ditahan sementara oleh Admin."
            );
        }

        $this->notificationService->notifyAdmins(
            "Sengketa baru membutuhkan investigasi: \"{$project->title}\".",
            route('admin.escrow.index')
        );

        return $project;
    }

    /**
     * UC-16 & SM-02: Admin resolves dispute by either Releasing to Expert or Refunding to Developer.
     */
    public function resolveDispute(Project $project, User $admin, string $decision, ?string $note = null): Project
    {
        if ($project->bounty_status !== 'Disputed') {
            throw new RuntimeException('Proyek ini tidak berada dalam status sengketa.');
        }

        if ($decision === 'Release') {
            return DB::transaction(function () use ($project, $admin, $note) {
                $project->resolution_decision = 'Release';
                $project->resolved_by = $admin->id;
                $project->resolved_date = now();
                $project->resolution_note = $note ?: 'Keputusan Admin: hasil review valid, dana dicairkan ke Expert.';
                $project->save();

                if ($project->reviewResult) {
                    $project->reviewResult->update([
                        'review_status' => 'Validated',
                        'validated_date' => now(),
                    ]);
                }

                $released = $this->releaseBounty($project);

                $this->notificationService->notify(
                    $project->developer_id,
                    "Sengketa \"{$project->title}\" diselesaikan Admin: dana dicairkan ke Expert.",
                    route('developer.projects.index')
                );

                return $released;
            });
        }

        if ($decision === 'Refund') {
            return DB::transaction(function () use ($project, $admin, $note) {
                $lockedProject = Project::whereKey($project->id)->lockForUpdate()->firstOrFail();
                $developer = User::whereKey($lockedProject->developer_id)->lockForUpdate()->firstOrFail();
                $refundAmount = (float) $lockedProject->bounty_amount;

                $developer->creditBalance($refundAmount);

                $lockedProject->bounty_status = 'Refunded';
                $lockedProject->project_status = 'Completed';
                $lockedProject->resolution_decision = 'Refund';
                $lockedProject->resolved_by = $admin->id;
                $lockedProject->resolved_date = now();
                $lockedProject->resolution_note = $note ?: 'Keputusan Admin: dana bounty dikembalikan penuh ke Developer.';
                $lockedProject->save();

                $this->paymentService->processTransaction(
                    user: $developer,
                    type: 'Pengembalian Dana',
                    amount: $refundAmount,
                    paymentMethod: 'Escrow System',
                    projectId: $lockedProject->id,
                    notes: "Pengembalian dana sengketa proyek \"{$lockedProject->title}\""
                );

                $this->notificationService->notify(
                    $developer->id,
                    "Sengketa \"{$lockedProject->title}\" diselesaikan Admin: dana Rp ".number_format($refundAmount, 0, ',', '.').' dikembalikan ke saldo Anda.',
                    route('developer.projects.index')
                );

                if ($lockedProject->expert_id) {
                    $this->notificationService->notify(
                        $lockedProject->expert_id,
                        "Sengketa \"{$lockedProject->title}\" diselesaikan Admin: dana dikembalikan ke Developer.",
                        route('expert.claims.index')
                    );
                }

                return $lockedProject;
            });
        }

        throw new RuntimeException('Keputusan sengketa tidak valid.');
    }
}
