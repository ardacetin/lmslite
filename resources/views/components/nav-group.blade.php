{{--
    Collapsible sidebar group. Opens by itself when one of its pages is active; otherwise it
    remembers whether the visitor left it open.
    <x-nav-group id="settings" :label="__('Settings')" icon="ri-settings-3-line" :patterns="['studio.settings.*', ...]">…nav items…</x-nav-group>
--}}
@props(['id', 'label', 'icon', 'patterns' => []])
@php
    $active = $patterns && request()->routeIs(...$patterns);
    // The sidebar is rendered twice (desktop and the mobile drawer), so each copy needs its own id.
    $panelId = 'nav-group-'.$id.'-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6));
@endphp
@if (trim($slot) !== '')
<div x-data="{ open: @js($active) }"
     x-init="@unless ($active) (() => { try { open = localStorage.getItem('nav:{{ $id }}') === '1' } catch (e) {} })(); @endunless
             $watch('open', v => { try { localStorage.setItem('nav:{{ $id }}', v ? '1' : '0') } catch (e) {} })"
     class="flex flex-col" data-nav-group="{{ $id }}">
    <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-expanded="{{ $active ? 'true' : 'false' }}" aria-controls="{{ $panelId }}"
            class="flex w-full items-center justify-between gap-2 rounded-2lg p-2 text-start outline-none transition-[background-color] duration-200 hover:bg-background-secondary-hover focus-visible:ring-2 focus-visible:ring-border-focus-ring">
        <span class="flex min-w-0 items-center gap-2">
            <i @class([$icon, 'text-[20px] leading-none shrink-0', 'text-accent-600 dark:text-accent-400' => $active, 'text-foreground-icon-secondary' => ! $active])></i>
            <span @class(['text-body-medium whitespace-nowrap truncate', 'text-text-primary' => $active, 'text-text-secondary' => ! $active])>{{ $label }}</span>
        </span>
        <i class="ri-arrow-down-s-line text-[18px] leading-none text-foreground-icon-tertiary transition-transform duration-300 ease-smooth" :class="open && 'rotate-180'" aria-hidden="true"></i>
    </button>
    <div id="{{ $panelId }}" x-show="open" x-collapse @unless ($active) x-cloak @endunless>
        <div class="flex flex-col gap-1 pt-1 ps-4 *:shrink-0">
            {{ $slot }}
        </div>
    </div>
</div>
@endif
