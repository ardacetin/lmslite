<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizAttemptGrant extends Model
{
    protected $fillable = ['quiz_id', 'user_id', 'extra_attempts', 'forgiven_attempts'];

    protected function casts(): array
    {
        return ['extra_attempts' => 'integer', 'forgiven_attempts' => 'integer'];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
