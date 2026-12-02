{!! strip_tags($text) !!}

--
{{ setting('site_name') }} · {{ url('/') }}
@if ($unsubscribeUrl)
{{ __('Unsubscribe from reminder emails') }}: {{ $unsubscribeUrl }}
@endif
