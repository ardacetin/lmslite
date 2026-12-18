<x-layouts.app :title="$quiz->title">
    <x-ui.page-header :title="__('Submissions')" :description="$quiz->title">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Quizzes') => route('studio.quizzes.index'), $quiz->title => route('studio.quizzes.edit', $quiz), __('Submissions') => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>
    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-ui.stat-card :label="__('Submissions')" :value="$stats['count']" icon="ri-file-list-3-line" />
        <x-ui.stat-card :label="__('Average score')" :value="'%'.$stats['average']" icon="ri-line-chart-line" />
        <x-ui.stat-card :label="__('Pass rate')" :value="'%'.$stats['passRate']" icon="ri-trophy-line" />
        <x-ui.stat-card :label="__('Pending review')" :value="$stats['pending']" icon="ri-hourglass-2-line" />
    </div>
    <x-ui.card :padding="false" class="mt-5">
        <div class="border-b border-separator-border p-3">
            <x-ui.tabs :items="[
                ['label' => __('All'), 'href' => route('studio.quizzes.submissions', $quiz), 'active' => ! request('status')],
                ['label' => __('Pending Review'), 'href' => route('studio.quizzes.submissions', [$quiz, 'status' => 'pending_review']), 'active' => request('status') === 'pending_review', 'count' => $stats['pending']],
            ]" class="border-0" />
        </div>
        @if ($submissions->isEmpty())
            <x-ui.empty icon="ri-inbox-line" :title="__('No submissions')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Learner') }}</th><th>{{ __('Date') }}</th><th>{{ __('Score') }}</th><th>{{ __('Status') }}</th><th></th></x-slot:head>
                @foreach ($submissions as $s)
                    <tr>
                        <td><div class="flex items-center gap-2"><x-ui.avatar :user="$s->user" size="sm" />{{ $s->user->name }}</div></td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $s->submitted_at?->translatedFormat('d M Y H:i') }}</td>
                        <td class="tabular-nums">%{{ round($s->percentage) }}</td>
                        <td>
                            @if ($s->status->value === 'pending_review')<x-ui.chip color="yellow">{{ __('Pending Review') }}</x-ui.chip>
                            @elseif ($s->passed)<x-ui.chip color="green">{{ __('Passed') }}</x-ui.chip>@else<x-ui.chip color="red">{{ __('Failed') }}</x-ui.chip>@endif
                        </td>
                        <td class="text-end"><a href="{{ route('studio.quiz-submissions.show', $s) }}" class="text-body-medium text-accent-600 hover:underline">{{ $s->status->value === 'pending_review' ? __('Review') : __('View') }}</a></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $submissions->links() }}

    @if ($learners->isNotEmpty())
        <x-ui.card :title="__('Attempts per learner')" :description="__('Grant one extra attempt, or reset the count so the learner can start over. Past attempts stay on record.')" :padding="false" class="mt-5">
            <x-ui.table>
                <x-slot:head><th>{{ __('Learner') }}</th><th>{{ __('Attempts') }}</th><th></th></x-slot:head>
                @foreach ($learners as $row)
                    <tr>
                        <td><div class="flex items-center gap-2"><x-ui.avatar :user="$row->user" size="sm" />{{ $row->user->name }}</div></td>
                        <td class="tabular-nums">{{ __(':used of :max', ['used' => $row->used, 'max' => $row->allowed]) }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <x-ui.confirm-form :action="route('studio.quizzes.attempts.grant', [$quiz, $row->user])">
                                    <x-ui.button size="small" variant="secondary" icon="ri-add-line">{{ __('Extra attempt') }}</x-ui.button>
                                </x-ui.confirm-form>
                                <x-ui.confirm-form :action="route('studio.quizzes.attempts.reset', [$quiz, $row->user])" method="DELETE" :confirm="__('Reset the attempts of :name?', ['name' => $row->user->name])">
                                    <x-ui.button size="small" variant="ghost" icon="ri-restart-line">{{ __('Reset attempts') }}</x-ui.button>
                                </x-ui.confirm-form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
</x-layouts.app>
