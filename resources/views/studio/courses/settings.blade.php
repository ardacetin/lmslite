<x-layouts.app :title="$course->title" width="max-w-5xl">
    @include('studio.courses._header', ['active' => 'settings'])
    <form data-unsaved method="POST" action="{{ route('studio.courses.settings.update', $course) }}" class="mt-6 flex flex-col gap-5" x-data="{ evaluation: @js((bool) old('evaluation_required', $course->evaluation_required)) }">
        @csrf @method('PUT')
        <x-ui.card :title="__('Learning')">
            <div class="flex flex-col gap-4">
                <x-ui.switch name="enforce_lesson_completion" :checked="$course->enforce_lesson_completion" :label="__('Enforce lesson order')" :description="__('Learners must complete lessons in sequence.')" />
                <x-ui.switch name="disable_self_learning" :checked="$course->disable_self_learning" :label="__('Disable self enrollment')" :description="__('Learners can only join through a batch or be added by an instructor.')" />
                <x-ui.switch name="upcoming" :checked="$course->upcoming" :label="__('Upcoming')" :description="__('Show the course as coming soon; enrollment is closed.')" />
                <x-ui.switch name="questions_open" :checked="$course->questions_open" :label="__('Enable lesson Q&A')" :description="__('Enrolled learners can ask questions under each lesson and reply to each other.')" />
                @if (auth()->user()->isModerator())
                    <x-ui.switch name="featured" :checked="$course->featured" :label="__('Featured')" :description="__('Highlight this course in listings.')" />
                @endif
            </div>
        </x-ui.card>
        <x-ui.card :title="__('Course page')" :description="__('Choose which details appear under the course title and on course cards.')">
            <div class="flex flex-col gap-4">
                <x-ui.switch name="show_instructors" :checked="$course->show_instructors" :label="__('Instructor')" :description="__('Names and photos of the instructors.')" />
                <x-ui.switch name="show_lesson_count" :checked="$course->show_lesson_count" :label="__('Lesson count')" />
                <x-ui.switch name="show_learner_count" :checked="$course->show_learner_count" :label="__('Learner count')" />
                <x-ui.switch name="show_rating" :checked="$course->show_rating" :label="__('Rating')" :description="__('Average star rating from learners.')" />
            </div>
        </x-ui.card>
        <x-ui.card :title="__('Ratings and reviews')" :description="__('Star ratings and written reviews are switched on and off separately.')">
            <div class="flex flex-col gap-4">
                <x-ui.switch name="ratings_open" :checked="$course->ratings_open" :label="__('Open to ratings')" :description="__('Enrolled learners can give the course one to five stars.')" />
                <x-ui.switch name="reviews_open" :checked="$course->reviews_open" :label="__('Open to reviews')" :description="__('Enrolled learners can write a review. Turning this off leaves star ratings as they are.')" />
                <x-ui.switch name="show_reviews" :checked="$course->show_reviews" :label="__('Show reviews')" :description="__('List written reviews on the course page.')" />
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
        <x-ui.card :title="__('Prerequisites')" :description="__('Learners must complete these courses before they can enroll by themselves. Enrolling learners by hand or through a batch skips this check.')">
            @php $pre = old('prerequisites', $course->prerequisites->pluck('id')->all()); @endphp
            <select name="prerequisites[]" multiple size="6" aria-label="{{ __('Prerequisites') }}" class="w-full rounded-2lg border-0 bg-background-tertiary-default p-2 text-body-regular text-text-primary outline-none">
                @foreach ($otherCourses as $id => $title)<option value="{{ $id }}" @selected(in_array($id, $pre))>{{ $title }}</option>@endforeach
            </select>
            @error('prerequisites.*')<x-ui.hint error>{{ $message }}</x-ui.hint>@enderror
            <p class="mt-2 text-caption-1-regular text-text-tertiary">{{ __('Hold Ctrl/Cmd to select several.') }}</p>
        </x-ui.card>
        <x-ui.card :title="__('Related courses')">
            @php $rel = old('related', $course->relatedCourses->pluck('id')->all()); @endphp
            <select name="related[]" multiple size="6" class="w-full rounded-2lg border-0 bg-background-tertiary-default p-2 text-body-regular text-text-primary outline-none">
                @foreach ($otherCourses as $id => $title)<option value="{{ $id }}" @selected(in_array($id, $rel))>{{ $title }}</option>@endforeach
            </select>
        </x-ui.card>
        <x-ui.form-actions><x-ui.button icon="ri-save-line">{{ __('Save settings') }}</x-ui.button></x-ui.form-actions>
    </form>
</x-layouts.app>
