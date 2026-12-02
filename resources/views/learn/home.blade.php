<x-layouts.app>
    <section class="relative mt-2 overflow-hidden rounded-3xl border border-border-button-default bg-linear-to-br from-accent-500 to-accent-700 px-6 py-12 text-white shadow-card sm:px-10 sm:py-16">
        <div class="relative z-10 max-w-2xl">
            <h1 class="text-display-4-semibold sm:text-display-3-semibold">{{ $lmsSettings['site_name'] }}</h1>
            <p class="mt-3 text-headline-regular text-white/85">{{ __($lmsSettings['site_tagline']) }}</p>
            <div class="mt-6 flex flex-wrap gap-2">
                <x-ui.button :href="route('courses.index')" variant="secondary" icon="ri-book-open-line">{{ __('Explore courses') }}</x-ui.button>
                @guest
                    @if ($lmsSettings['allow_signup'])
                        <x-ui.button :href="route('register')" variant="ghost" class="!bg-white/15 !text-white hover:!bg-white/25">{{ __('Create a free account') }}</x-ui.button>
                    @endif
                @else
                    <x-ui.button :href="route('dashboard')" variant="ghost" class="!bg-white/15 !text-white hover:!bg-white/25" iconRight="ri-arrow-right-line">{{ __('Go to my dashboard') }}</x-ui.button>
                @endguest
            </div>
        </div>
        <i class="ri-graduation-cap-line pointer-events-none absolute -end-6 -bottom-10 text-[220px] leading-none text-white/10"></i>
    </section>

    <section class="mt-6 grid grid-cols-3 gap-3">
        <x-ui.stat-card :label="__('Courses')" :value="number_format($stats['courses'])" icon="ri-book-open-line" />
        <x-ui.stat-card :label="__('Learners')" :value="number_format($stats['learners'])" icon="ri-user-smile-line" />
        <x-ui.stat-card :label="__('Certificates issued')" :value="number_format($stats['certificates'])" icon="ri-award-line" />
    </section>

    <section class="mt-10">
        <div class="mb-4 flex items-end justify-between">
            <h2 class="text-title-3-semibold text-text-primary">{{ __('Popular courses') }}</h2>
            <a href="{{ route('courses.index') }}" class="text-body-medium text-accent-600 hover:underline">{{ __('View all') }}</a>
        </div>
        @if ($featured->isEmpty())
            <x-ui.card><x-ui.empty icon="ri-book-open-line" :title="__('No courses yet')" :description="__('Published courses will appear here.')" /></x-ui.card>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($featured as $course)<x-course-card :course="$course" />@endforeach
            </div>
        @endif
    </section>

    @if ($batches->isNotEmpty())
        <section class="mt-10">
            <div class="mb-4 flex items-end justify-between">
                <h2 class="text-title-3-semibold text-text-primary">{{ __('Upcoming batches') }}</h2>
                <a href="{{ route('batches.index') }}" class="text-body-medium text-accent-600 hover:underline">{{ __('View all') }}</a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($batches as $batch)<x-batch-card :batch="$batch" />@endforeach
            </div>
        </section>
    @endif

    @if ($posts->isNotEmpty())
        <section class="mt-10">
            <div class="mb-4 flex items-end justify-between">
                <h2 class="text-title-3-semibold text-text-primary">{{ __('Latest from the blog') }}</h2>
                <a href="{{ route('blog.index') }}" class="text-body-medium text-accent-600 hover:underline">{{ __('View all') }}</a>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($posts as $post)<x-post-card :post="$post" />@endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
