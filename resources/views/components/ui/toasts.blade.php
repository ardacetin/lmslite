{{-- Flash messages → Alpine toast store --}}
<div x-data x-init="
    @if (session('success')) $store.toasts.push(@js(session('success')), 'success'); @endif
    @if (session('error')) $store.toasts.push(@js(session('error')), 'error'); @endif
    @if (session('status')) $store.toasts.push(@js(__(session('status'))), 'success'); @endif
" role="status" aria-live="polite" class="pointer-events-none fixed bottom-4 end-4 z-[60] flex w-full max-w-sm flex-col gap-2">
    <template x-for="t in $store.toasts.items" :key="t.id">
        <div x-transition @mouseenter="$store.toasts.hold(t.id)" @mouseleave="$store.toasts.schedule(t.id, 2500)" @focusin="$store.toasts.hold(t.id)" class="pointer-events-auto flex items-start gap-2 rounded-2xl border border-border-button-default bg-background-primary-default p-3 shadow-dropdown">
            <i class="text-[18px] leading-none" :class="t.type === 'error' ? 'ri-error-warning-fill text-foreground-icon-error' : 'ri-checkbox-circle-fill text-state-success-base'"></i>
            <p class="flex-1 text-body-medium text-text-primary" x-text="t.message"></p>
            <button type="button" class="text-foreground-icon-tertiary hover:text-foreground-icon-primary" @click="$store.toasts.remove(t.id)" aria-label="{{ __('Close') }}"><i class="ri-close-line" aria-hidden="true"></i></button>
        </div>
    </template>
</div>
