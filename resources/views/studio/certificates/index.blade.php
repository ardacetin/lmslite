<x-layouts.app :title="__('Certificates')">
    <x-ui.page-header :title="__('Certificates')">
        @if (auth()->user()->isModerator())
            <x-slot:actions><x-ui.button type="button" icon="ri-add-line" x-data @click="$dispatch('open-modal', 'issue')">{{ __('Issue certificate') }}</x-ui.button></x-slot:actions>
        @endif
    </x-ui.page-header>
    <x-ui.card :padding="false" class="mt-6">
        <form method="GET" class="flex flex-col gap-2 border-b border-separator-border p-3 sm:flex-row">
            <x-ui.input name="q" size="small" icon="ri-search-line" :value="request('q')" :placeholder="__('Search learner…')" class="sm:w-64" />
            <div class="sm:w-64"><x-ui.select name="course" size="small" :options="$courses" :value="request('course')" :placeholder="__('All courses')" onchange="this.form.submit()" /></div>
        </form>
        @if ($certificates->isEmpty())
            <x-ui.empty filterable icon="ri-award-line" :title="__('No certificates yet')" />
        @else
            <x-ui.table>
                <x-slot:head><th>{{ __('Learner') }}</th><th>{{ __('For') }}</th><th>{{ __('Issued') }}</th><th>{{ __('Status') }}</th><th></th></x-slot:head>
                @foreach ($certificates as $certificate)
                    <tr>
                        <td><div class="flex items-center gap-2"><x-ui.avatar :user="$certificate->user" size="sm" />{{ $certificate->user->name }}</div></td>
                        <td class="text-text-secondary">{{ $certificate->title() }}</td>
                        <td class="whitespace-nowrap text-text-secondary">{{ $certificate->issue_date->translatedFormat('d M Y') }}</td>
                        <td>@if ($certificate->published)<x-ui.chip color="green">{{ __('Published') }}</x-ui.chip>@else<x-ui.chip>{{ __('Hidden') }}</x-ui.chip>@endif</td>
                        <td class="text-end whitespace-nowrap">
                            <x-ui.button :href="route('certificates.show', $certificate)" variant="ghost" size="small" icon="ri-eye-line" icon-only target="_blank">{{ __('View') }}</x-ui.button>
                            <x-ui.confirm-form :action="route('studio.certificates.update', $certificate)" method="PUT">
                                <input type="hidden" name="published" value="{{ $certificate->published ? 0 : 1 }}">
                                <x-ui.button variant="ghost" size="small" :icon="$certificate->published ? 'ri-eye-off-line' : 'ri-eye-2-line'" icon-only>{{ $certificate->published ? __('Hide') : __('Publish') }}</x-ui.button>
                            </x-ui.confirm-form>
                            @can('delete', $certificate)
                                <x-ui.confirm-form :action="route('studio.certificates.destroy', $certificate)" method="DELETE" :confirm="__('Revoke this certificate?')"><x-ui.button variant="ghost" size="small" icon="ri-delete-bin-line" icon-only>{{ __('Revoke') }}</x-ui.button></x-ui.confirm-form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
        @endif
    </x-ui.card>
    {{ $certificates->links() }}

    <x-ui.modal name="issue" :title="__('Issue certificate')" :show="$errors->has('email') || $errors->has('course_id')">
        <form method="POST" action="{{ route('studio.certificates.store') }}" class="flex flex-col gap-3">
            @csrf
            <x-ui.input name="email" type="email" :label="__('Learner email')" required />
            <x-ui.select name="course_id" :label="__('Course')" :options="$courses" :placeholder="__('None')" />
            <x-ui.select name="batch_id" :label="__('Batch')" :options="$batches" :placeholder="__('None')" />
            <x-ui.input name="expiry_date" type="date" :label="__('Expiry date (optional)')" />
            <div class="flex justify-end"><x-ui.button icon="ri-award-line">{{ __('Issue') }}</x-ui.button></div>
        </form>
    </x-ui.modal>
</x-layouts.app>
