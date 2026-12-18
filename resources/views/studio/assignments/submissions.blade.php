<x-layouts.app :title="__('Assignment submissions')">
    <x-ui.page-header :title="__('Assignment submissions')" :description="$assignment?->title">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Assignments') => route('studio.assignments.index'), __('Submissions') => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>
    <x-ui.card :padding="false" class="mt-6">
        <div class="border-b border-separator-border px-3">
            @php $base = array_filter(['assignment' => $assignment?->id]); @endphp
            <x-ui.tabs class="border-0" :items="[
                ['label' => __('Not Graded'), 'href' => route('studio.assignment-submissions.index', $base + ['status' => 'not_graded']), 'active' => $status === 'not_graded'],
                ['label' => __('Pass'), 'href' => route('studio.assignment-submissions.index', $base + ['status' => 'pass']), 'active' => $status === 'pass'],
                ['label' => __('Fail'), 'href' => route('studio.assignment-submissions.index', $base + ['status' => 'fail']), 'active' => $status === 'fail'],
                ['label' => __('All'), 'href' => route('studio.assignment-submissions.index', $base + ['status' => 'all']), 'active' => $status === 'all'],
            ]" />
        </div>
        @if ($submissions->isEmpty())
            <x-ui.empty icon="ri-inbox-line" :title="__('Nothing here')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Learner') }}</th><th>{{ __('Assignment') }}</th><th>{{ __('Submitted') }}</th><th>{{ __('Status') }}</th><th></th></x-slot:head>
                @foreach ($submissions as $s)
                    <tr>
                        <td><div class="flex items-center gap-2"><x-ui.avatar :user="$s->user" size="sm" />{{ $s->user->name }}</div></td>
                        <td class="text-text-secondary">{{ $s->assignment->title }}</td>
                        <td class="whitespace-nowrap text-text-secondary">{{ ($s->submitted_at ?? $s->updated_at)->diffForHumans() }} @if ($s->isLate())<x-ui.chip color="orange" class="ms-1">{{ __('Late') }}</x-ui.chip>@endif</td>
                        <td><x-ui.chip :color="$s->status->color()">{{ $s->status->label() }}</x-ui.chip></td>
                        <td class="text-end"><a href="{{ route('studio.assignment-submissions.show', $s) }}" class="text-body-medium text-accent-600 hover:underline">{{ $s->status->value === 'not_graded' ? __('Grade') : __('View') }}</a></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $submissions->links() }}
</x-layouts.app>
