{{--
    A question with its replies. Expects $question, $canManage (course team: resolve and delete any post),
    $canReply, and optionally $showLesson to name the lesson (studio list).
--}}
<article id="question-{{ $question->id }}" class="flex scroll-mt-24 flex-col gap-3 py-4 first:pt-0 last:pb-0">
    <div class="flex flex-wrap items-center gap-2">
        @if ($showLesson ?? false)
            <a href="{{ $question->url() }}" class="flex min-w-0 items-center gap-1 text-caption-1-medium text-text-tertiary hover:text-text-primary"><i class="ri-book-open-line"></i><span class="truncate">{{ $question->lesson->title }}</span></a>
        @endif
        @if ($question->resolved_at)
            <x-ui.chip color="green" icon="ri-checkbox-circle-line">{{ __('Resolved') }}</x-ui.chip>
        @elseif ($canManage && ! $question->replies->contains('from_team', true))
            <x-ui.chip color="orange" icon="ri-time-line">{{ __('Unanswered') }}</x-ui.chip>
        @endif
        @if ($canManage)
            <x-ui.confirm-form :action="route('questions.resolve', $question)" class="ms-auto">
                <x-ui.button variant="secondary" size="xs" :icon="$question->resolved_at ? 'ri-arrow-go-back-line' : 'ri-check-line'">{{ $question->resolved_at ? __('Reopen') : __('Mark as resolved') }}</x-ui.button>
            </x-ui.confirm-form>
        @endif
    </div>
    @include('learn.lessons._post', ['post' => $question, 'kind' => 'question', 'update' => route('questions.update', $question), 'destroy' => route('questions.destroy', $question)])
    <div class="ms-11 flex flex-col gap-3 border-s border-separator-border ps-4" x-data="{ replying: false }">
        @foreach ($question->replies as $reply)
            @include('learn.lessons._post', ['post' => $reply, 'kind' => 'reply', 'update' => route('question-replies.update', $reply), 'destroy' => route('question-replies.destroy', $reply)])
        @endforeach
        @if ($canReply)
            <x-ui.button type="button" variant="ghost" size="small" icon="ri-reply-line" class="self-start" x-show="! replying" @click="replying = true; $nextTick(() => $refs.reply.querySelector('textarea').focus())">{{ __('Reply') }}</x-ui.button>
            <form x-cloak x-show="replying" x-ref="reply" method="POST" action="{{ route('questions.replies.store', $question) }}" class="flex flex-col gap-2">
                @csrf
                <x-ui.textarea name="body" rows="3" required maxlength="{{ \App\Models\LessonQuestion::MAX_LENGTH }}" id="reply-{{ $question->id }}" :placeholder="__('Write a reply…')" :value="''" />
                <div class="flex gap-2">
                    <x-ui.button size="small" icon="ri-send-plane-line">{{ __('Post reply') }}</x-ui.button>
                    <x-ui.button type="button" variant="ghost" size="small" @click="replying = false">{{ __('Cancel') }}</x-ui.button>
                </div>
            </form>
        @endif
    </div>
</article>
