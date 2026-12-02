<x-layouts.app :title="__('My Certificates')">
    <x-ui.page-header :title="__('My Certificates')" :description="__('Certificates you have earned.')" />
    <div class="mt-6">
        @if ($certificates->isEmpty())
            <x-ui.card><x-ui.empty icon="ri-award-line" :title="__('No certificates yet')" :description="__('Complete courses to earn certificates.')"><x-ui.button :href="route('courses.index')" variant="secondary">{{ __('Browse courses') }}</x-ui.button></x-ui.empty></x-ui.card>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($certificates as $certificate)
                    <a href="{{ route('certificates.show', $certificate) }}" class="flex flex-col gap-3 rounded-2xl border border-border-button-default bg-background-primary-default p-4 shadow-xs hover:shadow-md">
                        <span class="flex size-10 items-center justify-center rounded-full bg-status-yellow-background text-status-yellow-text"><i class="ri-award-fill text-[20px]"></i></span>
                        <h3 class="text-headline-semibold text-text-primary">{{ $certificate->title() }}</h3>
                        <p class="text-caption-1-medium text-text-tertiary">{{ __('Issued on :date', ['date' => $certificate->issue_date->translatedFormat('d M Y')]) }}</p>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
