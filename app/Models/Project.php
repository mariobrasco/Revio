<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Project extends Model
{
    use HasFactory;

    public const COMMISSION_RATE = 0.025; // FR-07: 2.5% platform commission

    public const STATUSES = ['Open', 'In Review', 'Pending Validation', 'Completed'];
    public const BOUNTY_STATUSES = ['Locked', 'Released', 'Refunded', 'Disputed'];

    protected $fillable = [
        'developer_id',
        'expert_id',
        'title',
        'repository_link',
        'sandbox_link',
        'skill_category',
        'bounty_amount',
        'project_status',
        'bounty_status',
        'premium_expiry',
        'locked_date',
        'released_date',
        'commission_amount',
        'preview_images',
        'resolution_decision',
        'resolved_by',
        'resolved_date',
        'resolution_note',
    ];

    protected function casts(): array
    {
        return [
            'bounty_amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'premium_expiry' => 'datetime',
            'locked_date' => 'datetime',
            'released_date' => 'datetime',
            'resolved_date' => 'datetime',
            'preview_images' => 'array',
        ];
    }

    // Relationships
    public function developer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'developer_id');
    }

    public function expert(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expert_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(ReviewClaim::class, 'project_id');
    }

    public function pendingClaims(): HasMany
    {
        return $this->hasMany(ReviewClaim::class, 'project_id')
            ->where('claim_status', 'Pending');
    }

    public function reviewResult(): HasOne
    {
        return $this->hasOne(ReviewResult::class, 'project_id')->latestOfMany();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'project_id');
    }

    // Domain Operations (Class Diagram: Project)
    public function isPremiumActive(): bool
    {
        return $this->premium_expiry !== null && $this->premium_expiry->isFuture();
    }

    public function checkProjectSource(): bool
    {
        return filter_var($this->repository_link, FILTER_VALIDATE_URL) !== false
            && filter_var($this->sandbox_link, FILTER_VALIDATE_URL) !== false;
    }

    public function calculateCommission(): float
    {
        return round((float) $this->bounty_amount * self::COMMISSION_RATE, 2);
    }

    public function netBountyAmount(): float
    {
        return round((float) $this->bounty_amount - $this->calculateCommission(), 2);
    }

    public function activatePremium(int $days): void
    {
        $base = $this->isPremiumActive() ? $this->premium_expiry : now();
        $this->premium_expiry = $base->copy()->addDays($days);
        $this->save();
    }

    public function pipelineStep(): int
    {
        return match ($this->project_status) {
            'Open' => 0,
            'In Review', 'Pending Validation' => 1,
            'Completed' => 2,
            default => 0,
        };
    }

    public function pipelineLabel(): string
    {
        return match ($this->project_status) {
            'Open' => 'Input · menunggu Expert',
            'In Review' => 'Review · Expert menulis',
            'Pending Validation' => 'Review · menunggu validasi',
            'Completed' => 'Output · selesai',
            default => $this->project_status,
        };
    }
}
