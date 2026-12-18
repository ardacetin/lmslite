<x-layouts.app :title="__('Newsletter')" width="max-w-5xl">
    @include('studio.newsletter._header', ['active' => 'campaigns'])

    <div class="mt-5 grid gap-3 sm:grid-cols-3">
        <x-ui.stat-card :label="__('Subscribers')" :value="number_format($counts['subscribed'] ?? 0)" icon="ri-user-follow-line" />
        <x-ui.stat-card :label="__('Awaiting confirmation')" :value="number_format($counts['pending'] ?? 0)" icon="ri-mail-unread-line" />
        <x-ui.stat-card :label="__('Unsubscribed')" :value="number_format($counts['unsubscribed'] ?? 0)" icon="ri-user-unfollow-line" />
    </div>

    <x-ui.card :padding="false" class="mt-5">
        @if ($campaigns->isEmpty())
            <x-ui.empty icon="ri-mail-send-line" :title="__('No campaigns yet')" :description="__('Write your first newsletter, or publish a course: its announcement email is prepared here for you.')">
                <x-ui.button :href="route('studio.newsletter.create')" icon="ri-add-line">{{ __('New campaign') }}</x-ui.button>
            </x-ui.empty>
        @else
            <div class="divide-y divide-separator-border">
                @foreach ($campaigns as $c)
                    <div class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ $c->status === 'draft' ? route('studio.newsletter.edit', $c) : route('studio.newsletter.show', $c) }}" class="truncate text-body-semibold text-text-primary hover:underline">{{ $c->subject }}</a>
                                <x-ui.chip :color="$c->statusColor()">{{ $c->statusLabel() }}</x-ui.chip>
                                @if ($c->course)<x-ui.chip color="blue" icon="ri-book-open-line">{{ __('New course') }}</x-ui.chip>@endif
                            </div>
                            <p class="mt-1 text-caption-1-regular text-text-tertiary">
                                @switch($c->status)
                                    @case('scheduled') {{ __('Goes out on :date', ['date' => $c->scheduled_at->translatedFormat('d M Y H:i')]) }} @break
                                    @case('sending') {{ __(':sent of :total sent', ['sent' => $c->sent_count, 'total' => $c->recipients_count]) }} @break
                                    @case('sent') {{ __('Sent to :count on :date', ['count' => $c->sent_count, 'date' => $c->finished_at?->translatedFormat('d M Y H:i')]) }}@if ($c->failed_count) · <span class="text-text-error-primary">{{ trans_choice(':count failed|:count failed', $c->failed_count) }}</span>@endif @break
                                    @case('cancelled') {{ __('Stopped after :count emails', ['count' => $c->sent_count]) }} @break
                                    @default {{ __('Last edited :time', ['time' => $c->updated_at->diffForHumans()]) }}
                                @endswitch
                            </p>
                        </div>
                        @if ($c->status === 'sending')
                            <x-ui.progress :value="$c->progress()" class="sm:w-40" />
                        @endif
                        <div class="flex shrink-0 items-center gap-2">
                            @if ($c->status === 'draft')
                                <x-ui.button :href="route('studio.newsletter.edit', $c)" variant="secondary" size="small" icon="ri-edit-line">{{ __('Edit') }}</x-ui.button>
                            @else
                                <x-ui.button :href="route('studio.newsletter.show', $c)" variant="secondary" size="small" icon="ri-eye-line">{{ __('View') }}</x-ui.button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>
    {{ $campaigns->links() }}
</x-layouts.app>
