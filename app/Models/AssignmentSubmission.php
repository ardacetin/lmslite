<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentSubmission extends Model
{
    protected $fillable = ['assignment_id', 'user_id', 'lesson_id', 'answer', 'attachment_path', 'attachment_name', 'url', 'status', 'evaluator_id', 'comments', 'graded_at', 'submitted_at'];

    protected function casts(): array
    {
        return ['status' => AssignmentStatus::class, 'graded_at' => 'datetime', 'submitted_at' => 'datetime'];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    /** Handed in after the assignment's due date. Late work is still accepted, only flagged. */
    public function isLate(): bool
    {
        $due = $this->assignment?->due_at;
        $submitted = $this->submitted_at ?? $this->created_at;

        return $due !== null && $submitted !== null && $submitted->gt($due);
    }

    public function getAnswerHtmlAttribute(): string
    {
        return Markdown::render($this->answer);
    }
}
