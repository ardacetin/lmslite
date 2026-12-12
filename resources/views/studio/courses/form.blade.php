<x-layouts.app :title="$course->exists ? $course->title : __('New course')" width="max-w-5xl">
    @include('studio.courses._header', ['active' => 'details'])

    <form data-unsaved method="POST" action="{{ $course->exists ? route('studio.courses.update', $course) : route('studio.courses.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-5 lg:grid-cols-[1fr_300px]">
        @csrf
        @if ($course->exists) @method('PUT') @endif
        <div class="flex flex-col gap-5">
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="title" :label="__('Title')" :value="$course->title" required />
                    <x-ui.textarea name="short_introduction" :label="__('Short introduction')" rows="2" :value="$course->short_introduction" :hint="__('Shown on course cards (max 500 characters).')" />
                    <x-ui.textarea name="description" :label="__('Description')" rows="10" :value="$course->description" markdown />
                </div>
            </x-ui.card>
        </div>
        <div class="flex flex-col gap-5 lg:self-start" data-sticky>
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.select name="category_id" :label="__('Category')" :options="$categories" :value="$course->category_id" :placeholder="__('None')" />
                    <x-ui.input name="tags" :label="__('Tags')" :value="implode(', ', $course->tags ?? [])" :hint="__('Comma separated')" />
                    <x-ui.input name="video_link" type="url" :label="__('Preview video')" :value="$course->video_link" placeholder="https://youtube.com/…" />
                    <x-ui.field :label="__('Cover image')" name="image">
                        @if ($course->image_url)
                            <img src="{{ $course->image_url }}" alt="" class="mb-2 aspect-video w-full rounded-2lg object-cover">
                            <x-ui.checkbox name="remove_image" :label="__('Remove image')" />
                        @endif
                        <input type="file" name="image" accept="image/*" class="mt-1 block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                    </x-ui.field>
                    <x-ui.field :label="__('Instructors')" name="instructors" :hint="__('Hold Ctrl/Cmd to select several.')">
                        @php $selected = old('instructors', $course->exists ? $course->instructors->pluck('id')->all() : [auth()->id()]); @endphp
                        <select name="instructors[]" multiple size="5" class="w-full rounded-2lg border-0 bg-background-tertiary-default p-2 text-body-regular text-text-primary outline-none ring-2 ring-inset ring-transparent focus:ring-border-button-active">
                            @foreach ($instructors as $instructor)
                                <option value="{{ $instructor->id }}" @selected(in_array($instructor->id, $selected))>{{ $instructor->name }}</option>
                            @endforeach
                        </select>
                    </x-ui.field>
                </div>
                <x-slot:footer>
                    @if ($course->exists)
                        @can('delete', $course)
                            <button type="submit" form="delete-course" class="me-auto text-body-medium text-text-destructive hover:underline">{{ __('Delete') }}</button>
                        @endcan
                    @endif
                    <x-ui.button icon="ri-save-line">{{ $course->exists ? __('Save') : __('Create course') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
        </div>
    </form>
    @if ($course->exists)
        <form id="delete-course" method="POST" action="{{ route('studio.courses.destroy', $course) }}" onsubmit="return confirm(@js(__('Delete this course and all its lessons? This cannot be undone.')))">@csrf @method('DELETE')</form>
    @endif
</x-layouts.app>
