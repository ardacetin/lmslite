<x-layouts.app :title="__('Emails')" width="max-w-5xl">
    <x-ui.page-header :title="__('Emails')" :description="__('Automatic emails to learners and the mail server they are sent through.')">
        <x-slot:actions><x-ui.button :href="route('studio.emails.logs')" variant="secondary" icon="ri-history-line">{{ __('Sent emails') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @unless ($settings['mail_enabled'])
        <x-ui.notification type="info" class="mt-5">{{ __('Mail sending is off. Emails are written to the application log until you enter your SMTP details below and turn sending on.') }}</x-ui.notification>
    @endunless

    <x-ui.card :title="__('Automatic emails')" :padding="false" class="mt-5">
        <div class="divide-y divide-separator-border">
            @foreach ($templates as $t)
                @php $s = $stats[$t->key->value] ?? collect(); @endphp
                <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('studio.emails.edit', $t) }}" class="text-body-semibold text-text-primary hover:underline">{{ $t->key->label() }}</a>
                            @if ($t->enabled)<x-ui.chip color="green">{{ __('Active') }}</x-ui.chip>@else<x-ui.chip>{{ __('Disabled') }}</x-ui.chip>@endif
                            @if ($t->key->isScheduled())<x-ui.chip color="blue" icon="ri-time-line">{{ trans_choice(':count day|:count days', $t->delay_days ?? 0) }}</x-ui.chip>@endif
                        </div>
                        <p class="mt-0.5 text-body-2-regular text-text-secondary">{{ $t->key->description() }}</p>
                        <p class="mt-1 truncate text-caption-1-regular text-text-tertiary">{{ __('Subject') }}: {{ $t->subject }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="text-caption-1-medium text-text-tertiary" title="{{ __('Last 30 days') }}">{{ trans_choice(':count sent|:count sent', $s['sent'] ?? 0) }}@if (($s['failed'] ?? 0) > 0) · <span class="text-text-error-primary">{{ trans_choice(':count failed|:count failed', $s['failed']) }}</span>@endif</span>
                        <x-ui.confirm-form :action="route('studio.emails.toggle', $t)"><x-ui.button variant="ghost" size="small" :icon="$t->enabled ? 'ri-toggle-fill' : 'ri-toggle-line'">{{ $t->enabled ? __('Turn off') : __('Turn on') }}</x-ui.button></x-ui.confirm-form>
                        <x-ui.button :href="route('studio.emails.edit', $t)" variant="secondary" size="small" icon="ri-edit-line">{{ __('Edit') }}</x-ui.button>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    <form method="POST" action="{{ route('studio.emails.settings') }}" class="mt-5" x-data="{ on: @js((bool) old('mail_enabled', $settings['mail_enabled'])) }">
        @csrf @method('PUT')
        <x-ui.card :title="__('Mail server (SMTP)')" :description="__('Use the SMTP details from your email provider (e.g. Hostinger Email, Google Workspace, Amazon SES).')">
            <div class="flex flex-col gap-4">
                <div @click="$nextTick(() => on = $el.querySelector('input[type=hidden]').value === '1')">
                    <x-ui.switch name="mail_enabled" :checked="$settings['mail_enabled']" :label="__('Send emails')" :description="__('When off, emails are only written to the log.')" />
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-ui.input name="mail_host" :label="__('SMTP server')" :value="$settings['mail_host']" placeholder="smtp.hostinger.com" class="sm:col-span-2" />
                    <x-ui.input name="mail_port" type="number" :label="__('Port')" :value="$settings['mail_port']" placeholder="587" />
                    <x-ui.select name="mail_encryption" :label="__('Encryption')" :value="$settings['mail_encryption']" :options="['tls' => 'TLS (587)', 'ssl' => 'SSL (465)', 'none' => __('None')]" />
                    <x-ui.input name="mail_username" :label="__('Username')" :value="$settings['mail_username']" autocomplete="off" />
                    <x-ui.input name="mail_password" type="password" :label="__('Password')" autocomplete="new-password" :placeholder="$hasPassword ? '••••••••' : ''" :hint="$hasPassword ? __('Saved. Leave empty to keep it.') : null" />
                    <x-ui.input name="mail_from_address" type="email" :label="__('Sender address')" :value="$settings['mail_from_address']" placeholder="noreply@example.com" />
                    <x-ui.input name="mail_from_name" :label="__('Sender name')" :value="$settings['mail_from_name']" :placeholder="$settings['site_name']" class="sm:col-span-2" />
                </div>
                @if ($hasPassword)<x-ui.checkbox name="remove_password" :label="__('Remove saved password')" />@endif
                <x-ui.hint>{{ __('The password is stored encrypted and is never shown again.') }}</x-ui.hint>
            </div>
            <x-slot:footer>
                <button type="submit" form="test-mail" class="me-auto text-body-medium text-accent-600 hover:underline">{{ __('Send a test email to me') }}</button>
                <x-ui.button icon="ri-save-line">{{ __('Save settings') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.card>
    </form>
    <form id="test-mail" method="POST" action="{{ route('studio.emails.settings.test') }}">@csrf</form>

    <x-ui.card :title="__('Recent emails')" :padding="false" class="mt-5">
        <x-slot:actions><a href="{{ route('studio.emails.logs') }}" class="text-body-medium text-accent-600 hover:underline">{{ __('View all') }}</a></x-slot:actions>
        @include('studio.emails._logs', ['logs' => $logs])
    </x-ui.card>
</x-layouts.app>
