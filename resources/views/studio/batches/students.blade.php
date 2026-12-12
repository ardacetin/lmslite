<x-layouts.app :title="$batch->title" width="max-w-6xl">
    @include('studio.batches._header', ['active' => 'students'])
    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_300px]">
        <form method="POST" action="{{ route('studio.batches.certificates', $batch) }}" x-data="{ all: false }">
            @csrf
            <x-ui.card :padding="false">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-separator-border p-3">
                    <x-ui.input name="q" size="small" icon="ri-search-line" :value="request('q')" :placeholder="__('Search…')" form="search-students" class="sm:w-56" />
                    <x-ui.button :href="route('studio.batches.students.export', $batch)" size="small" variant="ghost" icon="ri-file-excel-2-line">{{ __('Export to Excel') }}</x-ui.button>
                    <x-ui.button size="small" variant="secondary" icon="ri-award-line" :onclick="'return confirm('.\Illuminate\Support\Js::from(__('Issue batch certificates to the selected learners?')).')'">{{ __('Issue certificates') }}</x-ui.button>
                </div>
                @if ($students->isEmpty())
                    <x-ui.empty filterable icon="ri-user-line" :title="__('No students yet')" />
                @else
                    <x-ui.table>
                        <x-slot:head>
                            <th class="w-8"><input type="checkbox" class="size-4 accent-accent-600" @change="$root.querySelectorAll('[data-user]').forEach(c => c.checked = $event.target.checked)"></th>
                            <th>{{ __('Student') }}</th>
                            @foreach ($batch->courses as $course)<th class="max-w-32 truncate" title="{{ $course->title }}">{{ \Illuminate\Support\Str::limit($course->title, 18) }}</th>@endforeach
                            <th></th>
                        </x-slot:head>
                        @foreach ($students as $student)
                            <tr>
                                <td><input type="checkbox" data-user name="users[]" value="{{ $student->id }}" class="size-4 accent-accent-600"></td>
                                <td>
                                    <div class="flex items-center gap-2"><x-ui.avatar :user="$student" size="sm" />
                                        <div><div class="text-body-medium text-text-primary">{{ $student->name }} @if(isset($certified[$student->id]))<i class="ri-award-fill text-yellow-500" title="{{ __('Certified') }}"></i>@endif</div><div class="text-caption-1-regular text-text-tertiary">{{ $student->email }}</div></div>
                                    </div>
                                </td>
                                @foreach ($batch->courses as $course)
                                    <td class="tabular-nums text-text-secondary">%{{ round($progress[$student->id][$course->id]->progress ?? 0) }}</td>
                                @endforeach
                                <td class="text-end">
                                    <button type="submit" form="remove-{{ $student->id }}" class="text-foreground-icon-tertiary hover:text-foreground-icon-error" title="{{ __('Remove') }}"><i class="ri-user-unfollow-line"></i></button>
                                </td>
                            </tr>
                        @endforeach
                    </x-ui.table>
                @endif
            </x-ui.card>
        </form>
        <form id="search-students" method="GET"></form>
        @foreach ($students as $student)
            <form id="remove-{{ $student->id }}" method="POST" action="{{ route('studio.batches.students.destroy', [$batch, $student]) }}" onsubmit="return confirm(@js(__('Remove this learner from the batch?')))">@csrf @method('DELETE')</form>
        @endforeach

        <x-ui.card :title="__('Add students')" :description="__('Paste email addresses separated by commas or new lines.')">
            <form method="POST" action="{{ route('studio.batches.students.store', $batch) }}" class="flex flex-col gap-3">
                @csrf
                <x-ui.textarea name="emails" rows="6" placeholder="ayse@example.com, mehmet@example.com" required />
                <x-ui.button icon="ri-user-add-line">{{ __('Add') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>
    {{ $students->links() }}
</x-layouts.app>
