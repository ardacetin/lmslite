<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PackageAttempt extends Model
{
    protected $fillable = ['content_package_id', 'user_id', 'status', 'score', 'cmi', 'total_seconds', 'sessions', 'completed_at'];

    protected function casts(): array
    {
        return ['cmi' => 'array', 'score' => 'float', 'completed_at' => 'datetime', 'total_seconds' => 'integer', 'sessions' => 'integer'];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(ContentPackage::class, 'content_package_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, ['completed', 'passed'], true);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'completed' => __('Completed'),
            'passed' => __('Passed'),
            'failed' => __('Failed'),
            'incomplete' => __('In progress'),
            default => __('Not started'),
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'completed', 'passed' => 'green',
            'failed' => 'red',
            'incomplete' => 'orange',
            default => 'neutral',
        };
    }

    public function timeSpent(): string
    {
        $s = $this->total_seconds;

        return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60) : sprintf('%d:%02d', intdiv($s, 60), $s % 60);
    }
}
