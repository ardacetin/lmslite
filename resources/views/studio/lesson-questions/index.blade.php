<x-layouts.app :title="__('Q&A').' · '.$course->title" width="max-w-5xl">
    @include('studio.courses._header', ['active' => 'questions'])
    @unless ($course->questions_open)
        <x-ui.notification type="info" class="mt-6">
            {{ __('Lesson Q&A is turned off for this course, so learners cannot see or post questions.') }}
            <a href="{{ route('studio.courses.settings', $course) }}" class="underline">{{ __('Course settings') }}</a>
        </x-ui.notification>
    @endunless
    <x-ui.card :padding="false" class="mt-6">
        <div class="flex flex-col gap-2 border-b border-separator-border p-3 sm:flex-row sm:items-center sm:justify-between">
            <p class="ps-1 text-body-2-regular text-text-secondary">
                {{ $unanswered ? trans_choice(':count question is waiting for an answer|:count questions are waiting for an answer', $unanswered) : __('Every open question has an answer from the course team.') }}
            </p>
            <form method="GET" class="sm:w-48">
                <x-ui.select name="status" size="small" :value="request('status')" :placeholder="__('All questions')" :options="['unanswered' => __('Unanswered'), 'resolved' => __('Resolved')]" onchange="this.form.submit()" />
            </form>
        </div>
        @if ($questions->isEmpty())
            <x-ui.empty filterable icon="ri-question-answer-line" :title="__('No questions yet')" :description="__('Questions learners ask under the lessons of this course appear here.')" />
        @else
            <div class="flex flex-col divide-y divide-separator-border p-4">
                @foreach ($questions as $question)
                    @include('learn.lessons._question', ['question' => $question, 'canManage' => true, 'canReply' => $course->questions_open, 'showLesson' => true])
                @endforeach
            </div>
        @endif
    </x-ui.card>
    {{ $questions->links() }}
</x-layouts.app>
