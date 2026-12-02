@props(['error' => false])
<p {{ $attributes->class(['pt-px text-caption-1-medium', 'text-text-error-primary' => $error, 'text-text-secondary' => ! $error]) }}>{{ $slot }}</p>
