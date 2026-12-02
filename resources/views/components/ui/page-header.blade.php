@props(['title', 'description' => null])
<div {{ $attributes->class('flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between') }}>
    <div class="min-w-0">
        @isset($breadcrumb)<div class="mb-2">{{ $breadcrumb }}</div>@endisset
        <h1 class="text-title-2-semibold text-text-primary">{{ $title }}</h1>
        @if ($description)<p class="mt-1 text-body-regular text-text-secondary">{{ $description }}</p>@endif
    </div>
    @isset($actions)<div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
</div>
