<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Support\Headings;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A page the admin writes (About us, Contact…), served at /{path} and optionally linked from the menus.
 * Works like a WordPress page: parent pages, drafts and scheduling, visibility, templates,
 * a featured image, SEO fields, revisions and a trash.
 */
class Page extends Model
{
    use HasSlug, SoftDeletes;

    public const MENUS = ['none', 'header', 'footer', 'both'];

    public const VISIBILITIES = ['public', 'members', 'password'];

    public const TEMPLATES = ['default', 'wide', 'sidebar', 'blank'];

    /** How many revisions are kept per page. */
    public const REVISIONS = 30;

    protected $fillable = [
        'parent_id', 'title', 'slug', 'body', 'meta_description', 'seo_title', 'noindex', 'published', 'published_at',
        'visibility', 'template', 'featured_image', 'menu', 'menu_label', 'position',
    ];

    protected $hidden = ['password'];

    protected $attributes = ['published' => true, 'menu' => 'none', 'position' => 0, 'visibility' => 'public', 'template' => 'default', 'noindex' => false];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'published_at' => 'datetime', 'noindex' => 'boolean', 'position' => 'integer', 'password' => 'hashed'];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            $page->body = RichText::sanitize($page->body) ?: null;
            if ($page->published && ! $page->published_at) {
                $page->published_at = now();
            }
            if ($page->visibility !== 'password') {
                $page->password = null;
            }
        });

        // The path is the chain of slugs from the top page down; children follow when a page moves or is renamed.
        static::saving(function (Page $page) {
            if (blank($page->slug)) {
                $page->slug = $page->generateUniqueSlug($page->title);
            }
            $page->path = $page->buildPath();
        });
        static::saved(function (Page $page) {
            if ($page->wasChanged('path')) {
                $page->children()->withTrashed()->get()->each->save();
            }
        });
    }

    /* ----------------------------------------------------------------- Relations */

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Page::class, 'parent_id')->orderBy('position')->orderBy('title');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PageRevision::class)->latest('id');
    }

    /* ----------------------------------------------------------------- Status */

    /** Published and not scheduled for later. */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('published', true)->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function isLive(): bool
    {
        return $this->published && ! $this->trashed() && (! $this->published_at || $this->published_at->lte(now()));
    }

    public function isScheduled(): bool
    {
        return $this->published && $this->published_at?->isFuture();
    }

    /** trash, draft, scheduled or published. */
    public function status(): string
    {
        return match (true) {
            $this->trashed() => 'trash',
            ! $this->published => 'draft',
            $this->isScheduled() => 'scheduled',
            default => 'published',
        };
    }

    public function isFrontPage(): bool
    {
        return $this->exists && (int) setting('front_page_id') === $this->id;
    }

    /** Whether a visitor may read the page (password pages also need the password, see unlocked()). */
    public function visibleTo(?User $user): bool
    {
        if ($user?->can('manage-settings')) {
            return true;
        }

        return $this->isLive() && ($this->visibility !== 'members' || $user !== null);
    }

    public function needsPassword(): bool
    {
        return $this->visibility === 'password' && $this->password;
    }

    public function unlocked(): bool
    {
        return ! $this->needsPassword() || session()->get("page_access.{$this->id}") === $this->accessToken();
    }

    /** Changes when the password changes, so an old unlock stops working. */
    public function accessToken(): string
    {
        return hash_hmac('sha256', (string) $this->password, (string) config('app.key'));
    }

    /* ----------------------------------------------------------------- Menus */

    /** Live pages linked from the given menu ("header" or "footer"), in menu order. Members-only pages show to signed-in users. */
    public static function inMenu(string $menu): Collection
    {
        return static::query()->live()->whereIn('menu', [$menu, 'both'])
            ->when(! auth()->check(), fn ($q) => $q->where('visibility', '!=', 'members'))
            ->orderBy('position')->orderBy('title')
            ->get(['id', 'parent_id', 'title', 'slug', 'path', 'menu', 'menu_label', 'position', 'visibility']);
    }

    /**
     * Header pages as a tree: a page whose parent is also in the header menu becomes a dropdown item.
     *
     * @return list<array{page: Page, children: Collection}>
     */
    public static function menuTree(string $menu = 'header'): array
    {
        $pages = static::inMenu($menu);
        $ids = $pages->pluck('id')->all();
        $tree = [];
        foreach ($pages as $page) {
            if (! $page->parent_id || ! in_array($page->parent_id, $ids, true)) {
                $tree[] = ['page' => $page, 'children' => $pages->where('parent_id', $page->id)->values()];
            }
        }

        return $tree;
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

    public function isCurrent(): bool
    {
        return request()->routeIs('pages.show') && trim(request()->path(), '/') === $this->path;
    }

    /* ----------------------------------------------------------------- Display */

    public function url(): string
    {
        return $this->isFrontPage() ? route('home') : url($this->path ?: $this->buildPath());
    }

    public function getBodyHtmlAttribute(): string
    {
        $html = RichText::sanitize($this->body);

        // Anchor ids on subheadings and lazy images; the blank template has no title, so its headings stay as written.
        return $this->template === 'blank' ? $html : Headings::process($html)['html'];
    }

    public function getFeaturedImageUrlAttribute(): ?string
    {
        return $this->featured_image ? Storage::disk('public')->url($this->featured_image) : null;
    }

    /** The meta description, or the first words of the text when none was written. */
    public function description(int $limit = 160): string
    {
        return $this->meta_description ?: Str::limit(RichText::text($this->body), $limit);
    }

    public function seoTitle(): string
    {
        return $this->seo_title ?: $this->title;
    }

    /** The top-level page of this page's branch, for the sidebar template. */
    public function root(): Page
    {
        $page = $this;
        $guard = 0;
        while ($page->parent && $guard++ < 20) {
            $page = $page->parent;
        }

        return $page;
    }

    /** The parent chain from the top page down to (not including) this page. */
    public function ancestors(): array
    {
        $chain = [];
        $page = $this->parent;
        $guard = 0;
        while ($page && $guard++ < 20) {
            array_unshift($chain, $page);
            $page = $page->parent;
        }

        return $chain;
    }

    /** IDs of this page and everything below it; a page cannot be moved under one of these. */
    public function descendantIds(): array
    {
        $ids = [$this->id];
        $frontier = [$this->id];
        while ($frontier) {
            $frontier = static::withTrashed()->whereIn('parent_id', $frontier)->pluck('id')->all();
            $ids = array_merge($ids, $frontier);
        }

        return $ids;
    }

    /* ----------------------------------------------------------------- Revisions */

    public function saveRevision(?User $user): void
    {
        $last = $this->revisions()->first();
        if ($last && $last->title === $this->title && $last->body === $this->body) {
            return;
        }

        $this->revisions()->create(['user_id' => $user?->id, 'title' => $this->title, 'body' => $this->body, 'created_at' => now()]);

        $keep = $this->revisions()->limit(self::REVISIONS)->pluck('id');
        $this->revisions()->whereNotIn('id', $keep)->delete();
    }

    /* ----------------------------------------------------------------- Addresses */

    public function buildPath(): string
    {
        $parent = $this->parent_id ? static::withTrashed()->find($this->parent_id) : null;

        return ltrim(($parent ? ($parent->path ?: $parent->buildPath()).'/' : '').$this->slug, '/');
    }

    /** Slugs a top-level page cannot take because another part of the site already answers at that address. */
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

    /** Never hand out a reserved slug, even when it comes from the title; trashed pages keep theirs. */
    public function generateUniqueSlug(?string $source): string
    {
        $base = Str::limit(Str::slug((string) $source) ?: Str::lower(Str::random(8)), 80, '');
        $slug = in_array($base, static::reservedSlugs(), true) ? $base.'-page' : $base;
        $root = $slug;
        $i = 2;
        while (static::withTrashed()->where('slug', $slug)->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))->exists()) {
            $slug = $root.'-'.$i++;
        }

        return $slug;
    }
}
