<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    use HasFactory;

    protected $fillable = ['question', 'type', 'marks', 'created_by'];

    protected function casts(): array
    {
        return ['type' => QuestionType::class, 'marks' => 'integer'];
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position');
    }

    public function quizzes(): BelongsToMany
    {
        return $this->belongsToMany(Quiz::class, 'quiz_question')->withPivot(['marks', 'position']);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getQuestionHtmlAttribute(): string
    {
        return Markdown::render($this->question);
    }

    public function hasChoices(): bool
    {
        return in_array($this->type, [QuestionType::Single, QuestionType::Multiple], true);
    }
}
