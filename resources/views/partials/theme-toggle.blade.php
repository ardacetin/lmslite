<button type="button" x-data @click="$store.theme.toggle()" class="flex size-8 items-center justify-center rounded-lg text-foreground-icon-secondary hover:bg-background-secondary-hover hover:text-foreground-icon-primary" aria-label="{{ __('Dark mode') }}" :aria-label="$store.theme.dark ? @js(__('Light mode')) : @js(__('Dark mode'))">
    <i class="text-[18px] leading-none" :class="$store.theme.dark ? 'ri-sun-line' : 'ri-moon-line'"></i>
</button>
