<x-layouts.app :title="__('API & webhooks')" width="max-w-5xl">
    <x-ui.page-header :title="__('API & webhooks')" :description="__('Connect HR, CRM and other systems: they read and update data with an API token, and webhooks tell them when something happens.')">
        <x-slot:actions>
            <x-ui.button :href="route('studio.integrations.docs')" variant="secondary" icon="ri-book-open-line">{{ __('API reference') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($newToken = session('new_token'))
        <x-ui.card class="mt-6 ring-2 ring-accent-500" :title="__('Copy your new token: :name', ['name' => $newToken['name']])" :description="__('It is shown only once. Store it somewhere safe; if it is lost, revoke it and create a new one.')">
            @include('studio.integrations._copy', ['value' => $newToken['token'], 'label' => __('API token')])
        </x-ui.card>
    @endif

    <x-ui.card class="mt-6" :title="__('API tokens')" :description="__('Each token works for the whole site. Give every integration its own token so you can revoke it on its own.')" :padding="false">
        <x-slot:actions>
            <x-ui.button type="button" size="small" icon="ri-add-line" x-data x-on:click="$dispatch('open-modal', 'new-token')">{{ __('New token') }}</x-ui.button>
        </x-slot:actions>
        @if ($tokens->isEmpty())
            <x-ui.empty icon="ri-key-2-line" :title="__('No API tokens yet')" :description="__('Create a token to let another system use the API.')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Name') }}</th><th>{{ __('Permissions') }}</th><th>{{ __('Last used') }}</th><th>{{ __('Expires') }}</th><th>{{ __('Status') }}</th><th><span class="sr-only">{{ __('Actions') }}</span></th></x-slot:head>
                @foreach ($tokens as $token)
                    <tr>
                        <td>
                            <div class="text-body-medium text-text-primary">{{ $token->name }}</div>
                            <div class="text-caption-1-regular text-text-tertiary">{{ __('Created :date by :name', ['date' => $token->created_at->translatedFormat('d M Y'), 'name' => $token->creator?->name ?? '—']) }}</div>
                        </td>
                        <td><div class="flex flex-wrap gap-1">
                            @foreach ($token->abilities as $ability)
                                <x-ui.chip :color="$ability === 'write' ? 'orange' : 'blue'">{{ $ability === 'write' ? __('Write') : __('Read') }}</x-ui.chip>
                            @endforeach
                        </div></td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $token->last_used_at?->diffForHumans() ?? __('Never') }}</td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $token->expires_at?->translatedFormat('d M Y') ?? __('Never') }}</td>
                        <td>
                            @if ($token->isRevoked())
                                <x-ui.chip color="red">{{ __('Revoked') }}</x-ui.chip>
                            @elseif ($token->isExpired())
                                <x-ui.chip color="yellow">{{ __('Expired') }}</x-ui.chip>
                            @else
                                <x-ui.chip color="green">{{ __('Active') }}</x-ui.chip>
                            @endif
                        </td>
                        <td class="text-end">
                            @unless ($token->isRevoked())
                                <x-ui.confirm-form :action="route('studio.integrations.tokens.revoke', $token)" method="DELETE" :confirm="__('Revoke this token? Integrations using it stop working at once.')">
                                    <x-ui.button variant="ghost" size="small" icon="ri-forbid-line">{{ __('Revoke') }}</x-ui.button>
                                </x-ui.confirm-form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    <x-ui.card class="mt-6" :title="__('Webhooks')" :description="__('We send a signed POST request to these addresses when the events you choose happen.')" :padding="false">
        <x-slot:actions>
            <x-ui.button :href="route('studio.integrations.webhooks.create')" size="small" icon="ri-add-line">{{ __('New webhook') }}</x-ui.button>
        </x-slot:actions>
        @if ($webhooks->isEmpty())
            <x-ui.empty icon="ri-webhook-line" :title="__('No webhooks yet')" :description="__('Add a webhook to notify another system about enrollments, completions and more.')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Address') }}</th><th>{{ __('Events') }}</th><th>{{ __('Status') }}</th><th>{{ __('Last delivery') }}</th><th><span class="sr-only">{{ __('Actions') }}</span></th></x-slot:head>
                @foreach ($webhooks as $webhook)
                    <tr>
                        <td><a href="{{ route('studio.integrations.webhooks.edit', $webhook) }}" class="block max-w-80 truncate font-mono text-body-2-regular text-text-primary hover:underline">{{ $webhook->url }}</a></td>
                        <td class="whitespace-nowrap text-text-secondary">{{ trans_choice(':count event|:count events', count($webhook->events)) }}</td>
                        <td>@include('studio.integrations._webhook-status', ['webhook' => $webhook])</td>
                        <td class="whitespace-nowrap text-text-secondary">
                            @if ($webhook->last_delivered_at)
                                <x-ui.chip :color="$webhook->last_status === 'success' ? 'green' : 'red'">{{ $webhook->last_response_code ?? __('Error') }}</x-ui.chip>
                                <span class="ms-1 text-caption-1-regular">{{ $webhook->last_delivered_at->diffForHumans() }}</span>
                            @else
                                {{ __('Never') }}
                            @endif
                        </td>
                        <td class="text-end"><x-ui.button :href="route('studio.integrations.webhooks.edit', $webhook)" variant="ghost" size="small" icon="ri-edit-line" icon-only>{{ __('Edit') }}</x-ui.button></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>

    <x-ui.modal name="new-token" :title="__('New API token')" :show="$errors->hasAny(['name', 'abilities', 'abilities.*', 'expires_at'])">
        <form method="POST" action="{{ route('studio.integrations.tokens.store') }}" class="flex flex-col gap-4">
            @csrf
            <x-ui.input name="name" :label="__('Name')" required maxlength="100" :placeholder="__('e.g. HR system')" />
            <x-ui.field :label="__('Permissions')" name="abilities" required>
                <div class="flex flex-col gap-2">
                    <x-ui.checkbox name="abilities[]" value="read" :checked="true" :label="__('Read')" :description="__('List users, courses, enrollments, progress and certificates.')" />
                    <x-ui.checkbox name="abilities[]" value="write" :label="__('Write')" :description="__('Create learners, and enroll or remove them from courses.')" />
                </div>
            </x-ui.field>
            <x-ui.input type="date" name="expires_at" :label="__('Expires on')" :hint="__('Optional. Leave empty for a token that does not expire.')" :min="now()->addDay()->toDateString()" />
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'new-token')">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button icon="ri-key-2-line">{{ __('Create token') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
