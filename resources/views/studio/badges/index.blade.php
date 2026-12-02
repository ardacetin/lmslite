<x-layouts.app :title="__('Badges')">
    <x-ui.page-header :title="__('Badges')" :description="__('Reward learners automatically or by hand.')">
        <x-slot:actions><x-ui.button :href="route('studio.badges.create')" icon="ri-add-line">{{ __('New badge') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($badges as $badge)
            <a href="{{ route('studio.badges.edit', $badge) }}" class="flex items-start gap-3 rounded-2xl border border-border-button-default bg-background-primary-default p-4 shadow-xs hover:shadow-md">
                <x-badge-icon :badge="$badge" size="size-10" />
                <div class="min-w-0 flex-1">
                    <p class="text-body-semibold text-text-primary">{{ $badge->title }} @unless($badge->enabled)<x-ui.chip>{{ __('Disabled') }}</x-ui.chip>@endunless</p>
                    <p class="text-caption-1-regular text-text-tertiary">{{ $badge->trigger->label() }}@if($badge->threshold) · ≥ {{ $badge->threshold }}@endif · {{ trans_choice(':count awarded|:count awarded', $badge->assignments_count) }}</p>
                    @if ($badge->description)<p class="mt-1 line-clamp-2 text-body-2-regular text-text-secondary">{{ $badge->description }}</p>@endif
                </div>
            </a>
        @empty
            <x-ui.card class="sm:col-span-3"><x-ui.empty icon="ri-medal-line" :title="__('No badges yet')" /></x-ui.card>
        @endforelse
    </div>
</x-layouts.app>
