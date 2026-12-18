{{-- Newsletter section header + tabs. Expects $active. --}}
<x-ui.page-header :title="__('Newsletter')" :description="__('Emails to everyone who subscribed, such as news of a new course.')">
    <x-slot:actions><x-ui.button :href="route('studio.newsletter.create')" icon="ri-add-line">{{ __('New campaign') }}</x-ui.button></x-slot:actions>
</x-ui.page-header>
@unless ($lmsSettings['mail_enabled'])
    <x-ui.notification type="info" class="mt-5">{{ __('Mail sending is off, so campaigns wait and nothing is delivered.') }} <a href="{{ route('studio.emails.index') }}" class="underline">{{ __('Turn it on under Settings → Emails.') }}</a></x-ui.notification>
@endunless
@unless ($lmsSettings['newsletter_enabled'])
    <x-ui.notification type="info" class="mt-5">{{ __('The newsletter is turned off: the sign-up form is hidden and new courses do not create emails.') }}</x-ui.notification>
@endunless
<x-ui.tabs class="mt-5" :items="[
    ['label' => __('Campaigns'), 'href' => route('studio.newsletter.index'), 'active' => $active === 'campaigns'],
    ['label' => __('Subscribers'), 'href' => route('studio.newsletter.subscribers'), 'active' => $active === 'subscribers', 'count' => \App\Models\NewsletterSubscriber::subscribed()->count()],
    ['label' => __('Settings'), 'href' => route('studio.newsletter.settings'), 'active' => $active === 'settings'],
]" />
