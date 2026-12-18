<?php

namespace App\Models;

use App\Enums\AssignmentType;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'question', 'type', 'grade_assignment', 'show_answer', 'answer', 'course_id', 'schedule_start', 'schedule_end', 'due_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'type' => AssignmentType::class,
            'grade_assignment' => 'boolean',
            'show_answer' => 'boolean',
            'schedule_start' => 'datetime',
            'schedule_end' => 'datetime',
            'due_at' => 'datetime',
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

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function batchAssessments(): MorphMany
    {
        return $this->morphMany(BatchAssessment::class, 'assessable');
    }

    public function getQuestionHtmlAttribute(): string
    {
        return Markdown::render($this->question);
    }

    public function getAnswerHtmlAttribute(): string
    {
        return Markdown::render($this->answer);
    }

    public function isOpen(): bool
    {
        $now = now();

        return (! $this->schedule_start || $now->gte($this->schedule_start))
            && (! $this->schedule_end || $now->lte($this->schedule_end));
    }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && now()->gt($this->due_at);
    }

    public function needsFile(): bool
    {
        return in_array($this->type, [AssignmentType::Document, AssignmentType::Pdf, AssignmentType::Image], true);
    }

    /** Accepted upload mime extensions for file-based types. */
    public function acceptedExtensions(): array
    {
        return match ($this->type) {
            AssignmentType::Pdf => ['pdf'],
            AssignmentType::Image => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            AssignmentType::Document => ['pdf', 'doc', 'docx', 'odt', 'txt', 'ppt', 'pptx', 'xls', 'xlsx', 'zip'],
            default => [],
        };
    }

    public function isEditableBy(User $user): bool
    {
        return $user->isModerator() || $this->created_by === $user->id || ($this->course && $this->course->isInstructor($user));
    }
}
