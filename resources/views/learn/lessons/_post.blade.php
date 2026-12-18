{{--
    One post in a lesson thread: a question or a reply. Expects $post, $kind ('question' or 'reply'),
    $update and $destroy (form actions) and $canManage (the course team may delete any post).
--}}
@php $mine = $post->user_id === auth()->id(); @endphp
<div class="flex gap-3" x-data="{ editing: false }">
    <x-ui.avatar :user="$post->user" :size="$kind === 'question' ? 'md' : 'sm'" />
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <span class="text-body-medium text-text-primary">{{ $post->user->name }}</span>
            @if ($post->from_team)<x-ui.chip color="blue" icon="ri-graduation-cap-line">{{ __('Instructor') }}</x-ui.chip>@endif
            <span class="text-caption-1-regular text-text-tertiary">{{ $post->created_at->diffForHumans() }}</span>
            @if ($mine || $canManage)
                <span class="ms-auto flex items-center gap-1">
                    @if ($mine)
                        <x-ui.button type="button" variant="ghost" size="xs" icon="ri-edit-line" x-show="! editing" @click="editing = true">{{ __('Edit') }}</x-ui.button>
                    @endif
                    <x-ui.confirm-form :action="$destroy" method="DELETE" :confirm="$kind === 'question' ? __('Delete this question and its replies?') : __('Delete this reply?')">
                        <x-ui.button variant="ghost" size="xs" icon="ri-delete-bin-line">{{ __('Delete') }}</x-ui.button>
                    </x-ui.confirm-form>
                </span>
            @endif
        </div>
        <p class="mt-1 text-body-regular break-words whitespace-pre-line text-text-secondary" x-show="! editing">{{ $post->body }}</p>
        @if ($mine)
            <form x-cloak x-show="editing" method="POST" action="{{ $update }}" class="mt-2 flex flex-col gap-2">
                @csrf @method('PUT')
                <x-ui.textarea name="body" rows="3" :value="$post->body" required maxlength="{{ \App\Models\LessonQuestion::MAX_LENGTH }}" id="edit-{{ $kind }}-{{ $post->id }}" />
                <div class="flex gap-2">
                    <x-ui.button size="small" icon="ri-save-line">{{ __('Save') }}</x-ui.button>
                    <x-ui.button type="button" variant="ghost" size="small" @click="editing = false">{{ __('Cancel') }}</x-ui.button>
                </div>
            </form>
        @endif
    </div>
</div>
