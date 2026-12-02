<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class BatchTimetable extends Model
{
    protected $table = 'batch_timetable';

    protected $fillable = ['batch_id', 'reference_type', 'reference_id', 'title', 'date', 'start_time', 'end_time', 'milestone'];

    protected function casts(): array
    {
        return ['date' => 'date', 'milestone' => 'boolean'];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function displayTitle(): string
    {
        return $this->title ?: ($this->reference?->title ?? '—');
    }

    public function typeLabel(): string
    {
        return match ($this->reference_type) {
            'lesson' => __('Lesson'),
            'quiz' => __('Quiz'),
            'assignment' => __('Assignment'),
            'live_class' => __('Live Class'),
            default => __('Event'),
        };
    }
}
