<x-layouts.app :title="__('Add users in bulk')" width="max-w-4xl">
    <x-ui.page-header :title="__('Add users in bulk')" :description="__('Paste a list or upload an Excel file. Full name and email are required for every user.')">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Users') => route('studio.users.index'), __('Add users in bulk') => null]" /></x-slot:breadcrumb>
        <x-slot:actions><x-ui.button :href="route('studio.users.import.template')" variant="secondary" icon="ri-file-excel-2-line">{{ __('Download Excel template') }}</x-ui.button></x-slot:actions>
    </x-ui.page-header>

    <x-ui.tabs class="mt-6" :items="[
        ['label' => __('Copy and paste'), 'href' => route('studio.users.import'), 'active' => $tab === 'paste'],
        ['label' => __('Excel import'), 'href' => route('studio.users.import', ['tab' => 'file']), 'active' => $tab === 'file'],
    ]" />

    <form method="POST" action="{{ route('studio.users.import.preview') }}" enctype="multipart/form-data" class="mt-5 flex flex-col gap-5">
        @csrf
        <input type="hidden" name="source" value="{{ $tab }}">
        <x-ui.card>
            @if ($tab === 'paste')
                <x-ui.textarea name="text" rows="12" :label="__('Users')" required class="font-mono"
                    :hint="__('One user per line: full name and email, separated by a tab, comma or semicolon. You can copy the rows straight from Excel.')"
                    placeholder="Ayşe Yılmaz	ayse.yilmaz@ornek.com&#10;Mehmet Demir; mehmet.demir@ornek.com" />
            @else
                <div class="flex flex-col gap-1.5">
                    <x-ui.label for="file" :required="true">{{ __('Excel or CSV file') }}</x-ui.label>
                    <input id="file" type="file" name="file" required accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                        class="block w-full text-body-2-regular text-text-secondary file:me-3 file:rounded-lg file:border-0 file:bg-background-tertiary-default file:px-3 file:py-1.5 file:text-body-medium file:text-text-primary">
                    @error('file')<p class="text-caption-1-regular text-text-error">{{ $message }}</p>@enderror
                    <p class="text-caption-1-regular text-text-tertiary">{{ __('Use the template: column A full name, column B email. Only the first sheet is read. Up to :max users per file.', ['max' => \App\Services\UserImport::MAX_ROWS]) }}</p>
                </div>
            @endif
            <x-slot:footer><x-ui.button icon="ri-eye-line">{{ __('Check the list') }}</x-ui.button></x-slot:footer>
        </x-ui.card>
    </form>

    <x-ui.card class="mt-5" :title="__('How it works')">
        <ol class="flex list-decimal flex-col gap-1.5 ps-5 text-body-2-regular text-text-secondary">
            <li>{{ __('Check the list: invalid rows and emails that are already registered are shown and skipped.') }}</li>
            <li>{{ __('Choose whether to send a welcome email. It has a “Create your password” button, so users set their own password.') }}</li>
            <li>{{ __('Users are added as learners. You can change roles later from the user list.') }}</li>
        </ol>
        <p class="mt-3 text-body-2-regular text-text-secondary">
            <a href="{{ route('studio.emails.edit', 'invitation') }}" class="text-accent-600 hover:underline">{{ __('Edit the welcome email') }}</a>
        </p>
    </x-ui.card>
</x-layouts.app>
