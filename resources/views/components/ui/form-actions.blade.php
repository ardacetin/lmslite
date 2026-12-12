{{-- Save bar that stays at the bottom of the screen while its form is on screen. Place it as the form's last child. --}}
<div data-bottom-bar {{ $attributes->class('sticky bottom-3 z-20 flex flex-wrap items-center justify-end gap-2 rounded-2xl border border-border-button-default bg-background-primary-default/90 p-2 shadow-dropdown backdrop-blur') }}>
    <p class="me-auto hidden items-center gap-1.5 ps-2 text-caption-1-medium text-text-secondary" data-dirty-note>
        <i class="ri-edit-circle-line text-[16px]" aria-hidden="true"></i>{{ __('You have unsaved changes.') }}
    </p>
    {{ $slot }}
</div>
