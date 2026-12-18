@php
    $base = url('/api/v1');
    $endpoints = [
        ['GET', '/users', 'read', __('List users. Filters: email, updated_since (ISO 8601 date or time).')],
        ['GET', '/users/{id}', 'read', __('One user.')],
        ['POST', '/users', 'write', __('Create a learner. Body: name, email, send_welcome (true to email a link for choosing a password).')],
        ['GET', '/users/{id}/progress', 'read', __('The user\'s progress in each course they are enrolled in.')],
        ['GET', '/courses', 'read', __('List courses. Filter: published (true or false).')],
        ['GET', '/courses/{id}', 'read', __('One course with its chapters and lessons.')],
        ['GET', '/courses/{id}/enrollments', 'read', __('Learners of a course with progress % and completed_at. Filter: completed (true or false).')],
        ['POST', '/courses/{id}/enrollments', 'write', __('Enroll a user. Body: user_id or email. Answers 201 when enrolled, 200 when already enrolled.')],
        ['DELETE', '/courses/{id}/enrollments/{user_id}', 'write', __('Remove a user from a course. Answers 204.')],
        ['GET', '/certificates', 'read', __('List certificates. Filters: user_id, course_id.')],
    ];
    $pre = 'overflow-x-auto rounded-2lg bg-background-tertiary-default p-3 font-mono text-caption-1-regular text-text-primary';
@endphp
<x-layouts.app :title="__('API reference')" width="max-w-4xl">
    <x-ui.page-header :title="__('API reference')" :description="__('REST API version 1. Requests and responses are JSON; times are ISO 8601.')">
        <x-slot:breadcrumb><x-ui.breadcrumb :items="[__('API & webhooks') => route('studio.integrations.index'), __('API reference') => null]" /></x-slot:breadcrumb>
    </x-ui.page-header>

    <div class="mt-6 flex flex-col gap-6">
        <x-ui.card :title="__('Authentication')">
            <div class="flex flex-col gap-3 text-body-regular text-text-secondary">
                <p>{{ __('Send an API token in the Authorization header of every request. Tokens with the read permission can call GET endpoints; the write permission is needed for the others.') }}</p>
                <pre class="{{ $pre }}">curl {{ $base }}/courses?per_page=10 \
  -H "Authorization: Bearer lms_your_token" \
  -H "Accept: application/json"</pre>
                <pre class="{{ $pre }}">curl -X POST {{ $base }}/courses/1/enrollments \
  -H "Authorization: Bearer lms_your_token" \
  -H "Content-Type: application/json" \
  -d '{"email": "learner@example.com"}'</pre>
                <p>{{ __('Lists are paginated with page and per_page (at most 100, 25 by default) and return data, links and meta. Each token may make 120 requests a minute.') }}</p>
                <p>{{ __('Errors have the same shape with an HTTP status of 401, 403, 404, 422 or 429:') }}</p>
                <pre class="{{ $pre }}">{"error": {"code": "validation_failed", "message": "The given data was invalid.", "details": {"email": ["The email field is required."]}}}</pre>
            </div>
        </x-ui.card>

        <x-ui.card :title="__('Endpoints')" :description="__('Base address: :url', ['url' => $base])" :padding="false">
            <x-ui.table>
                <x-slot:head><th>{{ __('Request') }}</th><th>{{ __('Permission') }}</th><th>{{ __('Description') }}</th></x-slot:head>
                @foreach ($endpoints as [$method, $path, $ability, $description])
                    <tr>
                        <td class="whitespace-nowrap"><x-ui.chip :color="$method === 'GET' ? 'blue' : ($method === 'DELETE' ? 'red' : 'orange')">{{ $method }}</x-ui.chip> <code class="font-mono text-caption-1-medium text-text-primary">{{ $path }}</code></td>
                        <td class="text-text-secondary">{{ $ability === 'write' ? __('Write') : __('Read') }}</td>
                        <td class="text-text-secondary">{{ $description }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>

        <x-ui.card :title="__('Webhooks')">
            <div class="flex flex-col gap-3 text-body-regular text-text-secondary">
                <p>{{ __('Each event is sent as a POST request with a JSON body. The request times out after 5 seconds; answer with any 2xx status to confirm. After 20 failures in a row the webhook is turned off.') }}</p>
                <dl class="grid gap-1.5 sm:grid-cols-2">
                    @foreach ($events as $event => $label)
                        <div><dt class="inline"><code class="font-mono text-caption-1-medium text-text-primary">{{ $event }}</code></dt> <dd class="inline text-caption-1-regular">— {{ $label }}</dd></div>
                    @endforeach
                </dl>
                <p>{{ __('Headers: X-LMS-Event (the event), X-LMS-Delivery (a unique id, also in the body) and X-LMS-Signature. Example body:') }}</p>
                <pre class="{{ $pre }}">{
  "id": "9b2f6c1e-3f0a-4c7e-9a51-2b8d7f0e4a11",
  "event": "enrollment.created",
  "created_at": "2026-12-19T10:15:00+03:00",
  "data": {
    "enrollment": {
      "id": 42,
      "user": {"id": 7, "name": "Ayşe Yılmaz", "email": "ayse@example.com"},
      "course": {"id": 1, "title": "Laravel", "slug": "laravel"},
      "progress": 0,
      "completed": false,
      "completed_at": null,
      "enrolled_at": "2026-12-19T10:15:00+03:00"
    }
  }
}</pre>
                <p>{{ __('Verify the signature with the webhook\'s signing secret before trusting a request. Compute it over the raw body, exactly as received:') }}</p>
                <pre class="{{ $pre }}">// PHP
$body = file_get_contents('php://input');
$expected = 'sha256=' . hash_hmac('sha256', $body, $secret);
if (! hash_equals($expected, $_SERVER['HTTP_X_LMS_SIGNATURE'] ?? '')) {
    http_response_code(401);
    exit;
}

// Node.js
const crypto = require('crypto');
const expected = Buffer.from('sha256=' + crypto.createHmac('sha256', secret).update(rawBody).digest('hex'));
const received = Buffer.from(req.get('X-LMS-Signature') || '');
const valid = received.length === expected.length && crypto.timingSafeEqual(expected, received);</pre>
            </div>
        </x-ui.card>
    </div>
</x-layouts.app>
