<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class NewsletterSubscriber extends Model
{
    public const PENDING = 'pending';

    public const SUBSCRIBED = 'subscribed';

    public const UNSUBSCRIBED = 'unsubscribed';

    public const STATUSES = [self::PENDING, self::SUBSCRIBED, self::UNSUBSCRIBED];

    protected $fillable = ['email', 'name', 'user_id', 'status', 'token', 'source', 'confirmed_at', 'unsubscribed_at'];

    protected $hidden = ['token'];

    protected $attributes = ['status' => self::PENDING];

    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime', 'unsubscribed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $subscriber) {
            $subscriber->email = self::normalize($subscriber->email);
            $subscriber->token ??= Str::random(48);
        });
    }

    public static function normalize(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeSubscribed(Builder $query): void
    {
        $query->where('status', self::SUBSCRIBED);
    }

    public function isSubscribed(): bool
    {
        return $this->status === self::SUBSCRIBED;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::SUBSCRIBED => __('Subscribed'),
            self::PENDING => __('Awaiting confirmation'),
            default => __('Unsubscribed'),
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            self::SUBSCRIBED => 'green',
            self::PENDING => 'yellow',
            default => 'neutral',
        };
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            'form' => __('Website form'),
            'signup' => __('Sign up'),
            'profile' => __('Account settings'),
            'admin' => __('Added by an administrator'),
            default => '—',
        };
    }
}
