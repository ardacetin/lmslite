@if ($webhook->active)
    <x-ui.chip color="green">{{ __('Active') }}</x-ui.chip>
@elseif ($webhook->auto_disabled_at)
    <x-ui.chip color="red" icon="ri-error-warning-line">{{ __('Turned off after :count failures', ['count' => $webhook->failure_count]) }}</x-ui.chip>
@else
    <x-ui.chip>{{ __('Off') }}</x-ui.chip>
@endif
