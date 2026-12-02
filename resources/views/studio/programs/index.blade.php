<x-layouts.app :title="__('Manage Programs')">
    <x-ui.page-header :title="__('Manage Programs')">
        <x-slot:actions><x-ui.button :href="route('studio.programs.create')" icon="ri-add-line">{{ __('New program') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    <x-ui.card :padding="false" class="mt-6">
        @if ($programs->isEmpty())
            <x-ui.empty icon="ri-route-line" :title="__('No programs yet')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Program') }}</th><th>{{ __('Courses') }}</th><th>{{ __('Members') }}</th><th>{{ __('Status') }}</th><th></th></x-slot:head>
                @foreach ($programs as $program)
                    <tr>
                        <td><a href="{{ route('studio.programs.edit', $program) }}" class="text-body-semibold text-text-primary hover:underline">{{ $program->title }}</a></td>
                        <td class="tabular-nums">{{ $program->courses_count }}</td>
                        <td class="tabular-nums">{{ $program->members_count }}</td>
                        <td>@if ($program->published)<x-ui.chip color="green">{{ __('Published') }}</x-ui.chip>@else<x-ui.chip>{{ __('Draft') }}</x-ui.chip>@endif</td>
                        <td class="text-end"><x-ui.button :href="route('studio.programs.edit', $program)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $programs->links() }}
</x-layouts.app>
