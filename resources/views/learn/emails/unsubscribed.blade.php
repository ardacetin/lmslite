@php
    $optedOut = $user->email_opt_out;
    // Instructors also get the weekly summary, which the same choice covers.
    $teaches = $user->instructedCourses()->exists();
    $offText = $teaches ? __('You will no longer receive reminders, course announcements and weekly summaries by email. Important account emails are still sent.') : __('You will no longer receive enrollment suggestions, course reminders and course announcements by email. Important account emails are still sent.');
@endphp
<x-layouts.auth :title="__('Email preferences')" noindex>
    @if (! $changed && ! $optedOut)
        {{-- Opened from an email: confirm before changing anything. --}}
        <x-slot:heading>{{ __('Unsubscribe from reminder and announcement emails') }}</x-slot:heading>
        <x-slot:subheading>{{ $offText }}</x-slot:subheading>
    @else
        <x-slot:heading>{{ $optedOut ? __('You are unsubscribed') : __('You are subscribed again') }}</x-slot:heading>
        <x-slot:subheading>
            {{ $optedOut ? $offText : ($teaches ? __('You will receive reminders, course announcements and weekly summaries by email again.') : __('You will receive enrollment suggestions, course reminders and course announcements by email again.')) }}
        </x-slot:subheading>
    @endif
    <form method="POST" action="{{ request()->fullUrl() }}" class="flex flex-col gap-3">
        @csrf
        <input type="hidden" name="resubscribe" value="{{ $optedOut ? 1 : 0 }}">
        <x-ui.button :variant="$optedOut ? 'secondary' : 'primary'" class="w-full">{{ $optedOut ? __('Subscribe again') : __('Unsubscribe') }}</x-ui.button>
        <x-ui.button :href="route('home')" variant="ghost" class="w-full">{{ __('Go to homepage') }}</x-ui.button>
    </form>
</x-layouts.auth>
