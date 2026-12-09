<x-layouts.app :title="$program->title" width="max-w-4xl" :description="$program->description">
    <x-ui.page-header :title="$program->title" :description="$program->description">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Programs') => route('programs.index'), $program->title => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            @auth
                @unless ($isMember)
                    <form method="POST" action="{{ route('programs.join', $program) }}">@csrf<x-ui.button icon="ri-add-line">{{ __('Join program') }}</x-ui.button></form>
                @else
                    <x-ui.chip color="green" size="subtle" icon="ri-check-line">{{ __('You are a member') }}</x-ui.chip>
                @endunless
            @else
                <x-ui.button :href="route('login')">{{ __('Log in to join') }}</x-ui.button>
            @endauth
        </x-slot:actions>
    </x-ui.page-header>

    @if ($program->image_url)
        <img src="{{ $program->image_url }}" alt="{{ $program->title }}" class="mt-4 aspect-[21/9] w-full rounded-2xl border border-border-button-default object-cover">
    @endif

    @if ($program->enforce_course_order)
        <x-ui.notification type="info" class="mt-4">{{ __('Courses in this program must be completed in order.') }}</x-ui.notification>
    @endif

    <ol class="mt-6 flex flex-col gap-3">
        @foreach ($program->courses as $course)
            @php $e = $progress->get($course->id); $open = $unlocked[$course->id]; @endphp
            <li class="flex items-center gap-4 rounded-2xl border border-border-button-default bg-background-primary-default p-4 shadow-xs">
                <span @class(['flex size-9 shrink-0 items-center justify-center rounded-full text-body-semibold',
                    'bg-status-lime-background text-status-lime-text' => $e?->completed_at,
                    'bg-background-tertiary-default text-text-secondary' => ! $e?->completed_at])>
                    @if ($e?->completed_at)<i class="ri-check-line"></i>@else{{ $loop->iteration }}@endif
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-body-semibold text-text-primary">{{ $course->title }}</p>
                    @if ($course->short_introduction)<p class="truncate text-body-2-regular text-text-secondary">{{ $course->short_introduction }}</p>@endif
                    @if ($e)<x-ui.progress :value="$e->progress" size="sm" class="mt-2 max-w-xs" />@endif
                </div>
                @if ($open)
                    <x-ui.button :href="route('courses.show', $course)" variant="secondary" size="small">{{ $e ? __('Continue') : __('View') }}</x-ui.button>
                @else
                    <x-ui.chip icon="ri-lock-line">{{ __('Locked') }}</x-ui.chip>
                @endif
            </li>
        @endforeach
    </ol>
</x-layouts.app>
