<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluatorUnavailability extends Model
{
    protected $fillable = ['user_id', 'from', 'to'];

    protected function casts(): array
    {
        return ['from' => 'date', 'to' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
