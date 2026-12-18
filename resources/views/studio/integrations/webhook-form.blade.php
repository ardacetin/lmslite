@php $editing = $webhook->exists; $title = $editing ? __('Edit webhook') : __('New webhook'); @endphp
<x-layouts.app :title="$title" width="max-w-4xl">
    <x-ui.page-header :title="$title">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('API & webhooks') => route('studio.integrations.index'), $title => null]" /></x-slot:breadcrumb>
        @if ($editing)
            <x-slot:actions>
                <x-ui.confirm-form :action="route('studio.integrations.webhooks.test', $webhook)">
                    <x-ui.button variant="secondary" icon="ri-send-plane-line">{{ __('Send test') }}</x-ui.button>
                </x-ui.confirm-form>
                <x-ui.confirm-form :action="route('studio.integrations.webhooks.destroy', $webhook)" method="DELETE" :confirm="__('Delete this webhook and its delivery log?')">
                    <x-ui.button variant="secondary" icon="ri-delete-bin-line">{{ __('Delete') }}</x-ui.button>
                </x-ui.confirm-form>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if ($editing && ! $webhook->active && $webhook->auto_disabled_at)
        <x-ui.notification type="error" class="mt-5">
            {{ __('This webhook was turned off on :date after :count failed deliveries in a row. Fix the endpoint, send a test, then turn it back on.', ['date' => $webhook->auto_disabled_at->translatedFormat('d M Y H:i'), 'count' => $webhook->failure_count]) }}
        </x-ui.notification>
    @endif

    <form data-unsaved method="POST" action="{{ $editing ? route('studio.integrations.webhooks.update', $webhook) : route('studio.integrations.webhooks.store') }}" class="mt-6">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-ui.card>
            <div class="flex flex-col gap-4">
                <x-ui.input type="url" name="url" :label="__('Endpoint address')" :value="$webhook->url" required maxlength="2000" placeholder="https://example.com/webhooks/lms"
                            :hint="__('A public http:// or https:// address. Addresses on a private or local network are refused.')" />

                <x-ui.field :label="__('Events')" name="events" required>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach (\App\Models\Webhook::eventOptions() as $event => $label)
                            <x-ui.checkbox name="events[]" :value="$event" :checked="in_array($event, $webhook->events ?? [], true)" :label="$label" :description="$event" />
                        @endforeach
                    </div>
                </x-ui.field>

                <x-ui.divider />
                <x-ui.switch name="active" :checked="$webhook->active" :label="__('Active')" :description="__('Turned-off webhooks keep their settings but receive nothing.')" />

                @if ($editing)
                    <x-ui.divider />
                    <x-ui.field :label="__('Signing secret')" :hint="__('Each delivery carries an X-LMS-Signature header: sha256= followed by the HMAC-SHA256 of the request body with this secret.')">
                        @include('studio.integrations._copy', ['value' => $webhook->secret, 'label' => __('Signing secret')])
                    </x-ui.field>
                    <x-ui.switch name="rotate_secret" :label="__('Create a new secret when saving')" :description="__('The old secret stops working at once.')" />
                @endif
            </div>
            <x-slot:footer>
                <x-ui.button :href="route('studio.integrations.index')" variant="secondary">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button icon="ri-save-line">{{ $editing ? __('Save') : __('Add webhook') }}</x-ui.button>
            </x-slot:footer>
        </x-ui.card>
    </form>

    @if ($editing)
        <x-ui.card class="mt-6" :title="__('Recent deliveries')" :description="__('The last :count deliveries are kept.', ['count' => \App\Models\Webhook::KEEP_DELIVERIES])" :padding="false">
            @if ($deliveries->isEmpty())
                <x-ui.empty icon="ri-send-plane-line" :title="__('Nothing sent yet')" :description="__('Use Send test to check the endpoint.')" />
            @else
                <x-ui.table>
                    <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('Event') }}</th><th>{{ __('Status') }}</th><th>{{ __('Duration') }}</th><th>{{ __('Response') }}</th></x-slot:head>
                    @foreach ($deliveries as $delivery)
                        <tr>
                            <td class="whitespace-nowrap text-text-secondary">{{ $delivery->created_at->translatedFormat('d M H:i:s') }}</td>
                            <td><code class="font-mono text-caption-1-medium text-text-primary">{{ $delivery->event }}</code></td>
                            <td><x-ui.chip :color="$delivery->succeeded() ? 'green' : 'red'">{{ $delivery->response_code ?? __('Error') }}</x-ui.chip></td>
                            <td class="whitespace-nowrap text-text-secondary">{{ __(':ms ms', ['ms' => $delivery->duration_ms]) }}</td>
                            <td><div class="max-w-72 truncate font-mono text-caption-1-regular text-text-tertiary" title="{{ $delivery->response }}">{{ $delivery->response ?: '—' }}</div></td>
                        </tr>
                    @endforeach
                </x-ui.table>
            @endif
        </x-ui.card>
    @endif
</x-layouts.app>
