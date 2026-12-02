<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Generates a unique `slug` from `$slugSource` (default: title) on create.
 */
trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::creating(function ($model) {
            if (blank($model->slug)) {
                $model->slug = $model->generateUniqueSlug($model->{$model->slugSourceAttribute()});
            }
        });
    }

    public function slugSourceAttribute(): string
    {
        return property_exists($this, 'slugSource') ? $this->slugSource : 'title';
    }

    /** Extra where-constraints for slug uniqueness (e.g. scope to parent). */
    protected function slugScope($query)
    {
        return $query;
    }

    public function generateUniqueSlug(?string $source): string
    {
        $base = Str::slug((string) $source) ?: Str::lower(Str::random(8));
        $base = Str::limit($base, 80, '');
        $slug = $base;
        $i = 2;
        while ($this->slugScope(static::query()->where('slug', $slug))->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
