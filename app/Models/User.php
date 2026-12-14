<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['Developer', 'Expert', 'Perusahaan', 'Admin'];
    public const SKILLS = ['HTML/CSS', 'JavaScript', 'Python', 'Algoritma'];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'account_status',
        'balance',
        'reputation_score',
        'skills',
        'portfolio_headline',
        'portfolio_bio',
        'portfolio_link',
        'contact_email',
        'contact_phone',
        'portfolio_public',
        'hidden_review_ids',
        'portfolio_file',
        'portfolio_upload_date',
        'subscription_expiry',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'balance' => 'decimal:2',
            'skills' => 'array',
            'hidden_review_ids' => 'array',
            'portfolio_public' => 'boolean',
            'portfolio_upload_date' => 'datetime',
            'subscription_expiry' => 'datetime',
        ];
    }

    // Relationships
    public function developedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'developer_id');
    }

    public function assignedProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'expert_id');
    }

    public function reviewClaims(): HasMany
    {
        return $this->hasMany(ReviewClaim::class, 'expert_id');
    }

    public function reviewResults(): HasMany
    {
        return $this->hasMany(ReviewResult::class, 'expert_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'user_id');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    // Domain Operations (Class Diagram: User, Developer, Expert, Company)
    public function isActive(): bool
    {
        return $this->account_status === 'Active';
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function checkSubscription(): bool
    {
        return $this->subscription_expiry !== null && $this->subscription_expiry->isFuture();
    }

    public function activateSubscription(int $days = 30): void
    {
        $base = $this->checkSubscription() ? $this->subscription_expiry : now();
        $this->subscription_expiry = $base->copy()->addDays($days);
        $this->save();
    }

    public function hasSufficientBalance(float $amount): bool
    {
        return (float) $this->balance >= $amount;
    }

    public function debitBalance(float $amount): void
    {
        $this->balance = max(0, (float) $this->balance - $amount);
        $this->save();
    }

    public function creditBalance(float $amount): void
    {
        $this->balance = (float) $this->balance + $amount;
        $this->save();
    }

    public function updateReputation(int $points = 10): void
    {
        $this->reputation_score = (int) $this->reputation_score + $points;
        $this->save();
    }

    public function getValidatedReviews(bool $includeHidden = false)
    {
        $query = $this->reviewResults()
            ->with('project')
            ->where('review_status', 'Validated')
            ->latest('validated_date');

        if (! $includeHidden && ! empty($this->hidden_review_ids)) {
            $query->whereNotIn('id', $this->hidden_review_ids);
        }

        return $query->get();
    }

    public function getAverageDepthScore(): int
    {
        $reviews = $this->getValidatedReviews(false);
        if ($reviews->isEmpty()) {
            return 0;
        }

        return (int) round($reviews->avg(fn (ReviewResult $r) => $r->depthScore()));
    }

    public function getTotalProblemsIdentified(): int
    {
        return $this->getValidatedReviews(false)
            ->sum(fn (ReviewResult $r) => $r->problemCount());
    }

    public function scopeActiveExperts(Builder $query): Builder
    {
        return $query->where('role', 'Expert')
            ->where('account_status', 'Active')
            ->orderByDesc('reputation_score');
    }
}
