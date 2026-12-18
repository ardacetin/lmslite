<?php

namespace App\Services\Webhooks;

use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Closure;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends LMS events to the webhooks subscribed to them. There is no queue in production, so
 * deliveries run after the response has been sent and never slow down the user's request.
 */
class WebhookDispatcher
{
    public const TIMEOUT = 5;

    public function __construct(protected UrlGuard $guard) {}

    /**
     * @param  Closure(): ?array  $data  builds the event data once the response is sent; null skips the event
     */
    public function dispatch(string $event, Closure $data): void
    {
        defer(fn () => rescue(function () use ($event, $data) {
            $hooks = Webhook::query()->where('active', true)->get()->filter->listensTo($event);
            if ($hooks->isEmpty() || ($payload = $data()) === null) {
                return;
            }
            foreach ($hooks as $hook) {
                $this->deliver($hook, $event, $payload);
            }
        }));
    }

    /** POST one signed delivery now and log it. */
    public function deliver(Webhook $hook, string $event, array $data): WebhookDelivery
    {
        $id = (string) Str::uuid();
        $body = json_encode([
            'id' => $id,
            'event' => $event,
            'created_at' => now()->toIso8601String(),
            'data' => $data,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $started = hrtime(true);
        $code = null;
        try {
            // Checked again at send time: DNS may have changed since the hook was saved.
            $ip = $this->guard->resolve($hook->url);
            $response = Http::timeout(self::TIMEOUT)->connectTimeout(self::TIMEOUT)
                ->withoutRedirecting()
                ->withOptions(['curl' => [CURLOPT_RESOLVE => [$this->pin($hook->url, $ip)]]])
                ->withHeaders([
                    'User-Agent' => 'LMSLite-Webhooks/1',
                    'X-LMS-Event' => $event,
                    'X-LMS-Delivery' => $id,
                    'X-LMS-Signature' => self::signature($body, $hook->secret),
                ])
                ->withBody($body, 'application/json')
                ->post($hook->url);
            $code = $response->status();
            $ok = $response->successful();
            $text = $response->body();
        } catch (Throwable $e) {
            $ok = false;
            $text = $e->getMessage();
        }

        $delivery = $hook->deliveries()->create([
            'uuid' => $id,
            'event' => $event,
            'status' => $ok ? 'success' : 'failed',
            'response_code' => $code,
            'response' => Str::limit((string) $text, 1000),
            'duration_ms' => (int) ((hrtime(true) - $started) / 1_000_000),
        ]);

        $this->record($hook, $ok, $code);
        $this->prune($hook);

        return $delivery;
    }

    /** `sha256=` + hex HMAC-SHA256 of the raw body, keyed with the hook's secret. */
    public static function signature(string $body, string $secret): string
    {
        return 'sha256='.hash_hmac('sha256', $body, $secret);
    }

    /** Connect to the address that passed the check, so a second DNS answer cannot point elsewhere. */
    protected function pin(string $url, string $ip): string
    {
        $parts = parse_url($url);
        $port = $parts['port'] ?? (strtolower($parts['scheme']) === 'https' ? 443 : 80);

        return trim($parts['host'], '[]').':'.$port.':'.(str_contains($ip, ':') ? '['.$ip.']' : $ip);
    }

    protected function record(Webhook $hook, bool $ok, ?int $code): void
    {
        $failures = $ok ? 0 : $hook->failure_count + 1;
        $hook->forceFill([
            'last_status' => $ok ? 'success' : 'failed',
            'last_response_code' => $code,
            'last_delivered_at' => now(),
            'failure_count' => $failures,
        ]);
        if ($failures >= Webhook::MAX_FAILURES && $hook->active) {
            $hook->forceFill(['active' => false, 'auto_disabled_at' => now()]);
        }
        $hook->save();
    }

    /** Keep the most recent deliveries only. */
    protected function prune(Webhook $hook): void
    {
        $cutoff = WebhookDelivery::query()->where('webhook_id', $hook->id)
            ->orderByDesc('id')->skip(Webhook::KEEP_DELIVERIES)->value('id');
        if ($cutoff) {
            WebhookDelivery::query()->where('webhook_id', $hook->id)->where('id', '<=', $cutoff)->delete();
        }
    }
}
