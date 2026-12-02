@props(['user' => null, 'name' => null, 'src' => null, 'size' => 'md'])
@php
    $name = $name ?? $user?->name ?? '?';
    $src = $src ?? $user?->avatar_url;
    $sizes = [
        'xs' => 'size-5 text-[10px] leading-[15px] font-semibold',
        'sm' => 'size-6 text-caption-1-semibold tracking-normal',
        'md' => 'size-8 text-headline-semibold',
        'lg' => 'size-9 text-[18px] leading-6 font-semibold',
        'xl' => 'size-16 text-title-2-semibold',
        '2xl' => 'size-24 text-display-4-semibold',
    ];
    $initials = collect(preg_split('/\s+/u', trim($name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp
<span {{ $attributes->class('inline-flex shrink-0 select-none items-center justify-center overflow-hidden rounded-full text-center align-middle bg-avatar-neutral-background text-text-secondary '.($sizes[$size] ?? $sizes['md'])) }} title="{{ $name }}">
    @if ($src)
        <img src="{{ $src }}" alt="{{ $name }}" class="size-full object-cover">
    @else
        {{ $initials }}
    @endif
</span>
