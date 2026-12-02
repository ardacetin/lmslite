<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Certificate extends Model
{
    use HasFactory;

    protected $fillable = ['uuid', 'user_id', 'course_id', 'batch_id', 'evaluator_id', 'issued_by', 'issue_date', 'expiry_date', 'template', 'published'];

    protected function casts(): array
    {
        return ['issue_date' => 'date', 'expiry_date' => 'date', 'published' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Certificate $certificate) {
            $certificate->uuid ??= (string) Str::uuid();
            $certificate->issue_date ??= now()->toDateString();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function title(): string
    {
        return $this->course?->title ?? $this->batch?->title ?? __('Certificate');
    }

    public function isExpired(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    public function isValid(): bool
    {
        return $this->published && ! $this->isExpired();
    }
}
