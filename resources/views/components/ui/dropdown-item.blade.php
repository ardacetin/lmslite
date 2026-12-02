@props(['href' => null, 'icon' => null, 'danger' => false, 'type' => 'submit'])
@php $cls = 'flex w-full cursor-pointer items-center gap-2 rounded-[10px] px-2 py-1.5 text-start text-body-medium outline-none hover:bg-dropdown-item-hover-background focus-visible:bg-dropdown-item-hover-background '.($danger ? 'text-text-destructive' : 'text-text-primary'); @endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($cls) }}>@if($icon)<i class="{{ $icon }} text-[18px] leading-none {{ $danger ? '' : 'text-foreground-icon-secondary' }}"></i>@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($cls) }}>@if($icon)<i class="{{ $icon }} text-[18px] leading-none {{ $danger ? '' : 'text-foreground-icon-secondary' }}"></i>@endif{{ $slot }}</button>
@endif
