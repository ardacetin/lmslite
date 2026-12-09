<x-layouts.auth :title="__('Reset password')" noindex>
    <x-slot:heading>{{ __('Set a new password') }}</x-slot:heading>

    <form method="POST" action="{{ route('password.update') }}" class="flex flex-col gap-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-ui.input name="email" type="email" :label="__('Email')" :value="$request->email" required />
        <x-ui.input name="password" type="password" :label="__('New password')" autocomplete="new-password" required />
        <x-ui.input name="password_confirmation" type="password" :label="__('Confirm password')" autocomplete="new-password" required />
        <x-ui.button class="w-full">{{ __('Reset password') }}</x-ui.button>
    </form>
</x-layouts.auth>
