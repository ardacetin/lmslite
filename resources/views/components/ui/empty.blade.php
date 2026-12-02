@props(['icon' => 'ri-inbox-line', 'title', 'description' => null])
<div {{ $attributes->class('flex flex-col items-center justify-center gap-2 px-6 py-12 text-center') }}>
    <span class="mb-1 flex size-10 items-center justify-center rounded-full bg-background-tertiary-default text-foreground-icon-secondary"><i class="{{ $icon }} text-[20px] leading-none"></i></span>
    <p class="text-body-medium text-text-primary">{{ $title }}</p>
    @if ($description)<p class="max-w-sm text-body-regular text-text-secondary">{{ $description }}</p>@endif
    @if ($slot->isNotEmpty())<div class="mt-3 flex gap-2">{{ $slot }}</div>@endif
</div>
