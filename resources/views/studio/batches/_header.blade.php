<x-ui.page-header :title="$batch->exists ? $batch->title : __('New batch')">
    <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Manage Batches') => route('studio.batches.index'), ($batch->exists ? $batch->title : __('New batch')) => null]" /></x-slot:breadcrumb>
    @if ($batch->exists)
        <x-slot:actions>
            <x-ui.chip :color="$batch->published ? 'green' : 'neutral'" size="subtle">{{ $batch->published ? __('Published') : __('Draft') }}</x-ui.chip>
            <x-ui.button :href="route('batches.show', $batch)" variant="secondary" icon="ri-eye-line" target="_blank">{{ __('Student view') }}</x-ui.button>
        </x-slot:actions>
    @endif
</x-ui.page-header>
@if ($batch->exists)
    <x-ui.tabs class="mt-5" :items="[
        ['label' => __('Dashboard'), 'href' => route('studio.batches.show', $batch), 'active' => $active === 'dashboard'],
        ['label' => __('Students'), 'href' => route('studio.batches.students', $batch), 'active' => $active === 'students'],
        ['label' => __('Schedule'), 'href' => route('studio.batches.schedule', $batch), 'active' => $active === 'schedule'],
        ['label' => __('Details'), 'href' => route('studio.batches.edit', $batch), 'active' => $active === 'details'],
    ]" />
@endif
