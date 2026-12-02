@if ($logs->isEmpty())
    <x-ui.empty icon="ri-mail-line" :title="__('No emails yet')" />
@else
    <x-ui.table>
        <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('Email') }}</th><th>{{ __('Recipient') }}</th><th>{{ __('Status') }}</th></x-slot:head>
        @foreach ($logs as $log)
            @php $key = \App\Enums\EmailTemplateKey::tryFrom($log->template); @endphp
            <tr>
                <td class="whitespace-nowrap text-text-secondary">{{ $log->created_at->translatedFormat('d M H:i') }}</td>
                <td><div class="max-w-72 truncate">{{ $log->subject }}</div><div class="text-caption-1-regular text-text-tertiary">{{ $key?->label() ?? $log->template }}</div></td>
                <td class="text-text-secondary">{{ $log->user?->name ?? '—' }}<div class="text-caption-1-regular text-text-tertiary">{{ $log->recipient }}</div></td>
                <td>@if ($log->status === 'sent')<x-ui.chip color="green">{{ __('Sent') }}</x-ui.chip>@else<x-ui.chip color="red" title="{{ $log->error }}">{{ __('Failed') }}</x-ui.chip>@endif</td>
            </tr>
        @endforeach
    </x-ui.table>
@endif
