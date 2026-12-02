<x-layouts.app :title="__('Certificate')" width="max-w-4xl">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            @if ($certificate->isValid())
                <x-ui.chip color="green" size="subtle" icon="ri-shield-check-line">{{ __('Verified certificate') }}</x-ui.chip>
            @else
                <x-ui.chip color="red" size="subtle" icon="ri-error-warning-line">{{ $certificate->isExpired() ? __('Expired') : __('Not valid') }}</x-ui.chip>
            @endif
            <span class="text-caption-1-medium text-text-tertiary">ID: {{ $certificate->uuid }}</span>
        </div>
        <x-ui.button :href="route('certificates.pdf', $certificate)" icon="ri-download-2-line">{{ __('Download PDF') }}</x-ui.button>
    </div>

    <div class="relative overflow-hidden rounded-3xl border border-border-button-default bg-background-primary-default p-8 shadow-card sm:p-14">
        <div class="pointer-events-none absolute inset-3 rounded-2xl border-2 border-accent-500/30"></div>
        <div class="relative flex flex-col items-center gap-4 text-center">
            <span class="flex size-14 items-center justify-center rounded-full bg-linear-to-b from-accent-500 to-accent-600 text-white shadow-nav-selected"><i class="ri-award-fill text-[28px]"></i></span>
            <p class="text-caption-1-semibold uppercase tracking-[0.2em] text-text-tertiary">{{ __('Certificate of Completion') }}</p>
            <p class="text-body-regular text-text-secondary">{{ __('This is to certify that') }}</p>
            <h1 class="text-display-4-semibold text-text-primary">{{ $certificate->user->name }}</h1>
            <p class="text-body-regular text-text-secondary">{{ __('has successfully completed') }}</p>
            <h2 class="text-title-2-semibold text-accent-600">{{ $certificate->title() }}</h2>
            <div class="mt-6 grid w-full max-w-lg grid-cols-2 gap-6 text-start">
                <div><p class="text-caption-1-medium text-text-tertiary">{{ __('Issue date') }}</p><p class="text-body-medium text-text-primary">{{ $certificate->issue_date->translatedFormat('d F Y') }}</p></div>
                <div class="text-end">
                    @if ($certificate->evaluator)
                        <p class="text-caption-1-medium text-text-tertiary">{{ __('Evaluator') }}</p><p class="text-body-medium text-text-primary">{{ $certificate->evaluator->name }}</p>
                    @elseif ($certificate->course?->instructors->isNotEmpty())
                        <p class="text-caption-1-medium text-text-tertiary">{{ __('Instructor') }}</p><p class="text-body-medium text-text-primary">{{ $certificate->course->instructors->pluck('name')->join(', ') }}</p>
                    @endif
                </div>
                @if ($certificate->expiry_date)
                    <div><p class="text-caption-1-medium text-text-tertiary">{{ __('Valid until') }}</p><p class="text-body-medium text-text-primary">{{ $certificate->expiry_date->translatedFormat('d F Y') }}</p></div>
                @endif
            </div>
            <p class="mt-6 text-caption-1-regular text-text-tertiary">{{ __('Verify at') }} {{ route('certificates.show', $certificate) }}</p>
        </div>
    </div>
</x-layouts.app>
