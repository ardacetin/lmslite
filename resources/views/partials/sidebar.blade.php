@php
    $u = auth()->user();
    // Top-level header pages; subpages are reached from their parent page.
    $headerPages = collect(\App\Models\Page::menuTree('header'))->pluck('page');
    $footerPages = \App\Models\Page::inMenu('footer');
@endphp
<div class="flex h-full flex-col justify-between gap-4">
    <div class="flex min-h-0 flex-col gap-4">
        <div class="flex items-center justify-between px-1">
            @include('partials.logo')
        </div>

        <nav class="flex flex-col gap-1 overflow-y-auto [scrollbar-width:none] *:shrink-0">
            @auth
                @include('partials.nav-item', ['route' => 'dashboard', 'icon' => 'ri-home-5-line', 'label' => __('Dashboard')])
                @include('partials.nav-item', ['route' => 'calendar.index', 'icon' => 'ri-calendar-line', 'label' => __('Calendar')])
            @endauth
            @include('partials.nav-item', ['route' => 'courses.index', 'pattern' => 'courses.*', 'icon' => 'ri-book-open-line', 'label' => __('Courses')])
            @if ($lmsSettings['show_batches'])
                @include('partials.nav-item', ['route' => 'batches.index', 'pattern' => 'batches.*', 'icon' => 'ri-group-line', 'label' => __('Batches')])
            @endif
            @if ($lmsSettings['show_programs'])
                @include('partials.nav-item', ['route' => 'programs.index', 'pattern' => 'programs.*', 'icon' => 'ri-route-line', 'label' => __('Programs')])
            @endif
            @if ($lmsSettings['show_blog'])
                @include('partials.nav-item', ['route' => 'blog.index', 'pattern' => 'blog.*', 'icon' => 'ri-article-line', 'label' => __('Blog')])
            @endif
            @foreach ($headerPages as $menuPage)
                @include('partials.nav-item', ['href' => $menuPage->url(), 'active' => $menuPage->isCurrent(), 'icon' => 'ri-file-text-line', 'label' => $menuPage->menuTitle()])
            @endforeach
            @auth
                @if ($lmsSettings['show_certificates'])
                    @include('partials.nav-item', ['route' => 'certificates.index', 'pattern' => 'certificates.*', 'icon' => 'ri-award-line', 'label' => __('My Certificates')])
                @endif
                @if ($lmsSettings['points_enabled'])
                    @include('partials.nav-item', ['route' => 'leaderboard', 'icon' => 'ri-trophy-line', 'label' => __('Leaderboard')])
                @endif
                @include('partials.nav-item', ['route' => 'notifications.index', 'pattern' => 'notifications.*', 'icon' => 'ri-notification-3-line', 'label' => __('Notifications'), 'badge' => $u->unreadNotifications()->count() ?: null])
            @endauth

            @can('access-studio')
                <p class="mt-4 mb-1 px-2 text-caption-1-semibold uppercase tracking-wide text-text-tertiary">{{ __('Studio') }}</p>
                @can('moderate')
                    @include('partials.nav-item', ['route' => 'studio.dashboard', 'icon' => 'ri-dashboard-3-line', 'label' => __('Statistics')])
                @endcan

                @can('teach')
                    <x-nav-group id="courses" :label="__('Course management')" icon="ri-book-shelf-line"
                                 :patterns="['studio.courses.*', 'studio.chapters.*', 'studio.lessons.*', 'studio.questions.*', 'studio.quizzes.*', 'studio.assignments.*', 'studio.batches.*', 'studio.programs.*', 'studio.categories.*', 'studio.badges.*']">
                        @include('partials.nav-item', ['route' => 'studio.courses.index', 'pattern' => ['studio.courses.*', 'studio.chapters.*', 'studio.lessons.*'], 'icon' => 'ri-book-2-line', 'label' => __('Manage Courses')])
                        @include('partials.nav-item', ['route' => 'studio.questions.index', 'pattern' => 'studio.questions.*', 'icon' => 'ri-question-line', 'label' => __('Question Bank')])
                        @include('partials.nav-item', ['route' => 'studio.quizzes.index', 'pattern' => 'studio.quizzes.*', 'icon' => 'ri-file-list-3-line', 'label' => __('Quizzes')])
                        @include('partials.nav-item', ['route' => 'studio.assignments.index', 'pattern' => 'studio.assignments.*', 'icon' => 'ri-draft-line', 'label' => __('Assignments')])
                        @include('partials.nav-item', ['route' => 'studio.batches.index', 'pattern' => 'studio.batches.*', 'icon' => 'ri-calendar-schedule-line', 'label' => __('Manage Batches')])
                        @can('moderate')
                            @include('partials.nav-item', ['route' => 'studio.programs.index', 'pattern' => 'studio.programs.*', 'icon' => 'ri-route-fill', 'label' => __('Manage Programs')])
                            @include('partials.nav-item', ['route' => 'studio.categories.index', 'pattern' => 'studio.categories.*', 'icon' => 'ri-price-tag-3-line', 'label' => __('Categories')])
                            @include('partials.nav-item', ['route' => 'studio.badges.index', 'pattern' => 'studio.badges.*', 'icon' => 'ri-medal-line', 'label' => __('Badges')])
                        @endcan
                    </x-nav-group>
                @endcan

                <x-nav-group id="evaluation" :label="__('Evaluation')" icon="ri-checkbox-multiple-line"
                             :patterns="['studio.evaluations.*', 'studio.availability.*', 'studio.assignment-submissions.*', 'studio.certificates.*']">
                    @can('evaluate')
                        @include('partials.nav-item', ['route' => 'studio.evaluations.index', 'pattern' => ['studio.evaluations.*', 'studio.availability.*'], 'icon' => 'ri-calendar-check-line', 'label' => __('Evaluations')])
                        @cannot('teach')
                            @include('partials.nav-item', ['route' => 'studio.assignment-submissions.index', 'pattern' => 'studio.assignment-submissions.*', 'icon' => 'ri-inbox-line', 'label' => __('Submissions to grade')])
                        @endcannot
                    @endcan
                    @if ($u->isModerator() || $u->isEvaluator())
                        @include('partials.nav-item', ['route' => 'studio.certificates.index', 'pattern' => 'studio.certificates.*', 'icon' => 'ri-award-fill', 'label' => __('Certificates')])
                    @endif
                </x-nav-group>

                @can('moderate')
                    @include('partials.nav-item', ['route' => 'studio.posts.index', 'pattern' => 'studio.posts.*', 'icon' => 'ri-quill-pen-line', 'label' => __('Blog Posts')])
                    @include('partials.nav-item', ['route' => 'studio.newsletter.index', 'pattern' => 'studio.newsletter.*', 'icon' => 'ri-mail-send-line', 'label' => __('Newsletter')])
                @endcan
                @can('manage-settings')
                    @include('partials.nav-item', ['route' => 'studio.pages.index', 'pattern' => 'studio.pages.*', 'icon' => 'ri-pages-line', 'label' => __('Pages')])
                    @include('partials.nav-item', ['route' => 'studio.users.index', 'pattern' => 'studio.users.*', 'icon' => 'ri-user-settings-line', 'label' => __('Users')])

                    <x-nav-group id="settings" :label="__('Settings')" icon="ri-settings-3-line"
                                 :patterns="['studio.settings.*', 'studio.home.*', 'studio.emails.*', 'studio.signup-fields.*', 'studio.legal.*', 'studio.integrations.*']">
                        @include('partials.nav-item', ['route' => 'studio.settings.edit', 'pattern' => 'studio.settings.*', 'icon' => 'ri-equalizer-line', 'label' => __('General')])
                        @include('partials.nav-item', ['route' => 'studio.home.index', 'pattern' => 'studio.home.*', 'icon' => 'ri-home-gear-line', 'label' => __('Homepage')])
                        @include('partials.nav-item', ['route' => 'studio.emails.index', 'pattern' => 'studio.emails.*', 'icon' => 'ri-mail-settings-line', 'label' => __('Emails')])
                        @include('partials.nav-item', ['route' => 'studio.signup-fields.index', 'pattern' => 'studio.signup-fields.*', 'icon' => 'ri-survey-line', 'label' => __('Sign-up form')])
                        @include('partials.nav-item', ['route' => 'studio.legal.index', 'pattern' => 'studio.legal.*', 'icon' => 'ri-scales-3-line', 'label' => __('Legal pages')])
                        @include('partials.nav-item', ['route' => 'studio.integrations.index', 'pattern' => 'studio.integrations.*', 'icon' => 'ri-plug-line', 'label' => __('API & webhooks')])
                    </x-nav-group>
                @endcan
            @endcan
        </nav>
    </div>

    <div class="flex flex-col gap-2">
        @auth
            <x-ui.dropdown align="start" width="w-60" direction="up">
                <x-slot:trigger>
                    <button type="button" class="flex w-full items-center gap-2 rounded-2lg p-1.5 text-start hover:bg-background-secondary-hover">
                        <x-ui.avatar :user="$u" size="md" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-body-medium text-text-primary">{{ $u->name }}</span>
                            <span class="block truncate text-caption-1-regular text-text-tertiary">{{ $u->email }}</span>
                        </span>
                        <i class="ri-expand-up-down-line text-foreground-icon-tertiary"></i>
                    </button>
                </x-slot:trigger>
                <x-ui.dropdown-item :href="route('profile.show', $u)" icon="ri-user-line">{{ __('My Profile') }}</x-ui.dropdown-item>
                <x-ui.dropdown-item :href="route('settings.profile')" icon="ri-settings-4-line">{{ __('Account Settings') }}</x-ui.dropdown-item>
                <div class="my-1 h-px bg-border-button-default"></div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <x-ui.dropdown-item icon="ri-logout-box-r-line" danger>{{ __('Log out') }}</x-ui.dropdown-item>
                </form>
            </x-ui.dropdown>
        @else
            <x-ui.button :href="route('login')" variant="primary" class="w-full" icon="ri-login-box-line">{{ __('Log in') }}</x-ui.button>
            @if ($lmsSettings['allow_signup'])
                <x-ui.button :href="route('register')" variant="secondary" class="w-full">{{ __('Sign up') }}</x-ui.button>
            @endif
        @endauth
        @php $bottomLinks = array_merge($footerPages->map(fn ($p) => ['url' => $p->url(), 'title' => $p->menuTitle()])->all(), array_values(\App\Support\LegalPages::links())); @endphp
        @if ($bottomLinks)
            <p class="flex flex-wrap gap-x-3 gap-y-1 px-1.5 text-caption-1-regular">
                @foreach ($bottomLinks as $link)<a href="{{ $link['url'] }}" class="text-text-tertiary hover:text-text-secondary">{{ $link['title'] }}</a>@endforeach
            </p>
        @endif
    </div>
</div>
