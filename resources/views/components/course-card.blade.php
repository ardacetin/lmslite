@props(['course', 'progress' => null, 'href' => null])
<a href="{{ $href ?? route('courses.show', $course) }}" {{ $attributes->class('group flex flex-col overflow-hidden rounded-2xl border border-border-button-default bg-background-primary-default shadow-xs transition-shadow hover:shadow-md') }}>
    <div class="relative aspect-[16/9] overflow-hidden bg-background-tertiary-default">
        @if ($course->image_url)
            <img src="{{ $course->image_url }}" alt="" class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.02]" loading="lazy">
        @else
            @php $hues = ['from-accent-400 to-accent-700', 'from-emerald-400 to-teal-700', 'from-orange-400 to-rose-600', 'from-violet-400 to-indigo-700', 'from-cyan-400 to-blue-700']; @endphp
            <div class="flex size-full items-end bg-linear-to-br {{ $hues[$course->id % count($hues)] }} p-4">
                <span class="line-clamp-2 text-title-3-semibold text-white/95">{{ $course->title }}</span>
            </div>
        @endif
        <div class="absolute top-2 start-2 flex gap-1">
            @if ($course->featured)<x-ui.chip color="yellow" icon="ri-star-fill">{{ __('Featured') }}</x-ui.chip>@endif
            @if ($course->upcoming)<x-ui.chip color="blue">{{ __('Upcoming') }}</x-ui.chip>@endif
            @unless ($course->published)<x-ui.chip color="neutral">{{ __('Draft') }}</x-ui.chip>@endunless
        </div>
    </div>
    <div class="flex flex-1 flex-col gap-2 p-4">
        @if ($course->category)<span class="text-caption-1-medium text-accent-600">{{ $course->category->name }}</span>@endif
        <h3 class="line-clamp-2 text-headline-semibold text-text-primary">{{ $course->title }}</h3>
        @if ($course->short_introduction)<p class="line-clamp-2 text-body-2-regular text-text-secondary">{{ $course->short_introduction }}</p>@endif
        <div class="mt-auto flex flex-col gap-3 pt-2">
            @if (! is_null($progress))
                <x-ui.progress :value="$progress" size="sm" />
                <span class="text-caption-1-medium text-text-secondary">{{ __(':percent% complete', ['percent' => round($progress)]) }}</span>
            @endif
            <div class="flex items-center justify-between gap-2 text-caption-1-medium text-text-tertiary">
                <div class="flex min-w-0 items-center gap-1.5">
                    @if ($course->show_instructors)
                        <div class="flex -space-x-1.5 rtl:space-x-reverse">
                            @foreach ($course->instructors->take(3) as $instructor)
                                <x-ui.avatar :user="$instructor" size="sm" class="ring-2 ring-background-primary-default" />
                            @endforeach
                        </div>
                        <span class="truncate">{{ $course->instructors->pluck('name')->join(', ') }}</span>
                    @endif
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    @if ($course->show_lesson_count)<span class="flex items-center gap-0.5" title="{{ __('Lessons') }}"><i class="ri-book-2-line"></i>{{ $course->lessons_count }}</span>@endif
                    @if ($course->show_learner_count)<span class="flex items-center gap-0.5" title="{{ __('Learners') }}"><i class="ri-user-line"></i>{{ $course->enrollments_count }}</span>@endif
                    @if ($course->show_rating && $course->rating > 0)<span class="flex items-center gap-0.5"><i class="ri-star-fill text-yellow-500"></i>{{ number_format($course->rating, 1) }}</span>@endif
                </div>
            </div>
        </div>
    </div>
</a>
