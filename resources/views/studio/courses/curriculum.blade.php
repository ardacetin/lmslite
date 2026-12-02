<x-layouts.app :title="$course->title" width="max-w-5xl">
    @include('studio.courses._header', ['active' => 'curriculum'])

    <div class="mt-6 flex flex-col gap-4" x-data="{
            saving: false,
            async save() {
                await this.$nextTick();
                const chapters = [...this.$root.querySelectorAll('[data-chapter]')].map(ch => ({
                    id: Number(ch.dataset.chapter),
                    lessons: [...ch.querySelectorAll('[data-lesson]')].map(l => Number(l.dataset.lesson)),
                }));
                this.saving = true;
                const res = await fetch(@js(route('studio.courses.curriculum.reorder', $course)), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ chapters }),
                });
                this.saving = false;
                const json = await res.json().catch(() => ({}));
                $store.toasts.push(json.message || @js(__('Could not save the order.')), res.ok ? 'success' : 'error');
            }
        }">
        <p class="flex items-center gap-2 text-body-2-regular text-text-tertiary"><i class="ri-drag-move-2-line"></i>{{ __('Drag chapters and lessons to reorder them. Lessons can be moved between chapters.') }}<span x-show="saving" x-cloak class="ms-2">{{ __('Saving…') }}</span></p>

        <div class="flex flex-col gap-4" x-sort="save()" x-sort:config="{ handle: '[data-chapter-handle]' }">
            @forelse ($course->chapters as $chapter)
                <section data-chapter="{{ $chapter->id }}" x-sort:item="{{ $chapter->id }}" class="rounded-2xl border border-border-button-default bg-background-primary-default shadow-xs" x-data="{ editing: false }">
                    <header class="flex items-center gap-2 border-b border-separator-border px-3 py-2.5">
                        <span data-chapter-handle class="cursor-grab text-foreground-icon-quaternary hover:text-foreground-icon-secondary"><i class="ri-draggable text-[18px]"></i></span>
                        <div class="min-w-0 flex-1">
                            <h3 x-show="!editing" class="truncate text-body-semibold text-text-primary">{{ $chapter->title }}</h3>
                            <form x-show="editing" x-cloak method="POST" action="{{ route('studio.chapters.update', $chapter) }}" class="flex gap-2">
                                @csrf @method('PUT')
                                <x-ui.input name="title" size="small" :value="$chapter->title" required />
                                <x-ui.button size="small">{{ __('Save') }}</x-ui.button>
                                <x-ui.button type="button" size="small" variant="ghost" @click="editing = false">{{ __('Cancel') }}</x-ui.button>
                            </form>
                        </div>
                        <x-ui.button :href="route('studio.lessons.create', $chapter)" size="small" variant="secondary" icon="ri-add-line">{{ __('Lesson') }}</x-ui.button>
                        <x-ui.dropdown>
                            <x-slot:trigger><x-ui.button type="button" size="small" variant="ghost" icon="ri-more-2-fill" icon-only>{{ __('More') }}</x-ui.button></x-slot:trigger>
                            <x-ui.dropdown-item type="button" icon="ri-edit-line" @click="editing = true">{{ __('Rename') }}</x-ui.dropdown-item>
                            <form method="POST" action="{{ route('studio.chapters.destroy', $chapter) }}" onsubmit="return confirm(@js(__('Delete this chapter and its lessons?')))">@csrf @method('DELETE')
                                <x-ui.dropdown-item icon="ri-delete-bin-line" danger>{{ __('Delete') }}</x-ui.dropdown-item>
                            </form>
                        </x-ui.dropdown>
                    </header>
                    <ul class="flex min-h-10 flex-col p-1.5" x-sort="save()" x-sort:group="lessons">
                        @foreach ($chapter->lessons as $lesson)
                            <li data-lesson="{{ $lesson->id }}" x-sort:item="{{ $lesson->id }}" class="group flex cursor-grab items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-background-secondary-hover">
                                <i class="ri-draggable text-foreground-icon-quaternary"></i>
                                <i class="ri-file-text-line text-foreground-icon-tertiary"></i>
                                <a href="{{ route('studio.lessons.edit', $lesson) }}" class="min-w-0 flex-1 truncate text-body-medium text-text-primary hover:underline" x-sort:ignore>{{ $lesson->title }}</a>
                                @if ($lesson->video_url)<i class="ri-video-line text-foreground-icon-tertiary" title="{{ __('Video') }}"></i>@endif
                                @if ($lesson->quiz)<x-ui.chip color="purple">{{ __('Quiz') }}</x-ui.chip>@endif
                                @if ($lesson->assignment)<x-ui.chip color="cyan">{{ __('Assignment') }}</x-ui.chip>@endif
                                @if ($lesson->include_in_preview)<x-ui.chip color="green">{{ __('Preview') }}</x-ui.chip>@endif
                                <a href="{{ route('lessons.show', [$course, $lesson]) }}" target="_blank" class="opacity-0 group-hover:opacity-100 text-foreground-icon-tertiary hover:text-foreground-icon-primary" x-sort:ignore title="{{ __('Student view') }}"><i class="ri-external-link-line"></i></a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @empty
                <x-ui.card><x-ui.empty icon="ri-list-check-2" :title="__('No chapters yet')" :description="__('Start by adding your first chapter.')" /></x-ui.card>
            @endforelse
        </div>

        <x-ui.card>
            <form method="POST" action="{{ route('studio.chapters.store', $course) }}" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                @csrf
                <x-ui.input name="title" :label="__('New chapter')" :placeholder="__('Chapter title')" required class="flex-1" />
                <x-ui.button icon="ri-add-line">{{ __('Add chapter') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
