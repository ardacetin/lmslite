<x-layouts.auth :title="__('Verify your email')" noindex>
    <x-slot:heading>{{ __('Check your inbox') }}</x-slot:heading>
    <x-slot:subheading>{{ __('We sent a verification link to :email. Click it to start using your account.', ['email' => auth()->user()->email]) }}</x-slot:subheading>

    <div class="flex flex-col gap-4">
        <div class="flex items-start gap-3 rounded-2lg bg-background-secondary-default p-3">
            <i class="ri-mail-send-line mt-0.5 text-[20px] text-accent-600" aria-hidden="true"></i>
            <p class="text-body-2-regular text-text-secondary">{{ __('The link is valid for 24 hours. If you cannot find the email, check your spam folder or send a new link.') }}</p>
        </div>
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-ui.button class="w-full" icon="ri-refresh-line">{{ __('Send a new verification link') }}</x-ui.button>
        </form>
        <div class="flex items-center justify-between">
            <a href="{{ route('settings.profile') }}" class="text-body-medium text-accent-600 hover:underline">{{ __('Change email address') }}</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-body-medium text-text-secondary hover:text-text-primary hover:underline">{{ __('Log out') }}</button>
            </form>
        </div>
    </div>
</x-layouts.auth>
