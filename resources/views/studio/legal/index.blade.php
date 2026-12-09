<x-layouts.app :title="__('Legal pages')" width="max-w-4xl">
    <x-ui.page-header :title="__('Legal pages')" :description="__('Your privacy policy and terms of use. A page appears in the site footer and on the sign-up form once it has content.')" />

    <x-ui.card :padding="false" class="mt-5">
        <div class="divide-y divide-separator-border">
            @foreach ($pages as $key => $p)
                <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-background-secondary-default text-foreground-icon-secondary"><i class="{{ $p['icon'] }} text-[20px]"></i></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('studio.legal.edit', $key) }}" class="text-body-semibold text-text-primary hover:underline">{{ $p['title'] }}</a>
                            @if ($p['published'])<x-ui.chip color="green">{{ __('Published') }}</x-ui.chip>@else<x-ui.chip>{{ __('Not set up') }}</x-ui.chip>@endif
                        </div>
                        <p class="mt-0.5 text-body-2-regular text-text-secondary">{{ $p['description'] }}</p>
                        @if ($p['updatedAt'])
                            <p class="mt-1 text-caption-1-regular text-text-tertiary">{{ __('Last updated: :date', ['date' => $p['updatedAt']->translatedFormat('d F Y H:i')]) }}</p>
                        @endif
                    </div>
                    <div class="flex shrink-0 gap-2">
                        @if ($p['published'])
                            <x-ui.button :href="route('legal.show', $key)" variant="secondary" size="small" icon="ri-eye-line" target="_blank">{{ __('View') }}</x-ui.button>
                        @endif
                        <x-ui.button :href="route('studio.legal.edit', $key)" size="small" icon="ri-edit-line">{{ __('Edit') }}</x-ui.button>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>
</x-layouts.app>
