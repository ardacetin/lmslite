<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Quiz extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'course_id', 'max_attempts', 'show_answers', 'show_submission_history', 'passing_percentage',
        'duration_minutes', 'shuffle_questions', 'limit_questions_to', 'negative_marking', 'marks_to_cut',
        'schedule_start', 'schedule_end', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'show_answers' => 'boolean',
            'show_submission_history' => 'boolean',
            'shuffle_questions' => 'boolean',
            'negative_marking' => 'boolean',
            'marks_to_cut' => 'float',
            'schedule_start' => 'datetime',
            'schedule_end' => 'datetime',
            'max_attempts' => 'integer',
            'passing_percentage' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions(): BelongsToMany
    {
        return $this->belongsToMany(Question::class, 'quiz_question')->withPivot(['id', 'marks', 'position'])->orderByPivot('position');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(QuizSubmission::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function attemptGrants(): HasMany
    {
        return $this->hasMany(QuizAttemptGrant::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    public function batchAssessments(): MorphMany
    {
        return $this->morphMany(BatchAssessment::class, 'assessable');
    }

    public function totalMarks(): float
    {
        return (float) $this->questions()->sum('quiz_question.marks');
    }

    public function isOpen(): bool
    {
        $now = now();

        return (! $this->schedule_start || $now->gte($this->schedule_start))
            && (! $this->schedule_end || $now->lte($this->schedule_end));
    }

    public function grantFor(User $user): ?QuizAttemptGrant
    {
        return $this->attemptGrants()->where('user_id', $user->id)->first();
    }

    /** Attempts that count against the limit: submissions made since the instructor last reset them. */
    public function attemptsBy(User $user, ?QuizAttemptGrant $grant = null): int
    {
        $grant ??= $this->grantFor($user);

        return max(0, $this->submissions()->where('user_id', $user->id)->count() - ($grant?->forgiven_attempts ?? 0));
    }

    /** The learner's attempt limit including extra attempts; 0 means unlimited. */
    public function allowedAttempts(User $user, ?QuizAttemptGrant $grant = null): int
    {
        if ($this->max_attempts === 0) {
            return 0;
        }
        $grant ??= $this->grantFor($user);

        return $this->max_attempts + ($grant?->extra_attempts ?? 0);
    }

    public function canAttempt(User $user): bool
    {
        if (! $this->isOpen()) {
            return false;
        }
        $grant = $this->grantFor($user);
        $allowed = $this->allowedAttempts($user, $grant);

        return $allowed === 0 || $this->attemptsBy($user, $grant) < $allowed;
    }

    public function isEditableBy(User $user): bool
    {
        return $user->isModerator() || $this->created_by === $user->id || ($this->course && $this->course->isInstructor($user));
    }
}
