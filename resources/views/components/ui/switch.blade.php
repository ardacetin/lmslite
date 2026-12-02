{{-- Boolean toggle; posts "1" when on, "0" when off (hidden input). --}}
@props(['name', 'checked' => false, 'label' => null, 'description' => null])
@php $on = old() ? (bool) old($name) : (bool) $checked; @endphp
<label class="flex cursor-pointer items-start justify-between gap-4 select-none" x-data="{ on: @js($on) }">
    <span class="flex flex-col">
        <span class="text-body-medium text-text-primary">{{ $label ?? $slot }}</span>
        @if ($description)<span class="text-caption-1-regular text-text-secondary">{{ $description }}</span>@endif
    </span>
    <input type="hidden" name="{{ $name }}" :value="on ? 1 : 0" value="{{ $on ? 1 : 0 }}">
    <button type="button" role="switch" :aria-checked="on.toString()" @click="on = !on" {{ $attributes }}
        class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full p-0.5 transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-border-focus-ring focus-visible:ring-offset-2"
        :class="on ? 'bg-linear-to-b from-accent-500 to-accent-600' : 'bg-background-tertiary-default'">
        <span class="size-4 rounded-full bg-white shadow-sm transition-transform duration-200" :class="on ? 'translate-x-4 rtl:-translate-x-4' : 'translate-x-0'"></span>
    </button>
</label>
