<x-layouts.app :title="__('Batches')" :description="__('Learn together with a cohort, with live classes and a schedule.').' '.__($lmsSettings['site_tagline'])">
    <x-ui.page-header :title="__('Batches')" :description="__('Learn together with a cohort, with live classes and a schedule.')">
        <x-slot:actions>
            @can('teach')<x-ui.button :href="route('studio.batches.create')" icon="ri-add-line">{{ __('New batch') }}</x-ui.button>@endcan
        </x-slot:actions>
    </x-ui.page-header>
    @php
        $tabs = [
            ['label' => __('Upcoming & ongoing'), 'href' => route('batches.index'), 'active' => $tab === 'upcoming'],
            ['label' => __('Archived'), 'href' => route('batches.index', ['tab' => 'archived']), 'active' => $tab === 'archived'],
        ];
        if (auth()->check()) $tabs[] = ['label' => __('Enrolled'), 'href' => route('batches.index', ['tab' => 'enrolled']), 'active' => $tab === 'enrolled'];
    @endphp
    <div class="mt-6 flex flex-col gap-4">
        <x-ui.tabs :items="$tabs" />
        @if ($batches->isEmpty())
            <x-ui.card><x-ui.empty icon="ri-group-line" :title="__('No batches found')" /></x-ui.card>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach ($batches as $batch)<x-batch-card :batch="$batch" />@endforeach</div>
            {{ $batches->links() }}
        @endif
    </div>
</x-layouts.app>
