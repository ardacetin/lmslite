<?php

namespace App\Models;

use App\Enums\QuizSubmissionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizSubmission extends Model
{
    protected $fillable = ['quiz_id', 'user_id', 'course_id', 'started_at', 'submitted_at', 'score', 'score_out_of', 'percentage', 'passed', 'status'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'float',
            'score_out_of' => 'float',
            'percentage' => 'float',
            'passed' => 'boolean',
            'status' => QuizSubmissionStatus::class,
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

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class)->orderBy('id');
    }
}
