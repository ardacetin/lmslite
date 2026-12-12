<x-layouts.auth :title="__('Link expired')" noindex>
    <x-slot:heading>{{ __('This link is no longer valid') }}</x-slot:heading>

    <p class="text-body-2-regular text-text-secondary">{{ __('The link has expired or your password has already been created. You can log in, or set a new password with “Forgot password”.') }}</p>
    <div class="mt-5 flex flex-col gap-2">
        <x-ui.button :href="route('login')" class="w-full">{{ __('Log in') }}</x-ui.button>
        <x-ui.button :href="route('password.request')" variant="secondary" class="w-full">{{ __('Forgot password') }}</x-ui.button>
    </div>
</x-layouts.auth>
