<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttempt extends Model
{
    /** Seconds after the deadline in which a submit still counts (slow connections, auto-submit). */
    public const GRACE_SECONDS = 90;

    protected $fillable = ['quiz_id', 'user_id', 'question_ids', 'started_at', 'expires_at', 'quiz_submission_id'];

    protected function casts(): array
    {
        return [
            'question_ids' => 'array',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(QuizSubmission::class, 'quiz_submission_id');
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('quiz_submission_id');
    }

    /** Seconds left on the clock, or null when the quiz has no time limit. */
    public function remainingSeconds(): ?int
    {
        return $this->expires_at ? max(0, (int) ceil(now()->diffInSeconds($this->expires_at, false))) : null;
    }

    /** True once the time limit and its grace period have both run out. */
    public function isLate(): bool
    {
        return $this->expires_at !== null && now()->gt($this->expires_at->copy()->addSeconds(self::GRACE_SECONDS));
    }
}
