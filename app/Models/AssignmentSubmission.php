<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentSubmission extends Model
{
    protected $fillable = ['assignment_id', 'user_id', 'lesson_id', 'answer', 'attachment_path', 'attachment_name', 'url', 'status', 'evaluator_id', 'comments', 'graded_at'];

    protected function casts(): array
    {
        return ['status' => AssignmentStatus::class, 'graded_at' => 'datetime'];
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

    public function getAnswerHtmlAttribute(): string
    {
        return Markdown::render($this->answer);
    }
}
