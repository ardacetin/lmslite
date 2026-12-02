{{-- Small inline form for destructive/state actions with confirm() --}}
@props(['action', 'method' => 'POST', 'confirm' => null])
<form method="POST" action="{{ $action }}" @if($confirm) onsubmit="return confirm(@js($confirm))" @endif {{ $attributes->class('inline') }}>
    @csrf
    @if (strtoupper($method) !== 'POST') @method($method) @endif
    {{ $slot }}
</form>
