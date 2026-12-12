<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Support\Headings;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Post extends Model
{
    use HasFactory, HasSlug;

    protected $fillable = [
        'title', 'slug', 'excerpt', 'body', 'cover_image', 'tags', 'featured', 'published', 'published_at', 'author_id',
        'show_author', 'show_date', 'show_toc', 'seo_title', 'meta_description', 'noindex',
    ];

    protected $attributes = [
        'show_author' => true,
        'show_date' => true,
        'show_toc' => true,
        'noindex' => false,
    ];

    /** A table of contents is shown from this many headings. */
    public const TOC_MIN = 3;

    /** @var array{html: string, toc: array}|null */
    protected ?array $rendered = null;

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'featured' => 'boolean',
            'published' => 'boolean',
            'show_author' => 'boolean',
            'show_date' => 'boolean',
            'show_toc' => 'boolean',
            'noindex' => 'boolean',
            'published_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    /** Live posts: published and not scheduled in the future. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published', true)->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function scopeTagged(Builder $query, string $tag): Builder
    {
        return $query->whereJsonContains('tags', $tag);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function isLive(): bool
    {
        return $this->published && $this->published_at && $this->published_at->lte(now());
    }

    public function isScheduled(): bool
    {
        return $this->published && $this->published_at && $this->published_at->isFuture();
    }

    public function getBodyHtmlAttribute(): string
    {
        return $this->rendered()['html'];
    }

    /** The body as HTML plus its headings, worked out once per request. */
    protected function rendered(): array
    {
        $key = md5((string) $this->body);

        if (($this->rendered['key'] ?? null) !== $key) {
            $this->rendered = ['key' => $key] + Headings::process(Markdown::render($this->body));
        }

        return $this->rendered;
    }

    /** @return array<int, array{id: string, text: string, level: int}> */
    public function headings(): array
    {
        return $this->rendered()['toc'];
    }

    /** The table of contents, when the post asks for one and is long enough to need it. */
    public function toc(): array
    {
        $headings = $this->headings();

        return $this->show_toc !== false && count($headings) >= self::TOC_MIN ? $headings : [];
    }

    public function authorVisible(): bool
    {
        return $this->show_author !== false && $this->author !== null;
    }

    public function dateVisible(): bool
    {
        return $this->show_date !== false && $this->published_at !== null;
    }

    public function seoTitle(): string
    {
        return $this->seo_title ?: $this->title;
    }

    public function seoDescription(): string
    {
        return $this->meta_description ?: $this->excerptText(160);
    }

    public function wordCount(): int
    {
        return count(preg_split('/\s+/u', trim(strip_tags($this->body_html)), -1, PREG_SPLIT_NO_EMPTY));
    }

    /**
     * A short SEO checklist for the editor: [label, passed, hint].
     *
     * @return array<int, array{label: string, ok: bool, hint: string}>
     */
    public function seoChecks(): array
    {
        $title = mb_strlen($this->seoTitle());
        $description = mb_strlen((string) ($this->meta_description ?: $this->excerpt));
        $words = $this->wordCount();
        $headings = count($this->headings());
        $images = substr_count($this->body_html, '<img');
        $missingAlt = preg_match_all('/<img(?![^>]*\balt="[^"]+")[^>]*>/i', $this->body_html);

        return [
            ['label' => __('Title length'), 'ok' => $title >= 30 && $title <= 60, 'hint' => __(':count characters; 30–60 works best in search results.', ['count' => $title])],
            ['label' => __('Meta description'), 'ok' => $description >= 70 && $description <= 160, 'hint' => $description ? __(':count characters; aim for 70–160.', ['count' => $description]) : __('Write a meta description or an excerpt.')],
            ['label' => __('Content length'), 'ok' => $words >= 300, 'hint' => __(':count words; 300 or more is recommended.', ['count' => $words])],
            ['label' => __('Subheadings'), 'ok' => $headings >= 2, 'hint' => __('Split the text with subheadings (## in the editor).')],
            ['label' => __('Cover image'), 'ok' => (bool) $this->cover_image, 'hint' => __('Used when the post is shared on social media.')],
            ['label' => __('Image alt text'), 'ok' => $images === 0 || $missingAlt === 0, 'hint' => $images ? __(':count of :total images have no alt text.', ['count' => $missingAlt, 'total' => $images]) : __('No images in the text.')],
        ];
    }

    public function getCoverUrlAttribute(): ?string
    {
        if (! $this->cover_image) {
            return null;
        }

        return str_starts_with($this->cover_image, 'http') ? $this->cover_image : Storage::disk('public')->url($this->cover_image);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->body_html)) / 200));
    }

    /** The excerpt, or the first words of the body when none was written. */
    public function excerptText(int $limit = 180): string
    {
        $text = $this->excerpt ?: trim(preg_replace('/\s+/', ' ', strip_tags($this->body_html)));

        return Str::limit($text, $limit);
    }
}
