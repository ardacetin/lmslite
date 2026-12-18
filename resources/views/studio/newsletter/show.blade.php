<x-layouts.app :title="$campaign->subject" width="max-w-6xl">
    <x-ui.page-header :title="$campaign->subject">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Newsletter') => route('studio.newsletter.index'), $campaign->subject => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            @if ($campaign->status === 'scheduled')
                <x-ui.button :href="route('studio.newsletter.edit', $campaign)" variant="secondary" icon="ri-edit-line">{{ __('Edit') }}</x-ui.button>
            @endif
            @if (in_array($campaign->status, ['scheduled', 'sending'], true))
                <x-ui.confirm-form :action="route('studio.newsletter.cancel', $campaign)" :confirm="__('Stop sending this campaign? Subscribers who have not received it yet will not get it.')">
                    <x-ui.button variant="secondary" icon="ri-stop-circle-line">{{ __('Stop sending') }}</x-ui.button>
                </x-ui.confirm-form>
            @else
                <x-ui.confirm-form :action="route('studio.newsletter.destroy', $campaign)" method="DELETE" :confirm="__('Delete this campaign and its delivery log?')">
                    <x-ui.button variant="ghost" icon="ri-delete-bin-line">{{ __('Delete') }}</x-ui.button>
                </x-ui.confirm-form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_1fr]">
        <div class="flex flex-col gap-5">
            <x-ui.card :title="__('Delivery')"
                x-data="{
                    s: @js(['status' => $campaign->status, 'status_label' => $campaign->statusLabel(), 'sent' => $campaign->sent_count, 'failed' => $campaign->failed_count, 'total' => $campaign->recipients_count, 'progress' => $campaign->progress(), 'mail_enabled' => (bool) $lmsSettings['mail_enabled']]),
                    timer: null,
                    async tick() {
                        try {
                            const res = await fetch(@js(route('studio.newsletter.process', $campaign)), { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
                            if (res.ok) this.s = await res.json();
                        } catch (e) {}
                        if (! ['sending', 'scheduled'].includes(this.s.status)) clearInterval(this.timer);
                    },
                    init() { if (['sending', 'scheduled'].includes(this.s.status)) { this.timer = setInterval(() => this.tick(), 15000); this.tick(); } }
                }">
                <div class="flex flex-col gap-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.chip :color="$campaign->statusColor()"><span x-text="s.status_label">{{ $campaign->statusLabel() }}</span></x-ui.chip>
                        @if ($campaign->status === 'scheduled')
                            <span class="text-body-2-regular text-text-secondary">{{ __('Goes out on :date', ['date' => $campaign->scheduled_at->translatedFormat('d M Y H:i')]) }}</span>
                        @elseif ($campaign->started_at)
                            <span class="text-body-2-regular text-text-secondary">{{ __('Started :date', ['date' => $campaign->started_at->translatedFormat('d M Y H:i')]) }}@if ($campaign->finished_at) · {{ __('Finished :date', ['date' => $campaign->finished_at->translatedFormat('d M Y H:i')]) }}@endif</span>
                        @endif
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-background-tertiary-default" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="s.progress">
                        <div class="h-full rounded-full bg-accent-600 transition-[width] duration-500" :style="`width: ${s.progress}%`" style="width: {{ $campaign->progress() }}%"></div>
                    </div>
                    <dl class="grid grid-cols-3 gap-3 text-center">
                        <div><dt class="text-caption-1-regular text-text-tertiary">{{ __('Recipients') }}</dt><dd class="text-title-3-semibold tabular-nums text-text-primary" x-text="s.total">{{ $campaign->recipients_count }}</dd></div>
                        <div><dt class="text-caption-1-regular text-text-tertiary">{{ __('Sent') }}</dt><dd class="text-title-3-semibold tabular-nums text-text-primary" x-text="s.sent">{{ $campaign->sent_count }}</dd></div>
                        <div><dt class="text-caption-1-regular text-text-tertiary">{{ __('Failed') }}</dt><dd class="text-title-3-semibold tabular-nums text-text-primary" x-text="s.failed">{{ $campaign->failed_count }}</dd></div>
                    </dl>
                    <template x-if="s.status === 'sending'">
                        <p class="text-caption-1-regular text-text-tertiary">
                            <span x-show="s.mail_enabled">{{ __('Sending in batches of :size a minute. You can close this page; sending continues on its own while the site has visitors or a cron job runs.', ['size' => $lmsSettings['newsletter_batch_size']]) }}</span>
                            <span x-show="! s.mail_enabled" class="text-text-error-primary">{{ __('Mail sending is off, so this campaign is waiting. Turn it on under Settings → Emails.') }}</span>
                        </p>
                    </template>
                    @if ($campaign->course)
                        <p class="text-body-2-regular text-text-secondary">{{ __('Course') }}: <a href="{{ route('courses.show', $campaign->course) }}" class="text-accent-600 hover:underline" target="_blank">{{ $campaign->course->title }}</a></p>
                    @endif
                </div>
            </x-ui.card>

            @if ($failures->isNotEmpty())
                <x-ui.card :title="__('Failed deliveries')" :padding="false">
                    <x-ui.table size="sm">
                        <x-slot:head><th>{{ __('Email') }}</th><th>{{ __('Error') }}</th></x-slot:head>
                        @foreach ($failures as $f)
                            <tr><td class="whitespace-nowrap">{{ $f->subscriber?->email ?? '—' }}</td><td class="text-text-secondary"><span class="line-clamp-2" title="{{ $f->error }}">{{ $f->error }}</span></td></tr>
                        @endforeach
                    </x-ui.table>
                </x-ui.card>
            @endif
        </div>
        <div class="lg:sticky lg:top-16 lg:self-start">
            <x-ui.card :title="__('Email')" :padding="false">
                <iframe srcdoc="{{ $html }}" class="h-[680px] w-full rounded-b-2xl bg-[#f5f5f7]" sandbox title="{{ __('Email') }}"></iframe>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
