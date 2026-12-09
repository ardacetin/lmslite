@props(['align' => 'end', 'width' => 'w-56', 'direction' => 'down'])
@php $up = $direction === 'up'; @endphp
<div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false" @click.outside="open = false">
    <div @click="open = !open">{{ $trigger }}</div>
    <div x-show="open" x-cloak @if($up) x-transition.origin.bottom @else x-transition.origin.top @endif
         @class(['absolute z-40 flex flex-col gap-0.5 rounded-[14px] border border-border-button-default bg-background-primary-default p-1 shadow-dropdown', $width,
             $align === 'end' ? 'end-0' : 'start-0',
             $up ? 'bottom-full mb-1.5' : 'mt-1.5'])
         @click="open = false">
        {{ $slot }}
    </div>
</div>
