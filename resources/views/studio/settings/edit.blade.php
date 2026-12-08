<x-layouts.app :title="__('Settings')" width="max-w-3xl">
    <x-ui.page-header :title="__('Settings')" :description="__('Site-wide configuration.')" />
    <form method="POST" action="{{ route('studio.settings.update') }}" enctype="multipart/form-data" class="mt-6 flex flex-col gap-5">
        @csrf @method('PUT')
        <x-ui.card :title="__('Branding')">
            <div class="flex flex-col gap-4">
                <x-ui.input name="site_name" :label="__('Site name')" :value="$values['site_name']" required />
                <x-ui.input name="site_tagline" :label="__('Tagline')" :value="$values['site_tagline']" />
                <x-ui.input name="site_url" type="url" :label="__('Site address')" :value="$values['site_url']" placeholder="https://lms.example.com" :hint="__('Used for links in emails. Detected automatically on the first visit.')" />
                <x-ui.input name="contact_email" type="email" :label="__('Contact email')" :value="$values['contact_email']" />
                <x-ui.field :label="__('Logo')" name="logo">
                    @if ($values['logo'])<img src="{{ Storage::disk('public')->url($values['logo']) }}" alt="" class="mb-2 h-10 w-auto"><x-ui.checkbox name="remove_logo" :label="__('Remove logo')" />@endif
                    <input type="file" name="logo" accept="image/*" class="block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                </x-ui.field>
            </div>
        </x-ui.card>
        <x-ui.card :title="__('Access')">
            <div class="flex flex-col gap-4">
                <x-ui.switch name="allow_signup" :checked="$values['allow_signup']" :label="__('Allow sign up')" :description="__('Anyone can create an account.')" />
                <x-ui.switch name="require_email_verification" :checked="$values['require_email_verification']" :label="__('Require email verification')"
                    :description="__('New learners confirm their address with a link before they can enroll. Existing accounts and accounts created by admins are already verified.')" />
                @if ($values['require_email_verification'] && ! \App\Support\MailSettings::configured())
                    <x-ui.notification type="info">{!! __('Verification starts once email sending is set up under :link. Until then nobody is asked to verify.', ['link' => '<a href="'.route('studio.emails.index').'" class="underline">'.e(__('Emails')).'</a>']) !!}</x-ui.notification>
                @endif
                <x-ui.switch name="allow_guest_access" :checked="$values['allow_guest_access']" :label="__('Guest access to previews')" :description="__('Visitors can open free preview lessons without logging in.')" />
                <x-ui.select name="default_locale" :label="__('Default language')" :options="['tr' => 'Türkçe', 'en' => 'English']" :value="$values['default_locale']" />
            </div>
        </x-ui.card>
        <x-ui.card :title="__('Sidebar')">
            <div class="flex flex-col gap-4">
                <x-ui.switch name="show_batches" :checked="$values['show_batches']" :label="__('Batches')" />
                <x-ui.switch name="show_programs" :checked="$values['show_programs']" :label="__('Programs')" />
                <x-ui.switch name="show_certificates" :checked="$values['show_certificates']" :label="__('Certificates')" />
                <x-ui.switch name="show_blog" :checked="$values['show_blog']" :label="__('Blog')" />
            </div>
        </x-ui.card>
        <x-ui.card :title="__('Certificates')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.input name="certificate_signatory" :label="__('Signatory name')" :value="$values['certificate_signatory']" />
                <x-ui.input name="certificate_signatory_title" :label="__('Signatory title')" :value="$values['certificate_signatory_title']" />
            </div>
            <x-slot:footer><x-ui.button icon="ri-save-line">{{ __('Save settings') }}</x-ui.button></x-slot:footer>
        </x-ui.card>
    </form>
</x-layouts.app>
