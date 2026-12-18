<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonQuestionReply extends Model
{
    protected $fillable = ['lesson_question_id', 'user_id', 'body', 'from_team'];

    protected function casts(): array
    {
        return ['from_team' => 'boolean'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(LessonQuestion::class, 'lesson_question_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
