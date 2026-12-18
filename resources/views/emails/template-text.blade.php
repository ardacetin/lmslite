{!! strip_tags($text) !!}

--
{{ setting('site_name') }} · {{ url('/') }}
@if ($unsubscribeUrl)
{{ $unsubscribeLabel ?? __('Unsubscribe from reminder and announcement emails') }}: {{ $unsubscribeUrl }}
@endif
