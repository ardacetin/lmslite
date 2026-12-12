<x-layouts.app :title="$program->exists ? $program->title : __('New program')" width="max-w-5xl">
    <x-ui.page-header :title="$program->exists ? $program->title : __('New program')">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Manage Programs') => route('studio.programs.index'), ($program->exists ? $program->title : __('New program')) => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            @if ($program->exists)
                <x-ui.button :href="route('programs.show', $program)" variant="secondary" icon="ri-eye-line" target="_blank">{{ __('Student view') }}</x-ui.button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_320px]">
        <div class="flex min-w-0 flex-col gap-5">
            @if ($program->exists)
                <x-ui.card :title="__('Courses')" :description="__('Drag to reorder.')" :padding="false">
                    <ol class="divide-y divide-separator-border" x-data="{
                            async save() {
                                await $nextTick();
                                const courses = [...$el.querySelectorAll('[data-course]')].map(li => Number(li.dataset.course));
                                const res = await fetch(@js(route('studio.programs.courses.reorder', $program)), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ courses }) });
                                const json = await res.json().catch(() => ({}));
                                $store.toasts.push(json.message || 'Error', res.ok ? 'success' : 'error');
                            } }" x-sort="save()">
                        @forelse ($program->courses as $course)
                            <li data-course="{{ $course->id }}" x-sort:item="{{ $course->id }}" class="flex cursor-grab items-center gap-3 px-4 py-2.5">
                                <i class="ri-draggable text-foreground-icon-quaternary"></i>
                                <span class="min-w-0 flex-1 truncate text-body-medium text-text-primary">{{ $course->title }}</span>
                                <x-ui.button type="submit" form="detach-{{ $course->id }}" variant="ghost" size="small" icon="ri-close-line" icon-only x-sort:ignore>{{ __('Remove') }}</x-ui.button>
                            </li>
                        @empty
                            <li class="px-4 py-6 text-center text-body-regular text-text-tertiary">{{ __('No courses yet.') }}</li>
                        @endforelse
                    </ol>
                    @foreach ($program->courses as $course)
                        <form id="detach-{{ $course->id }}" method="POST" action="{{ route('studio.programs.courses.detach', [$program, $course]) }}" onsubmit="return confirm(@js(__('Remove this course from the program?')))">@csrf @method('DELETE')</form>
                    @endforeach
                    <x-slot:footer>
                        <form method="POST" action="{{ route('studio.programs.courses.attach', $program) }}" class="flex w-full gap-2">
                            @csrf
                            <div class="flex-1"><x-ui.select name="course_id" size="small" :options="$availableCourses" :placeholder="__('Select a course…')" required /></div>
                            <x-ui.button size="small" icon="ri-add-line">{{ __('Add course') }}</x-ui.button>
                        </form>
                    </x-slot:footer>
                </x-ui.card>

                <x-ui.card :title="__('Members')" :padding="false">
                    <div class="divide-y divide-separator-border">
                        @forelse ($program->members as $member)
                            <div class="flex items-center gap-2 px-4 py-2"><x-ui.avatar :user="$member" size="sm" /><span class="flex-1 text-body-medium">{{ $member->name }}</span>
                                <x-ui.confirm-form :action="route('studio.programs.members.destroy', [$program, $member])" method="DELETE" :confirm="__('Remove this member from the program?')"><x-ui.button variant="ghost" size="small" icon="ri-close-line" icon-only>{{ __('Remove') }}</x-ui.button></x-ui.confirm-form>
                            </div>
                        @empty
                            <p class="px-4 py-6 text-center text-body-regular text-text-tertiary">{{ __('No members yet.') }}</p>
                        @endforelse
                    </div>
                    <x-slot:footer>
                        <form method="POST" action="{{ route('studio.programs.members.store', $program) }}" class="flex w-full gap-2">
                            @csrf
                            <x-ui.input name="email" type="email" size="small" :placeholder="__('Learner email')" required class="flex-1" />
                            <x-ui.button size="small" icon="ri-user-add-line">{{ __('Add member') }}</x-ui.button>
                        </form>
                    </x-slot:footer>
                </x-ui.card>
            @else
                <x-ui.card><x-ui.empty icon="ri-route-line" :title="__('Save the program first')" :description="__('You can add courses after creating the program.')" /></x-ui.card>
            @endif
        </div>
        <form data-unsaved method="POST" action="{{ $program->exists ? route('studio.programs.update', $program) : route('studio.programs.store') }}" enctype="multipart/form-data">
            @csrf
            @if ($program->exists) @method('PUT') @endif
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="title" :label="__('Title')" :value="$program->title" required />
                    <x-ui.textarea name="description" :label="__('Description')" rows="4" :value="$program->description" />
                    <x-ui.field :label="__('Featured image')" name="image" :hint="__('Shown on the program card and at the top of the program page. JPG, PNG or WebP, up to 4 MB.')">
                        @if ($program->image_url)
                            <img src="{{ $program->image_url }}" alt="" class="mb-2 aspect-video w-full rounded-2lg object-cover">
                            <x-ui.checkbox name="remove_image" :label="__('Remove image')" />
                        @endif
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" class="mt-1 block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                    </x-ui.field>
                    <x-ui.switch name="published" :checked="$program->published" :label="__('Published')" />
                    <x-ui.switch name="enforce_course_order" :checked="$program->enforce_course_order" :label="__('Enforce course order')" />
                </div>
                <x-slot:footer>
                    @if ($program->exists)<button type="submit" form="delete-program" class="me-auto text-body-medium text-text-destructive hover:underline">{{ __('Delete') }}</button>@endif
                    <x-ui.button icon="ri-save-line">{{ $program->exists ? __('Save') : __('Create program') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
        </form>
    </div>
    @if ($program->exists)
        <form id="delete-program" method="POST" action="{{ route('studio.programs.destroy', $program) }}" onsubmit="return confirm(@js(__('Delete this program?')))">@csrf @method('DELETE')</form>
    @endif
</x-layouts.app>
