<x-layouts.app :title="__('Sent emails')" width="max-w-5xl">
    <x-ui.page-header :title="__('Sent emails')">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Emails') => route('studio.emails.index'), __('Sent emails') => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>
    <x-ui.card :padding="false" class="mt-6">
        <form method="GET" class="flex flex-col gap-2 border-b border-separator-border p-3 sm:flex-row">
            <div class="sm:w-64"><x-ui.select name="template" size="small" :options="\App\Enums\EmailTemplateKey::options()" :value="request('template')" :placeholder="__('All emails')" onchange="this.form.submit()" /></div>
            <div class="sm:w-40"><x-ui.select name="status" size="small" :options="['sent' => __('Sent'), 'failed' => __('Failed')]" :value="request('status')" :placeholder="__('All statuses')" onchange="this.form.submit()" /></div>
        </form>
        @include('studio.emails._logs', ['logs' => $logs])
    </x-ui.card>
    {{ $logs->links() }}
</x-layouts.app>
