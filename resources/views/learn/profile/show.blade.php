<x-layouts.app :title="$user->name">
    <section class="flex flex-col items-start gap-4 rounded-3xl border border-border-button-default bg-background-primary-default p-6 shadow-xs sm:flex-row sm:items-center">
        <x-ui.avatar :user="$user" size="2xl" />
        <div class="min-w-0 flex-1">
            <h1 class="text-title-2-semibold text-text-primary">{{ $user->name }}</h1>
            <p class="text-body-regular text-text-tertiary">{{ '@'.$user->username }}</p>
            @if ($user->headline)<p class="mt-1 text-headline-regular text-text-secondary">{{ $user->headline }}</p>@endif
            <div class="mt-2 flex flex-wrap gap-1">
                @foreach ($user->getRoleNames() as $role)
                    @php $r = \App\Enums\Role::tryFrom($role); @endphp
                    @if ($r && $r !== \App\Enums\Role::Student)<x-ui.chip :color="$r->color()">{{ $r->label() }}</x-ui.chip>@endif
                @endforeach
            </div>
        </div>
        @if (auth()->id() === $user->id)
            <x-ui.button :href="route('settings.profile')" variant="secondary" icon="ri-edit-line">{{ __('Edit profile') }}</x-ui.button>
        @endif
    </section>

    @if ($user->bio)
        <x-ui.card :title="__('About')" class="mt-5"><p class="whitespace-pre-line text-body-regular text-text-secondary">{{ $user->bio }}</p></x-ui.card>
    @endif

    @if ($badges->isNotEmpty())
        <section class="mt-8">
            <h2 class="mb-3 text-title-3-semibold text-text-primary">{{ __('Badges') }}</h2>
            <div class="flex flex-wrap gap-3">
                @foreach ($badges as $assignment)
                    <div class="flex items-center gap-2 rounded-2xl border border-border-button-default bg-background-primary-default px-3 py-2 shadow-xs" title="{{ $assignment->badge->description }}">
                        <x-badge-icon :badge="$assignment->badge" />
                        <span><span class="block text-body-medium text-text-primary">{{ $assignment->badge->title }}</span><span class="text-caption-1-regular text-text-tertiary">{{ $assignment->issued_at->translatedFormat('d M Y') }}</span></span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($certificates->isNotEmpty())
        <section class="mt-8">
            <h2 class="mb-3 text-title-3-semibold text-text-primary">{{ __('Certificates') }}</h2>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($certificates as $certificate)
                    <a href="{{ route('certificates.show', $certificate) }}" class="flex items-center gap-3 rounded-2xl border border-border-button-default bg-background-primary-default p-3 shadow-xs hover:shadow-md">
                        <span class="flex size-9 items-center justify-center rounded-full bg-status-yellow-background text-status-yellow-text"><i class="ri-award-fill"></i></span>
                        <span class="min-w-0"><span class="block truncate text-body-medium text-text-primary">{{ $certificate->title() }}</span><span class="text-caption-1-regular text-text-tertiary">{{ $certificate->issue_date->translatedFormat('d M Y') }}</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($teaching->isNotEmpty())
        <section class="mt-8">
            <h2 class="mb-3 text-title-3-semibold text-text-primary">{{ __('Courses taught') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach ($teaching as $course)<x-course-card :course="$course" />@endforeach</div>
        </section>
    @endif

    @if ($enrolled->isNotEmpty())
        <section class="mt-8">
            <h2 class="mb-3 text-title-3-semibold text-text-primary">{{ __('Learning') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach ($enrolled as $course)<x-course-card :course="$course" />@endforeach</div>
        </section>
    @endif
</x-layouts.app>
