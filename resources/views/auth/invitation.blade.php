<x-layouts.auth :title="__('Create your password')" noindex>
    <x-slot:heading>{{ __('Create your password') }}</x-slot:heading>

    <p class="mb-4 text-body-2-regular text-text-secondary">{{ __('Choose a password for :email. You will use it with this email address to log in.', ['email' => $user->email]) }}</p>
    <form method="POST" action="{{ $action }}" class="flex flex-col gap-4">
        @csrf
        <input type="email" name="email" value="{{ $user->email }}" autocomplete="username" class="sr-only" tabindex="-1" aria-hidden="true" readonly>
        <x-ui.input name="password" type="password" :label="__('New password')" autocomplete="new-password" required autofocus />
        <x-ui.input name="password_confirmation" type="password" :label="__('Confirm password')" autocomplete="new-password" required />
        <x-ui.button class="w-full">{{ __('Create password and log in') }}</x-ui.button>
    </form>
</x-layouts.auth>
