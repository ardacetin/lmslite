<x-layouts.app :title="__('Newsletter settings')" width="max-w-5xl">
    @include('studio.newsletter._header', ['active' => 'settings'])

    <form method="POST" action="{{ route('studio.newsletter.settings.update') }}" class="mt-5 flex flex-col gap-5" data-unsaved>
        @csrf @method('PUT')
        <x-ui.card :title="__('Subscription')">
            <div class="flex flex-col gap-5">
                <x-ui.switch name="newsletter_enabled" :checked="$settings['newsletter_enabled']" :label="__('Newsletter')"
                    :description="__('Shows the sign-up form at the bottom of the site, on the sign-up page and in account settings.')" />
                <x-ui.switch name="newsletter_double_opt_in" :checked="$settings['newsletter_double_opt_in']" :label="__('Ask visitors to confirm by email')"
                    :description="__('Recommended. Visitors who subscribe with the form get a confirmation link first, so nobody can sign up someone else. Learners subscribing their own address are not asked.')" />
                <x-ui.input name="newsletter_batch_size" type="number" min="1" max="500" :label="__('Emails per minute')" :value="$settings['newsletter_batch_size']" required class="sm:w-48"
                    :hint="__('Mail providers limit how many emails you may send an hour. Stay under your provider\'s limit: 20 a minute is 1,200 an hour.')" />
            </div>
        </x-ui.card>

        <x-ui.card :title="__('New course email')" :description="__('When a course is published for the first time, an email about it is prepared for subscribers.')">
            <div class="flex flex-col gap-5">
                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-1 text-body-medium text-text-primary">{{ __('When a course is published') }}</legend>
                    <x-ui.radio name="newsletter_new_course" value="draft" :checked="$settings['newsletter_new_course'] === 'draft'" :label="__('Prepare a draft campaign for me to check and send')" />
                    <x-ui.radio name="newsletter_new_course" value="send" :checked="$settings['newsletter_new_course'] === 'send'" :label="__('Send it to all subscribers automatically')" />
                    <x-ui.radio name="newsletter_new_course" value="off" :checked="$settings['newsletter_new_course'] === 'off'" :label="__('Do nothing')" />
                </fieldset>
                <x-ui.input name="newsletter_new_course_subject" :label="__('Subject')" :value="$settings['newsletter_new_course_subject']" required maxlength="200" />
                <x-ui.textarea name="newsletter_new_course_body" :label="__('Content')" rows="10" :value="$settings['newsletter_new_course_body']" required
                    :hint="__('Markdown supported. Links: [text](address).')" />
                <dl class="grid gap-2 text-body-2-regular sm:grid-cols-2">
                    @foreach (['course' => __('Course title'), 'course_url' => __('Course link'), 'course_summary' => __('Short introduction of the course'), 'instructor' => __('Instructor names'), 'name' => __('Subscriber name'), 'site_name' => __('Site name'), 'courses_url' => __('Link to all courses')] as $token => $desc)
                        <div class="flex items-center justify-between gap-3"><dt><code class="rounded bg-background-tertiary-default px-1.5 py-0.5 font-mono text-caption-1-medium text-text-primary">&#123;&#123;{{ $token }}&#125;&#125;</code></dt><dd class="text-end text-text-secondary">{{ $desc }}</dd></div>
                    @endforeach
                </dl>
            </div>
        </x-ui.card>

        <div><x-ui.button icon="ri-save-line">{{ __('Save') }}</x-ui.button></div>
    </form>
</x-layouts.app>
