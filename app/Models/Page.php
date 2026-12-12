<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * A page the admin writes (About us, Contact…), served at /{slug} and optionally linked from the menus.
 */
class Page extends Model
{
    use HasSlug;

    public const MENUS = ['none', 'header', 'footer', 'both'];

    protected $fillable = ['title', 'slug', 'body', 'meta_description', 'published', 'menu', 'menu_label', 'position'];

    protected $attributes = ['published' => true, 'menu' => 'none', 'position' => 0];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'position' => 'integer'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true);
    }

    /** Published pages linked from the given menu ("header" or "footer"), in menu order. */
    public static function inMenu(string $menu): Collection
    {
        return static::query()->published()->whereIn('menu', [$menu, 'both'])
            ->orderBy('position')->orderBy('title')->get(['id', 'title', 'slug', 'menu', 'menu_label', 'position']);
    }

    public function menuTitle(): string
    {
        return $this->menu_label ?: $this->title;
    }

    public function inHeader(): bool
    {
        return in_array($this->menu, ['header', 'both'], true);
    }

    public function inFooter(): bool
    {
        return in_array($this->menu, ['footer', 'both'], true);
    }

    public function url(): string
    {
        return route('pages.show', $this);
    }

    public function getBodyHtmlAttribute(): string
    {
        return Markdown::render($this->body);
    }

    /** The meta description, or the first words of the text when none was written. */
    public function description(int $limit = 160): string
    {
        return $this->meta_description
            ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($this->body_html))), $limit);
    }

    /** Slugs a page cannot take because another part of the site already answers at that address. */
    public static function reservedSlugs(): array
    {
        return once(function () {
            $reserved = ['privacy', 'terms', 'storage', 'build', 'up', 'api', 'admin', 'livewire'];
            foreach (Route::getRoutes() as $route) {
                $first = explode('/', trim($route->uri(), '/'))[0];
                if ($first !== '' && ! str_contains($first, '{')) {
                    $reserved[] = $first;
                }
            }

            return array_values(array_unique(array_map(fn ($s) => Str::before($s, '.'), $reserved)));
        });
    }

    /** Never hand out a reserved slug, even when it comes from the title. */
    public function generateUniqueSlug(?string $source): string
    {
        $base = Str::limit(Str::slug((string) $source) ?: Str::lower(Str::random(8)), 80, '');
        $slug = in_array($base, static::reservedSlugs(), true) ? $base.'-page' : $base;
        $root = $slug;
        $i = 2;
        while (static::query()->where('slug', $slug)->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))->exists()) {
            $slug = $root.'-'.$i++;
        }

        return $slug;
    }
}
