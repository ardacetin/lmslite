<x-layouts.app :title="__('Programs')" :description="__('Curated learning paths made of several courses.').' '.__($lmsSettings['site_tagline'])">
    <x-ui.page-header :title="__('Programs')" :description="__('Curated learning paths made of several courses.')" />
    <div class="mt-6">
        @if ($programs->isEmpty())
            <x-ui.card><x-ui.empty icon="ri-route-line" :title="__('No programs yet')" /></x-ui.card>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($programs as $program)
                    <a href="{{ route('programs.show', $program) }}" class="flex flex-col gap-3 rounded-2xl border border-border-button-default bg-background-primary-default p-4 shadow-xs hover:shadow-md">
                        @if ($program->image_url)
                            <img src="{{ $program->image_url }}" alt="" loading="lazy" class="-mx-2 -mt-2 aspect-video w-[calc(100%+1rem)] max-w-none rounded-lg object-cover">
                        @else
                            <span class="flex size-10 items-center justify-center rounded-2lg bg-linear-to-b from-accent-500 to-accent-600 text-white shadow-nav-selected"><i class="ri-route-line text-[20px]"></i></span>
                        @endif
                        <h3 class="text-headline-semibold text-text-primary">{{ $program->title }}</h3>
                        @if ($program->description)<p class="line-clamp-3 text-body-2-regular text-text-secondary">{{ $program->description }}</p>@endif
                        <div class="mt-auto flex gap-3 text-caption-1-medium text-text-tertiary">
                            <span><i class="ri-book-open-line"></i> {{ trans_choice(':count course|:count courses', $program->courses_count) }}</span>
                            <span><i class="ri-user-line"></i> {{ trans_choice(':count member|:count members', $program->members_count) }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
            {{ $programs->links() }}
        @endif
    </div>
</x-layouts.app>
