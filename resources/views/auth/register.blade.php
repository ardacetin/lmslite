<x-layouts.auth :title="__('Sign up')">
    <x-slot:heading>{{ __('Create your account') }}</x-slot:heading>
    <x-slot:subheading>{{ __('Start learning in minutes.') }}</x-slot:subheading>

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
        @csrf
        <x-ui.input name="name" :label="__('Full name')" autocomplete="name" required autofocus />
        <x-ui.input name="email" type="email" :label="__('Email')" autocomplete="email" required />
        <x-ui.input name="password" type="password" :label="__('Password')" autocomplete="new-password" required />
        <x-ui.input name="password_confirmation" type="password" :label="__('Confirm password')" autocomplete="new-password" required />
        <x-ui.button class="w-full">{{ __('Sign up') }}</x-ui.button>
    </form>

    <x-slot:footer>
        {{ __('Already have an account?') }} <a href="{{ route('login') }}" class="text-body-medium text-accent-600 hover:underline">{{ __('Log in') }}</a>
    </x-slot:footer>
</x-layouts.auth>
