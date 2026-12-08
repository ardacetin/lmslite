<x-layouts.app :title="__('Emails')" width="max-w-5xl">
    <x-ui.page-header :title="__('Emails')" :description="__('Automatic emails to learners and the mail server they are sent through.')">
        <x-slot:actions><x-ui.button :href="route('studio.emails.logs')" variant="secondary" icon="ri-history-line">{{ __('Sent emails') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    @unless ($settings['mail_enabled'])
        <x-ui.notification type="info" class="mt-5">{{ __('Mail sending is off. Emails are written to the application log until you set up SMTP or Resend below and turn sending on.') }}</x-ui.notification>
    @endunless

    <x-ui.card :title="__('Automatic emails')" :padding="false" class="mt-5">
        <div class="divide-y divide-separator-border">
            @foreach ($templates as $t)
                @php $s = $stats[$t->key->value] ?? collect(); @endphp
                <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('studio.emails.edit', $t) }}" class="text-body-semibold text-text-primary hover:underline">{{ $t->key->label() }}</a>
                            @if ($t->key->isRequired())<x-ui.chip :color="$verificationOn ? 'green' : 'neutral'" icon="ri-shield-check-line">{{ $verificationOn ? __('Active') : __('Used when verification is on') }}</x-ui.chip>
                            @elseif ($t->enabled)<x-ui.chip color="green">{{ __('Active') }}</x-ui.chip>@else<x-ui.chip>{{ __('Disabled') }}</x-ui.chip>@endif
                            @if ($t->key->isScheduled())<x-ui.chip color="blue" icon="ri-time-line">{{ trans_choice(':count day|:count days', $t->delay_days ?? 0) }}</x-ui.chip>@endif
                        </div>
                        <p class="mt-0.5 text-body-2-regular text-text-secondary">{{ $t->key->description() }}</p>
                        <p class="mt-1 truncate text-caption-1-regular text-text-tertiary">{{ __('Subject') }}: {{ $t->subject }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="text-caption-1-medium text-text-tertiary" title="{{ __('Last 30 days') }}">{{ trans_choice(':count sent|:count sent', $s['sent'] ?? 0) }}@if (($s['failed'] ?? 0) > 0) · <span class="text-text-error-primary">{{ trans_choice(':count failed|:count failed', $s['failed']) }}</span>@endif</span>
                        @unless ($t->key->isRequired())<x-ui.confirm-form :action="route('studio.emails.toggle', $t)"><x-ui.button variant="ghost" size="small" :icon="$t->enabled ? 'ri-toggle-fill' : 'ri-toggle-line'">{{ $t->enabled ? __('Turn off') : __('Turn on') }}</x-ui.button></x-ui.confirm-form>@endunless
                        <x-ui.button :href="route('studio.emails.edit', $t)" variant="secondary" size="small" icon="ri-edit-line">{{ __('Edit') }}</x-ui.button>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    @php
        $driver = old('mail_driver', $settings['mail_driver'] ?? 'smtp');
        $presetData = collect($presets)->map(fn ($p) => ['host' => $p[1], 'port' => $p[2], 'encryption' => $p[3]]);
    @endphp
    <form method="POST" action="{{ route('studio.emails.settings') }}" class="mt-5"
        x-data="{ driver: @js($driver), presets: @js($presetData), usePreset(key) { const p = this.presets[key]; if (! p) return; document.getElementById('mail_host').value = p.host; document.getElementById('mail_port').value = p.port; document.getElementById('mail_encryption').value = p.encryption; } }">
        @csrf @method('PUT')
        <x-ui.card :title="__('Mail delivery')" :description="__('Choose how emails leave the site: through any SMTP server or through Resend.')">
            <div class="flex flex-col gap-5">
                <x-ui.switch name="mail_enabled" :checked="$settings['mail_enabled']" :label="__('Send emails')" :description="__('When off, emails are only written to the log.')" />

                <fieldset>
                    <legend class="mb-2 text-body-medium text-text-primary">{{ __('Provider') }}</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (['smtp' => ['SMTP', 'ri-server-line', __('Hostinger Email, Google Workspace, Microsoft 365, Amazon SES or any other mail server.')], 'resend' => ['Resend', 'ri-send-plane-line', __('Email API for developers. Needs only an API key and a verified domain.')]] as $value => [$label, $icon, $text])
                            <label class="flex cursor-pointer gap-3 rounded-2lg p-3 ring-2 ring-inset transition-[box-shadow,background-color] duration-150"
                                :class="driver === '{{ $value }}' ? 'ring-accent-600 bg-background-secondary-default' : 'ring-border-button-default hover:ring-border-button-hover'">
                                <input type="radio" name="mail_driver" value="{{ $value }}" x-model="driver" class="sr-only" @checked($driver === $value)>
                                <i class="{{ $icon }} mt-0.5 text-[20px] text-foreground-icon-secondary" aria-hidden="true"></i>
                                <span class="min-w-0">
                                    <span class="block text-body-semibold text-text-primary">{{ $label }}</span>
                                    <span class="block text-caption-1-regular text-text-secondary">{{ $text }}</span>
                                </span>
                                <i class="ri-checkbox-circle-fill ms-auto text-[18px] text-accent-600" x-show="driver === '{{ $value }}'" aria-hidden="true"></i>
                            </label>
                        @endforeach
                    </div>
                    @error('mail_driver')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
                </fieldset>

                <div x-show="driver === 'smtp'" @if ($driver !== 'smtp') x-cloak @endif class="flex flex-col gap-4">
                    <x-ui.select :label="__('Quick setup')" :placeholder="__('Choose your email provider…')" :options="collect($presets)->map(fn ($p) => $p[0])->all()" x-on:change="usePreset($event.target.value)" id="mail_preset" :hint="__('Fills in the server, port and encryption. Your username and password still come from your provider.')" />
                    <div class="grid gap-4 sm:grid-cols-3">
                        <x-ui.input name="mail_host" :label="__('SMTP server')" :value="$settings['mail_host']" placeholder="smtp.hostinger.com" class="sm:col-span-2" />
                        <x-ui.input name="mail_port" type="number" :label="__('Port')" :value="$settings['mail_port']" placeholder="587" />
                        <x-ui.select name="mail_encryption" :label="__('Encryption')" :value="$settings['mail_encryption']" :options="['tls' => 'TLS (587)', 'ssl' => 'SSL (465)', 'none' => __('None')]" />
                        <x-ui.input name="mail_username" :label="__('Username')" :value="$settings['mail_username']" autocomplete="off" />
                        <x-ui.input name="mail_password" type="password" :label="__('Password')" autocomplete="new-password" :placeholder="$hasPassword ? '••••••••' : ''" :hint="$hasPassword ? __('Saved. Leave empty to keep it.') : null" />
                    </div>
                    @if ($hasPassword)<x-ui.checkbox name="remove_password" :label="__('Remove saved password')" />@endif
                </div>

                <div x-show="driver === 'resend'" @if ($driver !== 'resend') x-cloak @endif class="flex flex-col gap-4">
                    <x-ui.input name="resend_api_key" type="password" :label="__('Resend API key')" autocomplete="new-password" :placeholder="$hasResendKey ? 're_••••••••' : 're_…'" :hint="$hasResendKey ? __('Saved. Leave empty to keep it.') : __('Create one in Resend under API Keys. “Sending access” is enough.')" />
                    @if ($hasResendKey)<x-ui.checkbox name="remove_resend_key" :label="__('Remove saved API key')" />@endif
                    <x-ui.notification type="info">{{ __('The sender address must be on a domain you have verified in Resend (Domains → Add domain, then add the DNS records it shows).') }}</x-ui.notification>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="mail_from_address" type="email" :label="__('Sender address')" :value="$settings['mail_from_address']" placeholder="noreply@example.com" />
                    <x-ui.input name="mail_from_name" :label="__('Sender name')" :value="$settings['mail_from_name']" :placeholder="$settings['site_name']" />
                </div>
                <x-ui.hint>{{ __('Passwords and API keys are stored encrypted and are never shown again.') }}</x-ui.hint>
            </div>
            <x-slot:footer>
                <div class="me-auto flex flex-wrap items-center gap-x-4 gap-y-1">
                    <button type="submit" name="verify" value="1" class="text-body-medium text-accent-600 hover:underline">{{ __('Save and check connection') }}</button>
                    <button type="submit" form="test-mail" class="text-body-medium text-accent-600 hover:underline">{{ __('Send a test email to me') }}</button>
                </div>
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
