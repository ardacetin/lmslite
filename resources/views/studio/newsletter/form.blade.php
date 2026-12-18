@php
    $title = $campaign->exists ? $campaign->subject : __('New campaign');
    $action = $campaign->exists ? route('studio.newsletter.update', $campaign) : route('studio.newsletter.store');
@endphp
<x-layouts.app :title="$title" width="max-w-6xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Newsletter') => route('studio.newsletter.index'), $title => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            @if ($campaign->exists)
                <x-ui.chip :color="$campaign->statusColor()">{{ $campaign->statusLabel() }}</x-ui.chip>
                <x-ui.confirm-form :action="route('studio.newsletter.destroy', $campaign)" method="DELETE" :confirm="__('Delete this campaign?')">
                    <x-ui.button variant="ghost" icon="ri-delete-bin-line">{{ __('Delete') }}</x-ui.button>
                </x-ui.confirm-form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($campaign->status === 'scheduled')
        <x-ui.notification type="info" class="mt-5">{{ __('Scheduled for :date. Saving keeps the schedule; you can still change the content until then.', ['date' => $campaign->scheduled_at->translatedFormat('d M Y H:i')]) }}</x-ui.notification>
    @endif

    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_1fr]"
         x-data="{
            html: '',
            async refresh() {
                const form = new FormData($refs.form);
                form.delete('_method');
                const res = await fetch(@js(route('studio.newsletter.preview')), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: form });
                this.html = await res.text();
            },
            init() { this.refresh() }
         }">
        <form data-unsaved x-ref="form" method="POST" action="{{ $action }}" class="flex flex-col gap-5" @input.debounce.700ms="refresh()">
            @csrf
            @if ($campaign->exists) @method('PUT') @endif
            <input type="hidden" name="course_id" value="{{ $campaign->course_id }}">
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    @unless ($campaign->exists)
                        <x-ui.select :label="__('Start from a course')" :placeholder="__('Blank campaign')" :options="$courses->pluck('title', 'id')->all()" :value="$campaign->course_id"
                            onchange="window.location = '{{ route('studio.newsletter.create') }}' + (this.value ? '?course=' + this.value : '')"
                            :hint="__('Fills in the subject and text from the new course template in Settings.')" />
                    @endunless
                    <x-ui.input name="subject" :label="__('Subject')" :value="$campaign->subject" required maxlength="200" />
                    <x-ui.textarea name="body" :label="__('Content')" rows="14" :value="$campaign->body" required markdown />
                    <p class="text-caption-1-regular text-text-tertiary">
                        {{ __('Placeholders') }}: <code class="rounded bg-background-tertiary-default px-1 font-mono">&#123;&#123;name&#125;&#125;</code> {{ __('subscriber name') }},
                        <code class="rounded bg-background-tertiary-default px-1 font-mono">&#123;&#123;site_name&#125;&#125;</code>,
                        <code class="rounded bg-background-tertiary-default px-1 font-mono">&#123;&#123;courses_url&#125;&#125;</code> {{ __('link to all courses') }}.
                        {{ __('An unsubscribe link is added at the bottom of every email.') }}
                    </p>
                </div>
                <x-slot:footer>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.button name="action" value="save" variant="secondary" icon="ri-save-line">{{ __('Save draft') }}</x-ui.button>
                        <x-ui.button name="action" value="test" variant="secondary" icon="ri-flask-line">{{ __('Send a test to me') }}</x-ui.button>
                    </div>
                </x-slot:footer>
            </x-ui.card>

            <x-ui.card :title="__('Send')" :description="trans_choice('It goes to :count subscriber.|It goes to :count subscribers.', $recipients, ['count' => number_format($recipients)])">
                <div class="flex flex-col gap-4" x-data="{ when: @js($campaign->status === 'scheduled' ? 'later' : 'now') }">
                    <div class="flex flex-wrap gap-5">
                        <x-ui.radio name="when_choice" value="now" :checked="$campaign->status !== 'scheduled'" :label="__('Send now')" x-model="when" />
                        <x-ui.radio name="when_choice" value="later" :checked="$campaign->status === 'scheduled'" :label="__('Schedule')" x-model="when" />
                    </div>
                    <div x-show="when === 'later'" x-cloak>
                        <x-ui.input type="datetime-local" name="scheduled_at" :label="__('Send at')" :value="optional($campaign->scheduled_at)->format('Y-m-d\TH:i')" :min="now()->format('Y-m-d\TH:i')" />
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button x-show="when === 'now'" name="action" value="send" icon="ri-send-plane-fill" :disabled="$recipients === 0"
                            x-on:click="if (! confirm($el.dataset.confirm)) $event.preventDefault()" :data-confirm="trans_choice('Send this email to :count subscriber now?|Send this email to :count subscribers now?', $recipients, ['count' => number_format($recipients)])">{{ __('Send now') }}</x-ui.button>
                        <x-ui.button x-show="when === 'later'" x-cloak name="action" value="schedule" icon="ri-calendar-schedule-line">{{ __('Schedule') }}</x-ui.button>
                        @if ($campaign->status === 'scheduled')
                            <x-ui.button name="action" value="unschedule" variant="ghost" icon="ri-close-line">{{ __('Back to draft') }}</x-ui.button>
                        @endif
                    </div>
                    <p class="text-caption-1-regular text-text-tertiary">{{ __('Emails go out in small batches (:size a minute, set in Settings) so your mail provider does not block them.', ['size' => $lmsSettings['newsletter_batch_size']]) }}</p>
                </div>
            </x-ui.card>
        </form>
        <div class="lg:sticky lg:top-16 lg:self-start">
            <x-ui.card :title="__('Preview')" :padding="false">
                <iframe :srcdoc="html" class="h-[680px] w-full rounded-b-2xl bg-[#f5f5f7]" sandbox title="{{ __('Preview') }}"></iframe>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
