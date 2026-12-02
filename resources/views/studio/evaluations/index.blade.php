<x-layouts.app :title="__('Evaluations')">
    <x-ui.page-header :title="__('Evaluations')" :description="__('Certification sessions booked by learners.')">
        <x-slot:actions><x-ui.button :href="route('studio.availability.index')" variant="secondary" icon="ri-calendar-2-line">{{ __('My availability') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    <x-ui.card :padding="false" class="mt-6">
        <div class="border-b border-separator-border px-3">
            <x-ui.tabs class="border-0" :items="collect(['upcoming' => __('Upcoming'), 'completed' => __('Completed'), 'cancelled' => __('Cancelled'), 'all' => __('All')])->map(fn ($l, $k) => ['label' => $l, 'href' => route('studio.evaluations.index', ['status' => $k]), 'active' => $status === $k])->values()->all()" />
        </div>
        @if ($requests->isEmpty())
            <x-ui.empty icon="ri-calendar-check-line" :title="__('Nothing here')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Learner') }}</th><th>{{ __('Course') }}</th><th>{{ __('When') }}</th><th>{{ __('Result') }}</th><th></th></x-slot:head>
                @foreach ($requests as $req)
                    <tr>
                        <td><div class="flex items-center gap-2"><x-ui.avatar :user="$req->user" size="sm" />{{ $req->user->name }}</div></td>
                        <td class="text-text-secondary">{{ $req->course->title }}</td>
                        <td class="whitespace-nowrap">{{ $req->date->translatedFormat('D, d M Y') }} · {{ substr($req->start_time, 0, 5) }}</td>
                        <td>
                            @if ($req->evaluation)<x-ui.chip :color="$req->evaluation->status->color()">{{ $req->evaluation->status->label() }}</x-ui.chip>
                            @else<x-ui.chip :color="$req->status->color()">{{ $req->status->label() }}</x-ui.chip>@endif
                        </td>
                        <td class="text-end"><a href="{{ route('studio.evaluations.show', $req) }}" class="text-body-medium text-accent-600 hover:underline">{{ __('Open') }}</a></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $requests->links() }}
</x-layouts.app>
