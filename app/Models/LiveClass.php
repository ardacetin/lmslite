<?php

namespace App\Models;

use App\Enums\LiveClassProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveClass extends Model
{
    protected $fillable = ['batch_id', 'title', 'description', 'host_id', 'provider', 'join_url', 'start_url', 'starts_at', 'duration', 'timezone', 'recording_url'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'provider' => LiveClassProvider::class, 'duration' => 'integer'];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function endsAt()
    {
        return $this->starts_at->copy()->addMinutes($this->duration);
    }

    public function isUpcoming(): bool
    {
        return now()->lt($this->endsAt());
    }

    public function isLive(): bool
    {
        return now()->between($this->starts_at->copy()->subMinutes(10), $this->endsAt());
    }
}
