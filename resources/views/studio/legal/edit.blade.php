<x-layouts.app :title="$title" width="max-w-4xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Legal pages') => route('studio.legal.index'), $title => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            @if ($published)
                <x-ui.chip color="green">{{ __('Published') }}</x-ui.chip>
                <x-ui.button :href="route('legal.show', $page)" variant="secondary" icon="ri-eye-line" target="_blank">{{ __('View') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($fromTemplate)
        <x-ui.notification type="info" class="mt-5">{{ __('A starter text has been filled in. It is not saved yet: adapt it to how you actually work and have it reviewed by a legal adviser before saving.') }}</x-ui.notification>
    @elseif (! $published)
        <x-ui.notification type="info" class="mt-5">
            {{ __('This page is empty, so it is hidden from the site. Write your own text or start from a template.') }}
            <a href="{{ route('studio.legal.edit', [$page, 'template' => 1]) }}" class="ms-1 text-body-medium text-accent-600 underline underline-offset-2">{{ __('Start from a template') }}</a>
        </x-ui.notification>
    @endif

    <form data-unsaved method="POST" action="{{ route('studio.legal.update', $page) }}" class="mt-5">
        @csrf
        @method('PUT')
        <x-ui.card>
            <x-ui.textarea name="content" :label="__('Content')" rows="24" :value="$content" markdown data-min-height="520px" />
            <x-ui.hint class="mt-2">{{ __('Markdown is supported. Leave empty to hide the page. The "last updated" date changes only when the text changes.') }}</x-ui.hint>
            <x-ui.hint class="mt-1">{{ __('These placeholders are replaced with your current settings when the page is shown: :list', ['list' => collect(\App\Support\LegalPages::placeholders())->map(fn ($v, $k) => $k.' → '.$v)->implode(', ')]) }}</x-ui.hint>
            <x-slot:footer>
                @if ($published && ! $fromTemplate)
                    <a href="{{ route('studio.legal.edit', [$page, 'template' => 1]) }}" class="me-auto text-body-medium text-text-secondary hover:text-text-primary hover:underline">{{ __('Replace with template') }}</a>
                @endif
                <x-ui.button icon="ri-save-line">{{ __('Save') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.card>
    </form>
</x-layouts.app>
