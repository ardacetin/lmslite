<x-layouts.auth :title="__('Email preferences')">
    <x-slot:heading>{{ $user->email_opt_out ? __('You are unsubscribed') : __('You are subscribed again') }}</x-slot:heading>
    <x-slot:subheading>
        {{ $user->email_opt_out ? __('You will no longer receive enrollment suggestions and course reminders. Important account emails are still sent.') : __('You will receive enrollment suggestions and course reminders again.') }}
    </x-slot:subheading>
    <form method="POST" action="{{ request()->fullUrl() }}" class="flex flex-col gap-3">
        @csrf
        <input type="hidden" name="resubscribe" value="{{ $user->email_opt_out ? 1 : 0 }}">
        <x-ui.button :variant="$user->email_opt_out ? 'secondary' : 'ghost'" class="w-full">{{ $user->email_opt_out ? __('Subscribe again') : __('Unsubscribe') }}</x-ui.button>
        <x-ui.button :href="route('home')" variant="ghost" class="w-full">{{ __('Go to homepage') }}</x-ui.button>
    </form>
</x-layouts.auth>
