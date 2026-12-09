<x-layouts.auth :title="__('Forgot password')" :description="__('Get a link to reset your :site password.', ['site' => $lmsSettings['site_name']])">
    <x-slot:heading>{{ __('Forgot your password?') }}</x-slot:heading>
    <x-slot:subheading>{{ __('We will email you a link to reset it.') }}</x-slot:subheading>

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf
        <x-ui.input name="email" type="email" :label="__('Email')" autocomplete="email" required autofocus />
        <x-ui.button class="w-full">{{ __('Email password reset link') }}</x-ui.button>
    </form>

    <x-slot:footer>
        <a href="{{ route('login') }}" class="text-body-medium text-accent-600 hover:underline">{{ __('Back to log in') }}</a>
    </x-slot:footer>
</x-layouts.auth>
