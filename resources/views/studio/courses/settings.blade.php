<x-layouts.app :title="$course->title" width="max-w-5xl">
    @include('studio.courses._header', ['active' => 'settings'])
    <form method="POST" action="{{ route('studio.courses.settings.update', $course) }}" class="mt-6 flex flex-col gap-5" x-data="{ evaluation: @js((bool) old('evaluation_required', $course->evaluation_required)) }">
        @csrf @method('PUT')
        <x-ui.card :title="__('Learning')">
            <div class="flex flex-col gap-4">
                <x-ui.switch name="enforce_lesson_completion" :checked="$course->enforce_lesson_completion" :label="__('Enforce lesson order')" :description="__('Learners must complete lessons in sequence.')" />
                <x-ui.switch name="disable_self_learning" :checked="$course->disable_self_learning" :label="__('Disable self enrollment')" :description="__('Learners can only join through a batch or be added by an instructor.')" />
                <x-ui.switch name="upcoming" :checked="$course->upcoming" :label="__('Upcoming')" :description="__('Show the course as coming soon; enrollment is closed.')" />
                @if (auth()->user()->isModerator())
                    <x-ui.switch name="featured" :checked="$course->featured" :label="__('Featured')" :description="__('Highlight this course in listings.')" />
                @endif
            </div>
        </x-ui.card>
        <x-ui.card :title="__('Certification')">
            <div class="flex flex-col gap-4">
                <x-ui.switch name="enable_certification" :checked="$course->enable_certification" :label="__('Certificate of completion')" :description="__('Issue a certificate automatically when a learner completes the course.')" />
                <div @click="$nextTick(() => evaluation = $el.querySelector('input[type=hidden]').value === '1')">
                    <x-ui.switch name="evaluation_required" :checked="$course->evaluation_required" :label="__('Require evaluation')" :description="__('Learners book a session with an evaluator, who issues the certificate on a pass.')" />
                </div>
                <div x-show="evaluation" x-cloak>
                    <x-ui.select name="evaluator_id" :label="__('Evaluator')" :options="$evaluators" :value="$course->evaluator_id" :placeholder="__('Select…')" />
                </div>
            </div>
        </x-ui.card>
        <x-ui.card :title="__('Related courses')">
            @php $rel = old('related', $course->relatedCourses->pluck('id')->all()); @endphp
            <select name="related[]" multiple size="6" class="w-full rounded-2lg border-0 bg-background-tertiary-default p-2 text-body-regular text-text-primary outline-none">
                @foreach ($otherCourses as $id => $title)<option value="{{ $id }}" @selected(in_array($id, $rel))>{{ $title }}</option>@endforeach
            </select>
            <x-slot:footer><x-ui.button icon="ri-save-line">{{ __('Save settings') }}</x-ui.button></x-slot:footer>
        </x-ui.card>
    </form>
</x-layouts.app>
