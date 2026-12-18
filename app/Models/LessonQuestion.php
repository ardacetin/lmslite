<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A learner's (or the course team's) question under a lesson, with one level of replies. */
class LessonQuestion extends Model
{
    /** Longest question or reply, in characters. */
    public const MAX_LENGTH = 5000;

    protected $fillable = ['course_id', 'lesson_id', 'user_id', 'body', 'from_team', 'resolved_at'];

    protected function casts(): array
    {
        return ['from_team' => 'boolean', 'resolved_at' => 'datetime'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(LessonQuestionReply::class)->oldest()->oldest('id');
    }

    /** Adds `answered`: whether the course team has replied. */
    public function scopeWithAnswered(Builder $query): Builder
    {
        return $query->withExists(['replies as answered' => fn ($q) => $q->where('from_team', true)]);
    }

    /** Open questions the course team has not replied to yet. */
    public function scopeUnanswered(Builder $query): Builder
    {
        return $query->whereNull('resolved_at')->whereDoesntHave('replies', fn ($q) => $q->where('from_team', true));
    }

    /** The thread on the lesson page. */
    public function url(): string
    {
        return route('lessons.show', [$this->course, $this->lesson]).'#question-'.$this->id;
    }
}
