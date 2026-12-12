<?php

namespace App\Http\Controllers\Learn;

use App\Enums\HomeBlockType;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\HomeBlock;
use App\Models\HomeSlide;
use App\Models\Page;
use App\Models\Post;
use App\Models\User;
use App\Support\HomeDefaults;
use Illuminate\Http\Request;
use Illuminate\Support\Number;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        // A page chosen as the homepage (Studio → Pages) replaces the built-in homepage.
        if ($frontId = (int) setting('front_page_id')) {
            $front = Page::query()->live()->where('visibility', 'public')->find($frontId);
            if ($front) {
                return app(PageController::class)->render($request, $front);
            }
        }

        $initialized = HomeDefaults::isInitialized();
        $slides = $initialized ? HomeSlide::active()->get() : HomeDefaults::slideModels();
        $blocks = $initialized ? HomeBlock::active()->get() : HomeDefaults::blockModels();

        // Hide sections whose feature is switched off in settings.
        $blocks = $blocks->reject(fn (HomeBlock $b) => ($b->type === HomeBlockType::Batches && ! setting('show_batches'))
            || ($b->type === HomeBlockType::Posts && ! setting('show_blog')))->values();

        // ...and buttons that would lead to a switched-off page (404).
        $slides->each(function (HomeSlide $slide) {
            if ($this->leadsToDisabledPage($slide->button_url)) {
                $slide->button_label = $slide->button_url = null;
            }
            if ($this->leadsToDisabledPage($slide->secondary_url)) {
                $slide->secondary_label = $slide->secondary_url = null;
            }
        });
        $blocks->each(function (HomeBlock $block) {
            if ($this->leadsToDisabledPage($block->button_url)) {
                $block->button_label = $block->button_url = null;
            }
        });

        return view('learn.home', [
            'slides' => $slides,
            'proof' => $slides->isNotEmpty() && setting('home_show_proof') ? $this->proof() : null,
            'ogImage' => $slides->first()?->image_url ?? $blocks->first(fn (HomeBlock $b) => $b->image)?->image_url,
            // A "latest posts" section with nothing to show is left out rather than shown empty.
            'blocks' => $blocks->map(fn (HomeBlock $block) => ['block' => $block, 'data' => $this->dataFor($block)])
                ->reject(fn (array $row) => $row['block']->type === HomeBlockType::Posts && $row['data']->isEmpty())->values(),
        ]);
    }

    /**
     * Short list of real numbers shown under the slider. Items with a zero count are left out,
     * and the strip is hidden when fewer than two remain.
     *
     * @return list<array{icon: string, value: string, label: string}>|null
     */
    protected function proof(): ?array
    {
        $number = fn (int|float $n, int $decimals = 0) => Number::format($n, $decimals, locale: app()->getLocale());
        $rating = CourseReview::query()->whereNotNull('rating')->whereHas('course', fn ($q) => $q->published());
        $reviews = (clone $rating)->count();

        $items = array_values(array_filter([
            ($c = Course::published()->count()) ? ['icon' => 'ri-book-open-line', 'value' => $number($c), 'label' => __('courses')] : null,
            ($l = User::count()) ? ['icon' => 'ri-user-smile-line', 'value' => $number($l), 'label' => __('learners')] : null,
            ($z = Certificate::count()) ? ['icon' => 'ri-award-line', 'value' => $number($z), 'label' => __('certificates issued')] : null,
            $reviews >= 3 ? ['icon' => 'ri-star-fill', 'value' => $number((float) $rating->avg('rating'), 1).'/5', 'label' => __('from :count reviews', ['count' => $number($reviews)])] : null,
        ]));

        return count($items) >= 2 ? $items : null;
    }

    protected function leadsToDisabledPage(?string $url): bool
    {
        if (! $url) {
            return false;
        }
        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');
        $host = parse_url($url, PHP_URL_HOST);
        if ($host && strcasecmp($host, request()->getHost()) !== 0) {
            return false;
        }

        foreach (['/batches' => 'show_batches', '/programs' => 'show_programs', '/blog' => 'show_blog', '/register' => 'allow_signup'] as $prefix => $key) {
            if (($path === $prefix || str_starts_with($path, $prefix.'/')) && ! setting($key)) {
                return true;
            }
        }

        return false;
    }

    protected function dataFor(HomeBlock $block): mixed
    {
        return match ($block->type) {
            HomeBlockType::Courses => Course::published()->where('upcoming', false)->with('instructors', 'category')
                ->orderByDesc('featured')->orderByDesc('enrollments_count')->take($block->limit(6))->get(),
            HomeBlockType::Batches => Batch::published()->where('end_date', '>=', today())->withCount('courses')
                ->orderBy('start_date')->take($block->limit(3))->get(),
            HomeBlockType::Posts => Post::published()->with('author')->latest('published_at')->take($block->limit(3))->get(),
            HomeBlockType::Testimonials => CourseReview::query()->with('user', 'course')->where('rating', '>=', 4)
                ->whereNotNull('review')->whereHas('course', fn ($q) => $q->published())->latest()->take($block->limit(3))->get(),
            HomeBlockType::Stats => [
                'courses' => Course::published()->count(),
                'learners' => User::count(),
                'batches' => Batch::published()->count(),
                'certificates' => Certificate::count(),
            ],
            default => null,
        };
    }
}
