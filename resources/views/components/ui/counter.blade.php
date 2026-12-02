@props(['color' => 'neutral'])
<span {{ $attributes->class(['inline-flex items-center justify-center rounded-sm px-1 py-px text-caption-1-semibold tracking-normal whitespace-nowrap',
    'bg-accent-400 text-white' => $color === 'primary',
    'bg-badge-neutral-background text-text-secondary' => $color !== 'primary']) }}>{{ $slot }}</span>
