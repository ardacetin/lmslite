<x-layouts.app :title="__('Evaluation')" width="max-w-4xl">
    <x-ui.page-header :title="$req->user->name" :description="$req->course->title.' · '.$req->date->translatedFormat('l, d M Y').' '.substr($req->start_time, 0, 5).'–'.substr($req->end_time, 0, 5)">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Evaluations') => route('studio.evaluations.index'), $req->user->name => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            <x-ui.chip :color="$req->status->color()" size="subtle">{{ $req->status->label() }}</x-ui.chip>
            @if ($req->status->value === 'upcoming')
                <x-ui.confirm-form :action="route('studio.evaluations.cancel', $req)" :confirm="__('Cancel this evaluation?')"><x-ui.button variant="secondary" icon="ri-close-line">{{ __('Cancel') }}</x-ui.button></x-ui.confirm-form>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_300px]">
        <form method="POST" action="{{ route('studio.evaluations.update', $req) }}" class="flex flex-col gap-5">
            @csrf @method('PUT')
            <x-ui.card :title="__('Meeting')">
                <x-ui.input name="meeting_link" type="url" :label="__('Meeting link')" :value="$req->meeting_link" placeholder="https://meet.google.com/…" :hint="__('The learner is notified when you add a link.')" />
            </x-ui.card>
            <x-ui.card :title="__('Result')">
                <div class="flex flex-col gap-4">
                    <x-ui.select name="status" :label="__('Status')" :options="\App\Enums\EvaluationStatus::options()" :value="$req->evaluation?->status" :placeholder="__('Not evaluated yet')" />
                    <x-ui.select name="rating" :label="__('Rating')" :options="[5 => '★★★★★', 4 => '★★★★', 3 => '★★★', 2 => '★★', 1 => '★']" :value="$req->evaluation?->rating" :placeholder="'—'" />
                    <x-ui.textarea name="summary" :label="__('Summary')" rows="4" :value="$req->evaluation?->summary" />
                    <x-ui.notification type="info">{{ __('Choosing “Pass” issues the course certificate to the learner.') }}</x-ui.notification>
                </div>
                <x-slot:footer><x-ui.button icon="ri-save-line">{{ __('Save') }}</x-ui.button></x-slot:footer>
            </x-ui.card>
        </form>
        <div class="flex flex-col gap-5">
            <x-ui.card :title="__('Learner progress')">
                @if ($enrollment)
                    <x-ui.progress :value="$enrollment->progress" show-value :label="__('Course progress')" />
                @endif
                <div class="mt-4 flex flex-col gap-2">
                    @forelse ($quizScores as $s)
                        <div class="flex items-center justify-between text-body-2-medium"><span class="truncate text-text-secondary">{{ $s->quiz->title }}</span><span class="tabular-nums text-text-primary">%{{ round($s->percentage) }}</span></div>
                    @empty
                        <p class="text-body-2-regular text-text-tertiary">{{ __('No quiz attempts.') }}</p>
                    @endforelse
                </div>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
