<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class BatchAssessment extends Model
{
    protected $fillable = ['batch_id', 'assessable_type', 'assessable_id'];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function assessable(): MorphTo
    {
        return $this->morphTo();
    }
}
