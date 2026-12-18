<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Webhook;
use App\Services\Webhooks\UrlGuard;
use App\Services\Webhooks\WebhookDispatcher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class WebhookController extends Controller
{
    public function create()
    {
        return view('studio.integrations.webhook-form', ['webhook' => new Webhook(['events' => []]), 'deliveries' => collect()]);
    }

    public function store(Request $request, UrlGuard $guard)
    {
        $data = $this->validated($request, $guard);
        $webhook = Webhook::query()->create([...$data, 'secret' => Webhook::newSecret(), 'created_by' => $request->user()->id]);

        return redirect()->route('studio.integrations.webhooks.edit', $webhook)
            ->with('success', __('Webhook added. Use the signing secret below to verify deliveries.'));
    }

    public function edit(Webhook $webhook)
    {
        return view('studio.integrations.webhook-form', [
            'webhook' => $webhook,
            'deliveries' => $webhook->deliveries()->limit(Webhook::KEEP_DELIVERIES)->get(),
        ]);
    }

    public function update(Request $request, Webhook $webhook, UrlGuard $guard)
    {
        $data = $this->validated($request, $guard);
        $webhook->fill($data);
        if ($webhook->active && ($webhook->isDirty('active') || $webhook->auto_disabled_at)) {
            // Switched back on: start counting failures afresh.
            $webhook->forceFill(['failure_count' => 0, 'auto_disabled_at' => null]);
        }
        if ($request->boolean('rotate_secret')) {
            $webhook->secret = Webhook::newSecret();
        }
        $webhook->save();

        return back()->with('success', $request->boolean('rotate_secret') ? __('Webhook saved with a new signing secret.') : __('Webhook saved.'));
    }

    public function destroy(Webhook $webhook)
    {
        $webhook->delete();

        return redirect()->route('studio.integrations.index')->with('success', __('Webhook deleted.'));
    }

    /** Send a test delivery now and report the result. */
    public function test(Webhook $webhook, WebhookDispatcher $dispatcher)
    {
        $delivery = $dispatcher->deliver($webhook, 'webhook.test', ['message' => 'This is a test delivery from LMSLite.']);

        return back()->with(
            $delivery->succeeded() ? 'success' : 'error',
            $delivery->succeeded()
                ? __('Test delivery sent. The endpoint answered :code.', ['code' => $delivery->response_code])
                : __('Test delivery failed: :reason', ['reason' => $delivery->response_code ? 'HTTP '.$delivery->response_code : $delivery->response]),
        );
    }

    protected function validated(Request $request, UrlGuard $guard): array
    {
        $data = $request->validate([
            'url' => ['bail', 'required', 'string', 'max:2000', 'url:http,https', function (string $attribute, mixed $value, \Closure $fail) use ($guard) {
                try {
                    $guard->resolve((string) $value);
                } catch (InvalidArgumentException $e) {
                    $fail($e->getMessage());
                }
            }],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['string', Rule::in(Webhook::EVENTS)],
            'active' => ['boolean'],
        ], ['events.required' => __('Choose at least one event.')]);

        return [...$data, 'events' => array_values(array_unique($data['events'])), 'active' => $request->boolean('active')];
    }
}
