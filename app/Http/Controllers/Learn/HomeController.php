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
use App\Models\Post;
use App\Models\User;
use App\Support\HomeDefaults;

class HomeController extends Controller
{
    public function index()
    {
        $initialized = HomeDefaults::isInitialized();
        $slides = $initialized ? HomeSlide::active()->get() : HomeDefaults::slideModels();
        $blocks = $initialized ? HomeBlock::active()->get() : HomeDefaults::blockModels();

        // Hide sections whose feature is switched off in settings.
        $blocks = $blocks->reject(fn (HomeBlock $b) => ($b->type === HomeBlockType::Batches && ! setting('show_batches'))
            || ($b->type === HomeBlockType::Posts && ! setting('show_blog')))->values();

        return view('learn.home', [
            'slides' => $slides,
            'blocks' => $blocks->map(fn (HomeBlock $block) => ['block' => $block, 'data' => $this->dataFor($block)]),
        ]);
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
