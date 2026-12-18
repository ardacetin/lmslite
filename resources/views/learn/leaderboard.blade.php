<x-layouts.app :title="$course ? __('Leaderboard').' · '.$course->title : __('Leaderboard')" width="max-w-4xl" noindex>
    <x-ui.page-header :title="__('Leaderboard')" :description="$course ? __('Top learners in :course.', ['course' => $course->title]) : __('Top learners by points earned.')">
        @if ($course)
            <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Courses') => route('courses.index'), $course->title => route('courses.show', $course), __('Leaderboard') => null]" /></x-slot:breadcrumb>
        @endif
    </x-ui.page-header>

    @php
        $base = $course ? route('courses.leaderboard', $course) : route('leaderboard');
        $periods = ['week' => __('This week'), 'month' => __('This month'), 'all' => __('All time')];
        $me = auth()->user();
    @endphp
    <x-ui.tabs class="mt-6" :items="collect($periods)->map(fn ($label, $key) => ['label' => $label, 'href' => $base.($key === 'all' ? '' : '?period='.$key), 'active' => $period === $key])->values()->all()" />

    @if ($standing)
        <div class="mt-4 flex items-center gap-3 rounded-2xl border border-border-button-default bg-background-primary-default p-4 shadow-xs" data-your-rank>
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-accent-100 text-headline-semibold text-accent-700 tabular-nums dark:bg-accent-950 dark:text-accent-300">{{ $standing->rank ? '#'.$standing->rank : '–' }}</span>
            <div class="min-w-0 flex-1">
                <p class="text-body-medium text-text-primary">{{ __('Your rank') }}</p>
                <p class="text-caption-1-regular text-text-tertiary">
                    {{ $standing->rank ? __('You have :points points in this period.', ['points' => $standing->points]) : __('Earn points by completing lessons, quizzes and assignments.') }}
                    @unless ($me->show_on_leaderboard) {{ __('Others do not see you here.') }} @endunless
                </p>
            </div>
            <span class="shrink-0 text-title-3-semibold text-text-primary tabular-nums">{{ trans_choice(':count pt|:count pts', $standing->points) }}</span>
        </div>
    @endif

    <x-ui.card :padding="false" class="mt-4">
        @if ($rows->isEmpty())
            <x-ui.empty icon="ri-trophy-line" :title="__('No points earned yet')" :description="__('The leaderboard fills up as learners earn points.')" />
        @else
            <x-ui.table>
                <x-slot:head><th class="w-16">{{ __('Rank') }}</th><th>{{ __('Learner') }}</th><th class="text-end!">{{ __('Points') }}</th></x-slot:head>
                @foreach ($rows as $row)
                    <tr @class(['bg-background-secondary-default' => $row->user->is($me)])>
                        <td class="tabular-nums">
                            @if ($row->rank <= 3)
                                <x-ui.chip :color="[1 => 'yellow', 2 => 'neutral', 3 => 'orange'][$row->rank]" icon="ri-trophy-line">{{ $row->rank }}</x-ui.chip>
                            @else
                                <span class="text-text-secondary">{{ $row->rank }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex items-center gap-2">
                                <x-ui.avatar :user="$row->user" size="sm" />
                                <span class="text-body-medium text-text-primary">{{ $row->user->name }}</span>
                                @if ($row->user->is($me))<x-ui.chip color="blue">{{ __('You') }}</x-ui.chip>@endif
                            </div>
                        </td>
                        <td class="text-end text-body-medium text-text-primary tabular-nums">{{ $row->points }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
</x-layouts.app>
