<x-layouts.app :title="__('Dashboard')">
    <x-ui.page-header :title="__('Hi, :name', ['name' => \Illuminate\Support\Str::before(auth()->user()->name, ' ')])" :description="__('Pick up where you left off.')" />

    <div @class(['mt-6 grid grid-cols-2 gap-3', 'lg:grid-cols-4' => $points === null, 'sm:grid-cols-3 lg:grid-cols-5' => $points !== null])>
        <x-ui.stat-card :label="__('In progress')" :value="$inProgress->count()" icon="ri-play-circle-line" />
        <x-ui.stat-card :label="__('Completed')" :value="$completed->count()" icon="ri-checkbox-circle-line" />
        <x-ui.stat-card :label="__('Certificates')" :value="$certificatesCount" icon="ri-award-line" />
        <x-ui.stat-card :label="__('Badges')" :value="$badges->count()" icon="ri-medal-line" />
        @if ($points !== null)
            <x-ui.stat-card :label="__('Your points')" :value="$points" icon="ri-star-line" />
        @endif
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_320px]">
        <div class="flex min-w-0 flex-col gap-6">
            <section>
                <h2 class="mb-3 text-title-3-semibold text-text-primary">{{ __('Continue learning') }}</h2>
                @if ($inProgress->isEmpty())
                    <x-ui.card><x-ui.empty icon="ri-book-open-line" :title="__('You are not taking any courses')" :description="__('Find something new to learn.')"><x-ui.button :href="route('courses.index')">{{ __('Browse courses') }}</x-ui.button></x-ui.empty></x-ui.card>
                @else
                    <div class="flex flex-col gap-3">
                        @foreach ($inProgress as $enrollment)
                            @php $c = $enrollment->course; @endphp
                            <div class="flex flex-col gap-3 rounded-2xl border border-border-button-default bg-background-primary-default p-4 shadow-xs sm:flex-row sm:items-center">
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('courses.show', $c) }}" class="text-headline-semibold text-text-primary hover:underline">{{ $c->title }}</a>
                                    @if ($enrollment->currentLesson)<p class="truncate text-body-2-regular text-text-secondary">{{ __('Next up') }}: {{ $enrollment->currentLesson->title }}</p>@endif
                                    <x-ui.progress :value="$enrollment->progress" size="sm" class="mt-2 max-w-sm" show-value />
                                </div>
                                <x-ui.button :href="route('courses.learn', $c)" icon="ri-play-fill" size="small">{{ __('Resume') }}</x-ui.button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            @if ($completed->isNotEmpty())
                <section>
                    <h2 class="mb-3 text-title-3-semibold text-text-primary">{{ __('Completed courses') }}</h2>
                    <div class="grid gap-4 sm:grid-cols-2">@foreach ($completed as $enrollment)<x-course-card :course="$enrollment->course" :progress="100" />@endforeach</div>
                </section>
            @endif
        </div>

        <aside class="flex flex-col gap-4">
            <x-ui.card :title="__('Upcoming live classes')">
                <div class="flex flex-col gap-3">
                    @forelse ($liveClasses as $class)
                        <div class="flex items-start gap-3">
                            <span class="flex size-10 shrink-0 flex-col items-center justify-center rounded-2lg bg-background-tertiary-default leading-none"><span class="text-caption-2-semibold uppercase text-text-tertiary">{{ $class->starts_at->translatedFormat('M') }}</span><span class="text-body-semibold text-text-primary">{{ $class->starts_at->format('d') }}</span></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-body-medium text-text-primary">{{ $class->title }}</p>
                                <p class="truncate text-caption-1-regular text-text-tertiary">{{ $class->starts_at->format('H:i') }} · {{ $class->batch->title }}</p>
                            </div>
                            @if ($class->join_url && $class->isUpcoming())<a href="{{ $class->join_url }}" target="_blank" rel="noopener" class="text-body-medium text-accent-600 hover:underline">{{ __('Join') }}</a>@endif
                        </div>
                    @empty
                        <p class="text-body-regular text-text-tertiary">{{ __('Nothing scheduled.') }}</p>
                    @endforelse
                </div>
            </x-ui.card>

            <x-ui.card :title="__('My batches')">
                <div class="flex flex-col gap-1">
                    @forelse ($batches as $batch)
                        <a href="{{ route('batches.show', $batch) }}" class="flex items-center justify-between rounded-lg px-2 py-1.5 text-body-medium text-text-primary hover:bg-background-secondary-hover"><span class="truncate">{{ $batch->title }}</span><i class="ri-arrow-right-s-line text-foreground-icon-tertiary rtl:-scale-x-100"></i></a>
                    @empty
                        <p class="text-body-regular text-text-tertiary">{{ __('You have not joined any batch.') }}</p>
                    @endforelse
                </div>
            </x-ui.card>

            @if ($points !== null)
                <x-ui.card :title="__('Recent points')">
                    <x-slot:actions><a href="{{ route('leaderboard') }}" class="text-body-2-medium text-accent-600 hover:underline">{{ __('Leaderboard') }}</a></x-slot:actions>
                    <div class="flex flex-col gap-3">
                        @forelse ($pointActivity as $activity)
                            <div class="flex items-start gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-body-medium text-text-primary">{{ $activity->label() }}</p>
                                    <p class="truncate text-caption-1-regular text-text-tertiary">@if ($activity->subject){{ $activity->subject->title }} · @endif{{ $activity->created_at->diffForHumans() }}</p>
                                </div>
                                <span class="shrink-0 text-body-medium text-status-lime-text tabular-nums">+{{ $activity->points }}</span>
                            </div>
                        @empty
                            <p class="text-body-regular text-text-tertiary">{{ __('Complete lessons, quizzes and assignments to earn points.') }}</p>
                        @endforelse
                    </div>
                </x-ui.card>
            @endif

            @if ($badges->isNotEmpty())
                <x-ui.card :title="__('Recent badges')">
                    <div class="flex flex-wrap gap-2">
                        @foreach ($badges as $assignment)
                            <x-ui.chip :color="$assignment->badge->color" :icon="$assignment->badge->icon" size="subtle">{{ $assignment->badge->title }}</x-ui.chip>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif
        </aside>
    </div>
</x-layouts.app>
