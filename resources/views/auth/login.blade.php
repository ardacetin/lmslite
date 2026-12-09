<x-layouts.auth :title="__('Log in')" :description="__('Log in to :site to continue your courses, batches and certificates.', ['site' => $lmsSettings['site_name']])">
    <x-slot:heading>{{ __('Welcome back') }}</x-slot:heading>
    <x-slot:subheading>{{ __('Log in to continue learning.') }}</x-slot:subheading>

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf
        <x-ui.input name="email" type="email" :label="__('Email')" autocomplete="email" required autofocus />
        <x-ui.input name="password" type="password" :label="__('Password')" autocomplete="current-password" required />
        <div class="flex items-center justify-between">
            <x-ui.checkbox name="remember" :label="__('Remember me')" />
            <a href="{{ route('password.request') }}" class="text-body-medium text-accent-600 hover:underline">{{ __('Forgot password?') }}</a>
        </div>
        <x-ui.button class="w-full">{{ __('Log in') }}</x-ui.button>
    </form>

    @if ($lmsSettings['allow_signup'])
        <x-slot:footer>
            {{ __("Don't have an account?") }} <a href="{{ route('register') }}" class="text-body-medium text-accent-600 hover:underline">{{ __('Sign up') }}</a>
        </x-slot:footer>
    @endif
</x-layouts.auth>
