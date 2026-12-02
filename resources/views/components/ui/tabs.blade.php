{{-- Link-based tabs: items = [['label'=>..., 'href'=>..., 'active'=>bool, 'count'=>?int]] --}}
@props(['items' => []])
<div {{ $attributes->class('flex items-center gap-5 overflow-x-auto border-b border-separator-border') }} role="tablist">
    @foreach ($items as $item)
        <a href="{{ $item['href'] }}" role="tab" aria-selected="{{ ! empty($item['active']) ? 'true' : 'false' }}"
           @class(['relative flex items-center gap-1.5 whitespace-nowrap py-2.5 outline-none focus-visible:rounded-sm focus-visible:ring-2 focus-visible:ring-border-focus-ring',
                   'text-body-medium text-accent-600' => ! empty($item['active']),
                   'text-body-regular text-text-primary hover:text-text-secondary' => empty($item['active'])])>
            {{ $item['label'] }}
            @isset($item['count'])
                <span @class(['inline-flex items-center justify-center rounded-sm px-1 py-px text-caption-1-medium',
                    'bg-tab-count-selected-background text-accent-600' => ! empty($item['active']),
                    'bg-black/10 dark:bg-white/10 text-text-primary opacity-50' => empty($item['active'])])>{{ $item['count'] }}</span>
            @endisset
            @if (! empty($item['active']))<span class="absolute inset-x-0 bottom-0 h-0.5 bg-accent-600"></span>@endif
        </a>
    @endforeach
</div>
