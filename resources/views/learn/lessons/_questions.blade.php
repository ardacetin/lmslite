{{-- Questions and answers under a lesson. Expects $course, $lesson, $questions and $isInstructor. --}}
<x-ui.card id="questions" class="scroll-mt-24" :title="__('Questions and answers')" :description="__('Ask about this lesson. Your question and the answers are visible to everyone in the course.')">
    <form method="POST" action="{{ route('lessons.questions.store', [$course, $lesson]) }}" class="flex flex-col gap-2">
        @csrf
        <x-ui.textarea name="body" rows="3" required maxlength="{{ \App\Models\LessonQuestion::MAX_LENGTH }}" id="new-question" :placeholder="__('What would you like to ask?')" />
        <div><x-ui.button size="small" icon="ri-question-line">{{ __('Ask a question') }}</x-ui.button></div>
    </form>
    @if ($questions->isNotEmpty())
        <div class="mt-5 flex flex-col divide-y divide-separator-border border-t border-separator-border pt-4">
            @foreach ($questions as $question)
                @include('learn.lessons._question', ['question' => $question, 'canManage' => $isInstructor, 'canReply' => true])
            @endforeach
        </div>
        @if ($questions->hasPages())<div class="mt-4">{{ $questions->fragment('questions')->links() }}</div>@endif
    @else
        <p class="mt-4 text-body-regular text-text-tertiary">{{ __('No questions yet.') }}</p>
    @endif
</x-ui.card>
