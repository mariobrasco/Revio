<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'review_claim_id',
        'expert_id',
        'annotation',
        'comment',
        'problem_identification',
        'improvement_suggestion',
        'sandbox_fork_link',
        'review_status',
        'submit_date',
        'validated_date',
        'revision_note',
    ];

    protected function casts(): array
    {
        return [
            'submit_date' => 'datetime',
            'validated_date' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(ReviewClaim::class, 'review_claim_id');
    }

    public function expert(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expert_id');
    }

    // Quality Depth Scoring (matches prototype ds() & dl() logic)
    public function depthScore(): int
    {
        $fields = [
            $this->annotation,
            $this->comment,
            $this->problem_identification,
            $this->improvement_suggestion,
        ];

        $filledCount = collect($fields)->filter(fn ($v) => trim((string) $v) !== '')->count();
        $totalChars = mb_strlen(implode('', array_map(fn ($v) => (string) $v, $fields)));

        return min(100, ($filledCount * 15) + min(40, (int) round($totalChars / 12)));
    }

    public function depthLabel(): string
    {
        $score = $this->depthScore();
        if ($score < 50) {
            return 'Ringkas';
        }
        if ($score < 75) {
            return 'Cukup detail';
        }

        return 'Mendalam';
    }

    public function problemCount(): int
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) $this->problem_identification);

        return collect($lines)->filter(fn ($line) => trim($line) !== '')->count();
    }
}
