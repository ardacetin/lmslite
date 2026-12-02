@props(['for' => null, 'required' => false])
<label @if($for) for="{{ $for }}" @endif {{ $attributes->class('flex cursor-default items-center gap-0.5 text-body-medium text-text-primary') }}>
    {{ $slot }}
    @if ($required)<span aria-hidden="true" class="text-body-medium text-text-error-primary">*</span>@endif
</label>
