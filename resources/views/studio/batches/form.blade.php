<x-layouts.app :title="$batch->exists ? $batch->title : __('New batch')" width="max-w-5xl">
    @include('studio.batches._header', ['active' => 'details'])
    <form data-unsaved method="POST" action="{{ $batch->exists ? route('studio.batches.update', $batch) : route('studio.batches.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-5 lg:grid-cols-[1fr_320px]">
        @csrf
        @if ($batch->exists) @method('PUT') @endif
        <div class="flex min-w-0 flex-col gap-5">
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.input name="title" :label="__('Title')" :value="$batch->title" required />
                    <x-ui.textarea name="description" :label="__('Short description')" rows="2" :value="$batch->description" />
                    <x-ui.textarea name="batch_details" :label="__('Details')" rows="8" :value="$batch->batch_details" markdown />
                </div>
            </x-ui.card>
            <x-ui.card :title="__('Schedule')">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="start_date" type="date" :label="__('Start date')" :value="$batch->start_date?->format('Y-m-d')" required />
                    <x-ui.input name="end_date" type="date" :label="__('End date')" :value="$batch->end_date?->format('Y-m-d')" required />
                    <x-ui.input name="start_time" type="time" :label="__('Start time')" :value="$batch->start_time ? substr($batch->start_time, 0, 5) : null" />
                    <x-ui.input name="end_time" type="time" :label="__('End time')" :value="$batch->end_time ? substr($batch->end_time, 0, 5) : null" />
                    <x-ui.select name="timezone" :label="__('Timezone')" :options="array_combine(timezone_identifiers_list(), timezone_identifiers_list())" :value="$batch->timezone" />
                    <x-ui.select name="medium" :label="__('Format')" :options="\App\Enums\BatchMedium::options()" :value="$batch->medium" />
                </div>
            </x-ui.card>
        </div>
        <div class="flex flex-col gap-5 lg:self-start" data-sticky>
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    <x-ui.switch name="published" :checked="$batch->published" :label="__('Published')" />
                    <x-ui.switch name="allow_self_enrollment" :checked="$batch->allow_self_enrollment" :label="__('Allow self enrollment')" />
                    <x-ui.input name="seat_count" type="number" min="1" :label="__('Seats')" :value="$batch->seat_count" :hint="__('Leave empty for unlimited')" />
                    <x-ui.input name="last_enrollment_date" type="date" :label="__('Enrollment deadline')" :value="$batch->last_enrollment_date?->format('Y-m-d')" />
                    <x-ui.switch name="show_live_class" :checked="$batch->show_live_class" :label="__('Live classes')" />
                    <x-ui.switch name="certification" :checked="$batch->certification" :label="__('Batch certificate')" />
                    <x-ui.select name="category_id" :label="__('Category')" :options="$categories" :value="$batch->category_id" :placeholder="__('None')" />
                    <x-ui.field :label="__('Instructors')" name="instructors">
                        @php $selected = old('instructors', $batch->exists ? $batch->instructors->pluck('id')->all() : [auth()->id()]); @endphp
                        <select name="instructors[]" multiple size="4" class="w-full rounded-2lg border-0 bg-background-tertiary-default p-2 text-body-regular text-text-primary outline-none">
                            @foreach ($instructors as $instructor)<option value="{{ $instructor->id }}" @selected(in_array($instructor->id, $selected))>{{ $instructor->name }}</option>@endforeach
                        </select>
                    </x-ui.field>
                    <x-ui.field :label="__('Cover image')" name="image">
                        @if ($batch->image_url)<img src="{{ $batch->image_url }}" alt="" class="mb-2 aspect-video w-full rounded-2lg object-cover">@endif
                        <input type="file" name="image" accept="image/*" class="block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                    </x-ui.field>
                </div>
                <x-slot:footer>
                    @if ($batch->exists)
                        @can('delete', $batch)<button type="submit" form="delete-batch" class="me-auto text-body-medium text-text-destructive hover:underline">{{ __('Delete') }}</button>@endcan
                    @endif
                    <x-ui.button icon="ri-save-line">{{ $batch->exists ? __('Save') : __('Create batch') }}</x-ui.button>
                </x-slot:footer>
            </x-ui.card>
        </div>
    </form>
    @if ($batch->exists)
        <form id="delete-batch" method="POST" action="{{ route('studio.batches.destroy', $batch) }}" onsubmit="return confirm(@js(__('Delete this batch?')))">@csrf @method('DELETE')</form>
    @endif
</x-layouts.app>
