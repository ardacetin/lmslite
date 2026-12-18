<x-layouts.app :title="__('Subscribers')" width="max-w-5xl">
    @include('studio.newsletter._header', ['active' => 'subscribers'])

    <x-ui.card :padding="false" class="mt-5">
        <div class="flex flex-col gap-2 border-b border-separator-border p-3 sm:flex-row sm:items-center">
            <form method="GET" class="flex flex-1 flex-col gap-2 sm:flex-row">
                <x-ui.input name="q" size="small" icon="ri-search-line" :value="request('q')" :placeholder="__('Search…')" class="sm:w-64" />
                <div class="sm:w-52"><x-ui.select name="status" size="small" :value="request('status')" :placeholder="__('All statuses')" onchange="this.form.submit()"
                    :options="['subscribed' => __('Subscribed').' ('.($counts['subscribed'] ?? 0).')', 'pending' => __('Awaiting confirmation').' ('.($counts['pending'] ?? 0).')', 'unsubscribed' => __('Unsubscribed').' ('.($counts['unsubscribed'] ?? 0).')']" /></div>
            </form>
            <div class="flex gap-2">
                <x-ui.button :href="route('studio.newsletter.subscribers.export', request()->only('status'))" variant="secondary" size="small" icon="ri-file-excel-2-line">{{ __('Export to Excel') }}</x-ui.button>
                <x-ui.button type="button" size="small" icon="ri-user-add-line" x-data @click="$dispatch('open-modal', 'add-subscribers')">{{ __('Add subscribers') }}</x-ui.button>
            </div>
        </div>
        @if ($subscribers->isEmpty())
            <x-ui.empty filterable icon="ri-user-follow-line" :title="__('No subscribers yet')" :description="__('Visitors subscribe with the form at the bottom of the site, learners from their account settings or when they sign up.')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Subscriber') }}</th><th>{{ __('Status') }}</th><th>{{ __('Source') }}</th><th>{{ __('Date') }}</th><th></th></x-slot:head>
                @foreach ($subscribers as $s)
                    <tr>
                        <td><div class="text-body-medium text-text-primary">{{ $s->email }}</div>@if ($s->name)<div class="text-caption-1-regular text-text-tertiary">{{ $s->name }}</div>@endif</td>
                        <td><x-ui.chip :color="$s->statusColor()">{{ $s->statusLabel() }}</x-ui.chip></td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $s->sourceLabel() }}</td>
                        <td class="whitespace-nowrap text-text-secondary">{{ ($s->unsubscribed_at ?? $s->confirmed_at ?? $s->created_at)->translatedFormat('d M Y') }}</td>
                        <td class="text-end">
                            <div class="flex justify-end gap-1">
                                <x-ui.confirm-form :action="route('studio.newsletter.subscribers.toggle', $s)" :confirm="$s->isSubscribed() ? __('Unsubscribe :email?', ['email' => $s->email]) : __('Subscribe :email? Only do this if they agreed to receive the newsletter.', ['email' => $s->email])">
                                    <x-ui.button variant="ghost" size="small" :icon="$s->isSubscribed() ? 'ri-mail-close-line' : 'ri-mail-check-line'" icon-only>{{ $s->isSubscribed() ? __('Unsubscribe') : __('Subscribe') }}</x-ui.button>
                                </x-ui.confirm-form>
                                <x-ui.confirm-form :action="route('studio.newsletter.subscribers.destroy', $s)" method="DELETE" :confirm="__('Delete :email from the list?', ['email' => $s->email])">
                                    <x-ui.button variant="ghost" size="small" icon="ri-delete-bin-line" icon-only>{{ __('Delete') }}</x-ui.button>
                                </x-ui.confirm-form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $subscribers->links() }}

    <x-ui.modal name="add-subscribers" :title="__('Add subscribers')" :show="$errors->has('emails') || $errors->has('consent')">
        <form method="POST" action="{{ route('studio.newsletter.subscribers.store') }}" class="flex flex-col gap-3">
            @csrf
            <x-ui.textarea name="emails" rows="8" :label="__('Email addresses')" required :placeholder="implode(PHP_EOL, ['ayse@ornek.com', 'Mehmet Kaya <mehmet@ornek.com>', 'zeynep@ornek.com, Zeynep Demir'])" :hint="__('One per line. A name can follow after a comma, or come first as Name <email>.')" />
            <x-ui.checkbox name="consent" :label="__('These people agreed to receive our newsletter')" />
            @error('consent')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
            <p class="text-caption-1-regular text-text-tertiary">{{ __('They are subscribed at once, without a confirmation email. Addresses already on the list are left as they are.') }}</p>
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'add-subscribers')">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button icon="ri-user-add-line">{{ __('Add') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</x-layouts.app>
