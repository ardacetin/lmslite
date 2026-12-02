<?php

namespace App\Models;

use App\Enums\HomeBlockType;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class HomeBlock extends Model
{
    public const BACKGROUNDS = ['default', 'muted', 'accent'];

    protected $fillable = ['type', 'eyebrow', 'title', 'subtitle', 'body', 'image', 'image_position', 'button_label', 'button_url', 'items', 'item_limit', 'background', 'position', 'is_active'];

    protected function casts(): array
    {
        return [
            'type' => HomeBlockType::class,
            'items' => 'array',
            'is_active' => 'boolean',
            'position' => 'integer',
            'item_limit' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('position')->orderBy('id');
    }

    public function getBodyHtmlAttribute(): string
    {
        return Markdown::render($this->body);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return str_starts_with($this->image, 'http') ? $this->image : Storage::disk('public')->url($this->image);
    }

    public function limit(int $default = 6): int
    {
        return max(1, min(12, $this->item_limit ?: $default));
    }
}
