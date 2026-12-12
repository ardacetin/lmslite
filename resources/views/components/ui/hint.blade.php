@props(['error' => false])
<p @if($error) data-field-error @endif {{ $attributes->class(['pt-px text-caption-1-medium', 'text-text-error-primary' => $error, 'text-text-secondary' => ! $error]) }}>{{ $slot }}</p>
