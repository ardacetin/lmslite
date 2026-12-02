@include('home.heading', ['light' => $light])
@if ($data->isEmpty())
    <x-ui.card><x-ui.empty icon="ri-book-open-line" :title="__('No courses yet')" :description="__('Published courses will appear here.')" /></x-ui.card>
@else
    <div class="-mx-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-3 [scrollbar-width:thin] lg:mx-0 lg:grid lg:grid-cols-3 lg:overflow-visible lg:px-0">
        @foreach ($data as $course)
            <x-course-card :course="$course" class="w-[280px] shrink-0 snap-start lg:w-auto" />
        @endforeach
    </div>
@endif
