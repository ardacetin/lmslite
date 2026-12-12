<x-layouts.app :title="$batch->title" width="max-w-6xl">
    @include('studio.batches._header', ['active' => 'schedule'])

    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        {{-- Live classes --}}
        <x-ui.card :title="__('Live classes')" :padding="false">
            <x-slot:actions><x-ui.button type="button" size="small" icon="ri-add-line" x-data @click="$dispatch('open-modal', 'live-class')">{{ __('New live class') }}</x-ui.button></x-slot:actions>
            @forelse ($batch->liveClasses as $class)
                <div class="flex items-start gap-3 border-b border-separator-border px-4 py-3 last:border-0" x-data="{ edit: false }">
                    <div class="min-w-0 flex-1">
                        <p class="text-body-semibold text-text-primary">{{ $class->title }}</p>
                        <p class="text-caption-1-regular text-text-tertiary">{{ $class->starts_at->translatedFormat('d M Y H:i') }} · {{ __(':min min', ['min' => $class->duration]) }} · {{ $class->provider->label() }}</p>
                        @if ($class->join_url)<a href="{{ $class->join_url }}" target="_blank" class="text-caption-1-medium text-accent-600 hover:underline">{{ __('Join link') }}</a>@endif
                        <form x-show="edit" x-cloak method="POST" action="{{ route('studio.live-classes.update', $class) }}" class="mt-3 grid gap-2 sm:grid-cols-2">
                            @csrf @method('PUT')
                            <x-ui.input name="title" size="small" :value="$class->title" required class="sm:col-span-2" />
                            <x-ui.input name="date" type="date" size="small" :value="$class->starts_at->format('Y-m-d')" required />
                            <x-ui.input name="time" type="time" size="small" :value="$class->starts_at->format('H:i')" required />
                            <x-ui.input name="duration" type="number" size="small" :value="$class->duration" required />
                            <x-ui.select name="provider" size="small" :options="\App\Enums\LiveClassProvider::options()" :value="$class->provider" />
                            <x-ui.input name="join_url" type="url" size="small" :value="$class->join_url" :placeholder="__('Join URL')" class="sm:col-span-2" />
                            <x-ui.input name="start_url" type="url" size="small" :value="$class->start_url" :placeholder="__('Host URL')" class="sm:col-span-2" />
                            <x-ui.input name="recording_url" type="url" size="small" :value="$class->recording_url" :placeholder="__('Recording URL')" class="sm:col-span-2" />
                            <input type="hidden" name="description" value="{{ $class->description }}">
                            <div class="sm:col-span-2"><x-ui.button size="small">{{ __('Save') }}</x-ui.button></div>
                        </form>
                    </div>
                    <x-ui.button type="button" variant="ghost" size="small" icon="ri-edit-line" icon-only @click="edit = !edit">{{ __('Edit') }}</x-ui.button>
                    <x-ui.confirm-form :action="route('studio.live-classes.destroy', $class)" method="DELETE" :confirm="__('Delete this live class?')"><x-ui.button variant="ghost" size="small" icon="ri-delete-bin-line" icon-only>{{ __('Delete') }}</x-ui.button></x-ui.confirm-form>
                </div>
            @empty
                <x-ui.empty icon="ri-vidicon-line" :title="__('No live classes scheduled')" />
            @endforelse
        </x-ui.card>

        {{-- Assessments --}}
        <x-ui.card :title="__('Assessments')" :padding="false">
            @forelse ($batch->assessments as $assessment)
                @continue(! $assessment->assessable)
                <div class="flex items-center gap-3 border-b border-separator-border px-4 py-2.5 last:border-0">
                    <x-ui.chip :color="$assessment->assessable_type === 'quiz' ? 'purple' : 'cyan'">{{ $assessment->assessable_type === 'quiz' ? __('Quiz') : __('Assignment') }}</x-ui.chip>
                    <span class="min-w-0 flex-1 truncate text-body-medium text-text-primary">{{ $assessment->assessable->title }}</span>
                    <x-ui.confirm-form :action="route('studio.batch-assessments.destroy', $assessment)" method="DELETE" :confirm="__('Remove this assessment from the batch?')"><x-ui.button variant="ghost" size="small" icon="ri-close-line" icon-only>{{ __('Remove') }}</x-ui.button></x-ui.confirm-form>
                </div>
            @empty
                <x-ui.empty icon="ri-file-list-3-line" :title="__('No assessments yet')" />
            @endforelse
            <x-slot:footer>
                <form method="POST" action="{{ route('studio.batches.assessments.store', $batch) }}" class="flex w-full flex-wrap gap-2" x-data="{ type: 'quiz' }">
                    @csrf
                    <div class="w-32"><x-ui.select name="assessable_type" size="small" :options="['quiz' => __('Quiz'), 'assignment' => __('Assignment')]" x-model="type" /></div>
                    <div class="min-w-40 flex-1" x-show="type === 'quiz'"><x-ui.select name="assessable_id" size="small" :options="$quizzes" :placeholder="__('Select…')" x-bind:disabled="type !== 'quiz'" /></div>
                    <div class="min-w-40 flex-1" x-show="type === 'assignment'" x-cloak><x-ui.select name="assessable_id" size="small" :options="$assignments" :placeholder="__('Select…')" x-bind:disabled="type !== 'assignment'" /></div>
                    <x-ui.button size="small" icon="ri-add-line">{{ __('Add') }}</x-ui.button>
                </form>
            </x-slot:footer>
        </x-ui.card>
    </div>

    {{-- Timetable --}}
    <x-ui.card :title="__('Timetable')" :padding="false" class="mt-5">
        @if ($batch->timetable->isEmpty())
            <x-ui.empty icon="ri-calendar-line" :title="__('No schedule yet')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Date') }}</th><th>{{ __('Time') }}</th><th>{{ __('Type') }}</th><th>{{ __('Title') }}</th><th></th></x-slot:head>
                @foreach ($batch->timetable as $entry)
                    <tr>
                        <td class="whitespace-nowrap">{{ $entry->date->translatedFormat('D, d M Y') }}</td>
                        <td class="whitespace-nowrap tabular-nums">{{ $entry->start_time ? substr($entry->start_time, 0, 5).'–'.substr((string) $entry->end_time, 0, 5) : '—' }}</td>
                        <td><x-ui.chip>{{ $entry->typeLabel() }}</x-ui.chip></td>
                        <td>{{ $entry->displayTitle() }} @if($entry->milestone)<x-ui.chip color="orange">{{ __('Milestone') }}</x-ui.chip>@endif</td>
                        <td class="text-end"><x-ui.confirm-form :action="route('studio.timetable.destroy', $entry)" method="DELETE" :confirm="__('Delete this timetable entry?')"><x-ui.button variant="ghost" size="small" icon="ri-delete-bin-line" icon-only>{{ __('Delete') }}</x-ui.button></x-ui.confirm-form></td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
        <x-slot:footer>
            <form method="POST" action="{{ route('studio.batches.timetable.store', $batch) }}" class="grid w-full gap-2 sm:grid-cols-6" x-data="{ type: '' }">
                @csrf
                <div class="sm:col-span-1"><x-ui.select name="reference_type" size="small" :options="['' => __('Custom'), 'lesson' => __('Lesson'), 'quiz' => __('Quiz'), 'assignment' => __('Assignment')]" x-model="type" /></div>
                <div class="sm:col-span-2">
                    <div x-show="type === ''"><x-ui.input name="title" size="small" :placeholder="__('Title')" x-bind:disabled="type !== ''" /></div>
                    <div x-show="type === 'lesson'" x-cloak><x-ui.select name="reference_id" size="small" :options="$lessons" :placeholder="__('Select…')" x-bind:disabled="type !== 'lesson'" /></div>
                    <div x-show="type === 'quiz'" x-cloak><x-ui.select name="reference_id" size="small" :options="$quizzes" :placeholder="__('Select…')" x-bind:disabled="type !== 'quiz'" /></div>
                    <div x-show="type === 'assignment'" x-cloak><x-ui.select name="reference_id" size="small" :options="$assignments" :placeholder="__('Select…')" x-bind:disabled="type !== 'assignment'" /></div>
                </div>
                <x-ui.input name="date" type="date" size="small" required />
                <x-ui.input name="start_time" type="time" size="small" />
                <x-ui.input name="end_time" type="time" size="small" />
                <div class="flex items-center gap-3 sm:col-span-6">
                    <input type="hidden" name="milestone" value="0"><x-ui.checkbox name="milestone" :label="__('Milestone')" />
                    <x-ui.button size="small" icon="ri-add-line">{{ __('Add entry') }}</x-ui.button>
                </div>
            </form>
        </x-slot:footer>
    </x-ui.card>

    <x-ui.modal name="live-class" :title="__('Schedule a live class')" :show="$errors->has('title') || $errors->has('time')">
        <form method="POST" action="{{ route('studio.batches.live-classes.store', $batch) }}" class="flex flex-col gap-3">
            @csrf
            <x-ui.input name="title" :label="__('Title')" required />
            <div class="grid grid-cols-3 gap-3">
                <x-ui.input name="date" type="date" :label="__('Date')" :value="today()->format('Y-m-d')" required />
                <x-ui.input name="time" type="time" :label="__('Time')" :value="$batch->start_time ? substr($batch->start_time, 0, 5) : '19:00'" required />
                <x-ui.input name="duration" type="number" :label="__('Minutes')" value="60" required />
            </div>
            <x-ui.select name="provider" :label="__('Provider')" :options="\App\Enums\LiveClassProvider::options()" />
            <x-ui.input name="join_url" type="url" :label="__('Join URL')" placeholder="https://meet.google.com/…" />
            <x-ui.input name="start_url" type="url" :label="__('Host URL (optional)')" />
            <x-ui.textarea name="description" :label="__('Description')" rows="2" />
            <div class="flex justify-end"><x-ui.button icon="ri-calendar-check-line">{{ __('Create') }}</x-ui.button></div>
        </form>
    </x-ui.modal>
</x-layouts.app>
