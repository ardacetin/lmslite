<?php

namespace App\Models;

use App\Enums\BadgeTrigger;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Badge extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'image', 'icon', 'color', 'description', 'trigger', 'threshold', 'grant_only_once', 'enabled'];

    protected function casts(): array
    {
        return ['trigger' => BadgeTrigger::class, 'grant_only_once' => 'boolean', 'enabled' => 'boolean', 'threshold' => 'integer'];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(BadgeAssignment::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
