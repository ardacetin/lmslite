@props(['align' => 'end', 'width' => 'w-56'])
<div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false" @click.outside="open = false">
    <div @click="open = !open">{{ $trigger }}</div>
    <div x-show="open" x-cloak x-transition.origin.top
         class="absolute z-40 mt-1.5 {{ $width }} {{ $align === 'end' ? 'end-0' : 'start-0' }} flex flex-col gap-0.5 rounded-[14px] border border-border-button-default bg-background-primary-default p-1 shadow-dropdown"
         @click="open = false">
        {{ $slot }}
    </div>
</div>
