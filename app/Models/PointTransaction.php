<?php

namespace App\Models;

use App\Services\PointsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PointTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'course_id', 'points', 'reason', 'subject_type', 'subject_id', 'created_at'];

    protected function casts(): array
    {
        return ['points' => 'integer', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** The lesson, quiz, assignment or course the points were earned for. */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function label(): string
    {
        return PointsService::label($this->reason);
    }
}
