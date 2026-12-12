@php
    $new = collect($rows)->where('status', \App\Services\UserImport::STATUS_NEW)->values();
    $statusChip = [
        'new' => ['green', __('Will be added')],
        'exists' => ['gray', __('Already registered')],
        'duplicate' => ['orange', __('Duplicate')],
        'invalid' => ['red', __('Invalid')],
    ];
@endphp
<x-layouts.app :title="__('Check the list')" width="max-w-5xl">
    <x-ui.page-header :title="__('Check the list')" :description="trans_choice(':count row found.|:count rows found.', count($rows))">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Users') => route('studio.users.index'), __('Add users in bulk') => route('studio.users.import'), __('Check the list') => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>

    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-ui.stat-card :label="__('Will be added')" :value="$counts['new'] ?? 0" icon="ri-user-add-line" />
        <x-ui.stat-card :label="__('Already registered')" :value="$counts['exists'] ?? 0" icon="ri-user-follow-line" />
        <x-ui.stat-card :label="__('Duplicate')" :value="$counts['duplicate'] ?? 0" icon="ri-file-copy-line" />
        <x-ui.stat-card :label="__('Invalid')" :value="$counts['invalid'] ?? 0" icon="ri-error-warning-line" />
    </div>

    <x-ui.card :padding="false" class="mt-5">
        <div class="max-h-[420px] overflow-y-auto">
            <x-ui.table>
                <x-slot:head><th>#</th><th>{{ __('Full name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Status') }}</th></x-slot:head>
                @foreach ($rows as $i => $row)
                    <tr>
                        <td class="tabular-nums text-text-tertiary">{{ $i + 1 }}</td>
                        <td class="text-text-primary">{{ $row['name'] ?: '—' }}</td>
                        <td class="text-text-secondary">{{ $row['email'] ?: '—' }}</td>
                        <td><x-ui.chip :color="$statusChip[$row['status']][0]">{{ $statusChip[$row['status']][1] }}</x-ui.chip>@if ($row['message'] && $row['status'] !== 'exists') <span class="ms-1 text-caption-1-regular text-text-tertiary">{{ $row['message'] }}</span>@endif</td>
                    </tr>
                @endforeach
            </x-ui.table>
        </div>
    </x-ui.card>

    @if ($new->isEmpty())
        <x-ui.card class="mt-5">
            <x-ui.empty icon="ri-user-unfollow-line" :title="__('There is no one to add')" :description="__('Every row is invalid or already registered. Fix the list and try again.')">
                <x-ui.button :href="route('studio.users.import')" variant="secondary" icon="ri-arrow-left-line">{{ __('Back') }}</x-ui.button>
            </x-ui.empty>
        </x-ui.card>
    @else
        <form method="POST" action="{{ route('studio.users.import.store') }}" class="mt-5" x-data="{ send: '1' }">
            @csrf
            @foreach ($new as $i => $row)
                <input type="hidden" name="users[{{ $i }}][name]" value="{{ $row['name'] }}">
                <input type="hidden" name="users[{{ $i }}][email]" value="{{ $row['email'] }}">
            @endforeach
            <x-ui.card :title="__('Send a welcome email?')" :description="__('The email welcomes users and has a “Create your password” button. Without it, users can still set a password with “Forgot password”.')">
                <div class="flex flex-col gap-3">
                    <x-ui.radio name="send_welcome" value="1" x-model="send" :checked="true" :label="__('Yes, send the welcome email')" />
                    <x-ui.radio name="send_welcome" value="0" x-model="send" :label="__('No, just add the users')" />
                    @unless ($mailLive)
                        <div x-show="send === '1'" class="rounded-xl border border-orange-200 bg-orange-50 p-3 text-body-2-regular text-orange-800 dark:border-orange-900 dark:bg-orange-950 dark:text-orange-200">
                            <i class="ri-alert-line" aria-hidden="true"></i>
                            {{ __('Email sending is turned off, so the emails will only be written to the log.') }}
                            <a href="{{ route('studio.emails.index') }}" class="font-medium underline">{{ __('Set up email sending') }}</a>
                        </div>
                    @endunless
                    <p class="text-body-2-regular text-text-secondary"><a href="{{ route('studio.emails.edit', 'invitation') }}" target="_blank" class="text-accent-600 hover:underline">{{ __('Preview or edit the welcome email') }} <i class="ri-external-link-line" aria-hidden="true"></i></a></p>
                </div>
                <x-slot:footer>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <x-ui.button :href="route('studio.users.import')" variant="secondary">{{ __('Cancel') }}</x-ui.button>
                        <x-ui.button icon="ri-user-add-line">{{ trans_choice('Add :count user|Add :count users', $new->count()) }}</x-ui.button>
                    </div>
                </x-slot:footer>
            </x-ui.card>
        </form>
    @endif
</x-layouts.app>
