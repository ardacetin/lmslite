<x-layouts.auth :title="__('Newsletter')" noindex>
    @if ($state === 'ask')
        <x-slot:heading>{{ __('Unsubscribe from the newsletter') }}</x-slot:heading>
        <x-slot:subheading>{{ __(':email will no longer receive the newsletter, including new course emails.', ['email' => $subscriber->email]) }}</x-slot:subheading>
    @elseif ($state === 'unsubscribed')
        <x-slot:heading>{{ __('You are unsubscribed') }}</x-slot:heading>
        <x-slot:subheading>{{ __(':email will no longer receive the newsletter.', ['email' => $subscriber->email]) }}</x-slot:subheading>
    @else
        <x-slot:heading>{{ __('You are subscribed') }}</x-slot:heading>
        <x-slot:subheading>{{ __('We will email :email when there is news, such as a new course.', ['email' => $subscriber->email]) }}</x-slot:subheading>
    @endif

    <div class="flex flex-col gap-3">
        @if ($state === 'ask')
            <form method="POST" action="{{ route('newsletter.unsubscribe', $subscriber->token) }}">
                @csrf
                <x-ui.button class="w-full">{{ __('Unsubscribe') }}</x-ui.button>
            </form>
        @elseif ($state === 'unsubscribed')
            <form method="POST" action="{{ route('newsletter.unsubscribe', $subscriber->token) }}">
                @csrf
                <input type="hidden" name="resubscribe" value="1">
                <x-ui.button variant="secondary" class="w-full">{{ __('Subscribe again') }}</x-ui.button>
            </form>
        @else
            <x-ui.button :href="route('courses.index')" class="w-full">{{ __('Browse courses') }}</x-ui.button>
        @endif
        <x-ui.button :href="route('home')" variant="ghost" class="w-full">{{ __('Go to homepage') }}</x-ui.button>
    </div>
</x-layouts.auth>
