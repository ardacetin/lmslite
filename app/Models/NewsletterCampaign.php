<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsletterCampaign extends Model
{
    public const DRAFT = 'draft';

    public const SCHEDULED = 'scheduled';

    public const SENDING = 'sending';

    public const SENT = 'sent';

    public const CANCELLED = 'cancelled';

    protected $fillable = ['subject', 'body', 'status', 'course_id', 'created_by', 'scheduled_at', 'started_at', 'finished_at', 'recipients_count', 'sent_count', 'failed_count'];

    protected $attributes = ['status' => self::DRAFT, 'recipients_count' => 0, 'sent_count' => 0, 'failed_count' => 0];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(NewsletterDelivery::class, 'campaign_id');
    }

    /** Campaigns the sender still has work for: sending now, or scheduled and due. */
    public function scopeActive(Builder $query): void
    {
        $query->where(fn ($q) => $q->where('status', self::SENDING)
            ->orWhere(fn ($q) => $q->where('status', self::SCHEDULED)->where('scheduled_at', '<=', now())));
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [self::DRAFT, self::SCHEDULED], true);
    }

    public function progress(): int
    {
        return $this->recipients_count > 0 ? (int) floor(($this->sent_count + $this->failed_count) / $this->recipients_count * 100) : 0;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::DRAFT => __('Draft'),
            self::SCHEDULED => __('Scheduled'),
            self::SENDING => __('Sending'),
            self::SENT => __('Sent'),
            default => __('Cancelled'),
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::SCHEDULED => 'blue',
            self::SENDING => 'yellow',
            self::SENT => 'green',
            default => 'neutral',
        };
    }
}
