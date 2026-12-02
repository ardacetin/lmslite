@php $active = $active ?? request()->routeIs($pattern ?? $route); @endphp
<a href="{{ $href ?? route($route) }}" @if($active) aria-current="page" @endif
   @class(['flex w-full items-center justify-between overflow-hidden rounded-2lg p-2 transition-[background-color] duration-200',
           'bg-linear-to-b from-accent-500 to-accent-600 shadow-nav-selected' => $active,
           'hover:bg-background-secondary-hover' => ! $active])>
    <span class="flex min-w-0 items-center gap-2">
        <i @class([$icon, 'text-[20px] leading-none shrink-0', 'text-white' => $active, 'text-foreground-icon-secondary' => ! $active])></i>
        <span @class(['text-body-medium whitespace-nowrap truncate', 'text-white' => $active, 'text-text-secondary' => ! $active])>{{ $label }}</span>
    </span>
    @if (! empty($badge))<x-ui.counter :color="$active ? 'neutral' : 'primary'">{{ $badge }}</x-ui.counter>@endif
</a>
