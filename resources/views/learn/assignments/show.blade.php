<x-layouts.app :title="$assignment->title" width="max-w-3xl">
    <x-ui.page-header :title="$assignment->title" class="mb-6">
        <x-slot:breadcrumb>
            @php
                $crumbs = [__('Dashboard') => route('dashboard')];
                if ($assignment->course) { $crumbs[$assignment->course->title] = route('courses.show', $assignment->course); }
                $crumbs[$assignment->title] = null;
            @endphp
            <x-ui.breadcrumb :items="$crumbs" />
        </x-slot:breadcrumb>
    </x-ui.page-header>
    @include('learn.assignments._panel', ['assignment' => $assignment, 'submission' => $submission])
</x-layouts.app>
