{{-- Read-only value with a copy button. --}}
<div class="flex items-center gap-2" x-data="{ copied: false }">
    <input type="text" readonly value="{{ $value }}" aria-label="{{ $label }}" @focus="$el.select()"
           class="min-w-0 flex-1 rounded-2lg bg-background-tertiary-default p-2 font-mono text-body-2-regular text-text-primary outline-none">
    <x-ui.button type="button" variant="secondary" icon="ri-file-copy-line"
                 x-on:click="navigator.clipboard.writeText({{ \Illuminate\Support\Js::from($value) }}); copied = true; setTimeout(() => copied = false, 2000)">
        <span x-text="copied ? @js(__('Copied')) : @js(__('Copy'))">{{ __('Copy') }}</span>
    </x-ui.button>
</div>
