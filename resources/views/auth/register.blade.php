<x-layouts.auth :title="__('Sign up')" :description="__('Create a free :site account and start learning today.', ['site' => $lmsSettings['site_name']])">
    <x-slot:heading>{{ __('Create your account') }}</x-slot:heading>
    <x-slot:subheading>{{ __('Start learning in minutes.') }}</x-slot:subheading>

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
        @csrf
        <x-ui.input name="name" :label="__('Full name')" autocomplete="name" required autofocus />
        <x-ui.input name="email" type="email" :label="__('Email')" autocomplete="email" required />
        @foreach (\App\Support\SignupFields::active() as $field)
            @include('partials.signup-field', ['field' => $field, 'value' => null])
        @endforeach
        <x-ui.input name="password" type="password" :label="__('Password')" autocomplete="new-password" required />
        <x-ui.input name="password_confirmation" type="password" :label="__('Confirm password')" autocomplete="new-password" required />
        @if ($lmsSettings['newsletter_enabled'])
            <x-ui.checkbox name="newsletter" value="1" :label="__('Email me about new courses and news (newsletter)')" />
        @endif
        <x-ui.button class="w-full">{{ __('Sign up') }}</x-ui.button>
        @php $legal = \App\Support\LegalPages::links(); @endphp
        @if ($legal)
            @php $linked = collect($legal)->map(fn ($l) => '<a href="'.e($l['url']).'" target="_blank" class="text-text-secondary underline underline-offset-2 hover:text-text-primary">'.e($l['title']).'</a>')->implode(' '.__('and').' '); @endphp
            <p class="text-center text-caption-1-regular text-pretty text-text-tertiary">{!! __('By signing up you accept the :pages.', ['pages' => $linked]) !!}</p>
        @endif
    </form>

    <x-slot:footer>
        {{ __('Already have an account?') }} <a href="{{ route('login') }}" class="text-body-medium text-accent-600 hover:underline">{{ __('Log in') }}</a>
    </x-slot:footer>
</x-layouts.auth>
