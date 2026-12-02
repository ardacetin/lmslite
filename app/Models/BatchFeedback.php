<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchFeedback extends Model
{
    protected $table = 'batch_feedback';

    protected $fillable = ['batch_id', 'user_id', 'content_rating', 'instructor_rating', 'value_rating', 'feedback'];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
