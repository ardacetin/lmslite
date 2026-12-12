<x-layouts.app :title="$template->key->label()" width="max-w-6xl">
    <x-ui.page-header :title="$template->key->label()" :description="$template->key->description()">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('Emails') => route('studio.emails.index'), $template->key->label() => null]" /></x-slot:breadcrumb>
        <x-slot:actions>
            <x-ui.button type="submit" form="test-template" variant="secondary" icon="ri-send-plane-line">{{ __('Send a test to me') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    <form id="test-template" method="POST" action="{{ route('studio.emails.test', $template) }}">@csrf</form>

    <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_1fr]"
         x-data="{
            html: '',
            async refresh() {
                const form = new FormData($refs.form);
                form.delete('_method');
                const res = await fetch(@js(route('studio.emails.preview', $template)), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: form });
                this.html = await res.text();
            },
            init() { this.refresh() }
         }">
        <form data-unsaved x-ref="form" method="POST" action="{{ route('studio.emails.update', $template) }}" class="flex flex-col gap-5" @input.debounce.600ms="refresh()">
            @csrf @method('PUT')
            <x-ui.card>
                <div class="flex flex-col gap-4">
                    @unless ($template->key->isRequired())
                        <x-ui.switch name="enabled" :checked="$template->enabled" :label="__('Active')" :description="__('When off, this email is never sent.')" />
                    @endunless
                    @if ($template->key->isScheduled())
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.input name="delay_days" type="number" min="1" max="90" :label="$template->key === \App\Enums\EmailTemplateKey::EnrollNudge ? __('Days after sign up') : __('Days without progress')" :value="$template->delay_days" required />
                            <x-ui.input name="max_sends" type="number" min="1" max="10" :label="__('At most, per learner')" :value="$template->max_sends" />
                        </div>
                    @endif
                    <x-ui.input name="subject" :label="__('Subject')" :value="$template->subject" required />
                    <x-ui.textarea name="body" :label="__('Content')" rows="12" :value="$template->body" required :hint="__('Markdown supported. Links: [text](address).')" />
                </div>
                <x-slot:footer><x-ui.button icon="ri-save-line">{{ __('Save') }}</x-ui.button></x-slot:footer>
            </x-ui.card>
            <x-ui.card :title="__('Placeholders')" :description="__('Replaced with the learner\'s details when the email is sent.')">
                <dl class="grid gap-2 text-body-2-regular">
                    @foreach ($template->key->placeholders() as $token => $desc)
                        <div class="flex items-center justify-between gap-3"><dt><code class="rounded bg-background-tertiary-default px-1.5 py-0.5 font-mono text-caption-1-medium text-text-primary">&#123;&#123;{{ $token }}&#125;&#125;</code></dt><dd class="text-end text-text-secondary">{{ $desc }}</dd></div>
                    @endforeach
                </dl>
            </x-ui.card>
        </form>
        <div class="lg:sticky lg:top-16 lg:self-start">
            <x-ui.card :title="__('Preview')" :padding="false">
                <iframe :srcdoc="html" class="h-[620px] w-full rounded-b-2xl bg-[#f5f5f7]" sandbox title="{{ __('Preview') }}"></iframe>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
