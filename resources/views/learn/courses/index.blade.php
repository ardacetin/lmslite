<x-layouts.app :title="__('Courses')" :description="__('Browse the catalogue and start learning.').' '.__($lmsSettings['site_tagline'])">
    <x-ui.page-header :title="__('Courses')" :description="__('Browse the catalogue and start learning.')">
        <x-slot:actions>
            @can('teach')
                <x-ui.button :href="route('studio.courses.create')" icon="ri-add-line">{{ __('New course') }}</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    @php
        $tabs = [['label' => __('All'), 'href' => route('courses.index', request()->except('tab', 'page')), 'active' => $tab === 'all']];
        $tabs[] = ['label' => __('Upcoming'), 'href' => route('courses.index', ['tab' => 'upcoming'] + request()->except('tab', 'page')), 'active' => $tab === 'upcoming'];
        if (auth()->check()) {
            $tabs[] = ['label' => __('Enrolled'), 'href' => route('courses.index', ['tab' => 'enrolled'] + request()->except('tab', 'page')), 'active' => $tab === 'enrolled'];
            if (auth()->user()->isInstructor()) {
                $tabs[] = ['label' => __('Created by me'), 'href' => route('courses.index', ['tab' => 'created'] + request()->except('tab', 'page')), 'active' => $tab === 'created'];
            }
        }
    @endphp

    <div class="mt-6 flex flex-col gap-4">
        <x-ui.tabs :items="$tabs" />
        <form method="GET" class="flex flex-col gap-2 sm:flex-row">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <x-ui.input name="q" icon="ri-search-line" :value="request('q')" :placeholder="__('Search courses…')" class="sm:w-72" />
            <div class="sm:w-56">
                <x-ui.select name="category" :options="$categories->pluck('name', 'slug')" :value="request('category')" :placeholder="__('All categories')" onchange="this.form.submit()" />
            </div>
            <x-ui.button variant="secondary" icon="ri-filter-3-line">{{ __('Filter') }}</x-ui.button>
        </form>

        @if ($courses->isEmpty())
            <x-ui.card><x-ui.empty icon="ri-book-open-line" :title="__('No courses found')" :description="__('Try a different search or category.')" /></x-ui.card>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($courses as $course)
                    <x-course-card :course="$course" :progress="$progress[$course->id] ?? null" />
                @endforeach
            </div>
            {{ $courses->links() }}
        @endif
    </div>
</x-layouts.app>
