<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAnswer extends Model
{
    public $timestamps = false;

    protected $fillable = ['quiz_submission_id', 'question_id', 'answer', 'is_correct', 'marks', 'marks_awarded', 'feedback'];

    protected function casts(): array
    {
        return ['answer' => 'array', 'is_correct' => 'boolean', 'marks' => 'float', 'marks_awarded' => 'float'];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(QuizSubmission::class, 'quiz_submission_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
