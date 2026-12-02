{{-- Open with: $dispatch('open-modal', 'name'); close with $dispatch('close-modal', 'name') --}}
@props(['name', 'title' => null, 'description' => null, 'maxWidth' => 'max-w-lg', 'show' => false])
<div x-data="{ open: @js($show) }" x-cloak
     x-on:open-modal.window="if ($event.detail === @js($name)) open = true"
     x-on:close-modal.window="if ($event.detail === @js($name)) open = false"
     x-on:keydown.escape.window="open = false"
     x-show="open" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-black/70" @click="open = false"></div>
    <div x-show="open" x-trap.noscroll="open"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
         class="relative flex max-h-[90vh] w-full {{ $maxWidth }} flex-col overflow-hidden rounded-3xl border border-separator-border bg-background-full shadow-xs">
        <div class="flex items-start justify-between gap-3 px-4 pt-4 pb-2">
            <div>
                @if ($title)<h2 class="py-1 text-headline-semibold text-text-primary">{{ $title }}</h2>@endif
                @if ($description)<p class="text-body-regular text-text-secondary">{{ $description }}</p>@endif
            </div>
            <button type="button" @click="open = false" class="flex size-8 items-center justify-center rounded-lg text-foreground-icon-secondary hover:bg-background-secondary-hover" aria-label="{{ __('Close') }}"><i class="ri-close-line text-[20px]"></i></button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto px-4 pb-4 text-body-regular text-text-secondary">{{ $slot }}</div>
    </div>
</div>
