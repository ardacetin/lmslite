<?php

namespace App\Services;

use App\Mail\TemplateMail;
use App\Models\Course;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Support\MailSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Newsletter subscriptions and campaign sending.
 *
 * There is no queue worker in production, so a campaign is sent in small batches: every run of
 * processBatch() sends at most "newsletter_batch_size" emails. Runs come from the scheduler
 * (lms:send-newsletters, every minute), the web cron after page views, and the open campaign page.
 */
class NewsletterService
{
    /** Shared by every path that triggers a batch, so two batches never run at once. */
    public const LOCK = 'lms:newsletter-batch';

    /** Web-cron throttle: at most one batch check per minute from page views. */
    public const TICK = 'lms:newsletter-tick';

    public function __construct(protected LifecycleMailer $mailer) {}

    public static function enabled(): bool
    {
        return (bool) setting('newsletter_enabled');
    }

    /**
     * Subscribe an address. Visitors confirm by email when double opt-in is on; signed-in users
     * subscribing their own address, and addresses an administrator adds, are subscribed at once.
     *
     * @return array{0: NewsletterSubscriber, 1: string} the subscriber and what happened: subscribed, pending or already
     */
    public function subscribe(string $email, ?string $name = null, ?User $user = null, string $source = 'form', bool $trusted = false): array
    {
        $email = NewsletterSubscriber::normalize($email);
        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $email]);

        if ($subscriber->exists && $subscriber->isSubscribed()) {
            return [$subscriber, 'already'];
        }

        $owner = $user && NewsletterSubscriber::normalize($user->email) === $email ? $user : null;
        $subscriber->fill([
            'name' => $subscriber->name ?: ($name ?: $owner?->name),
            'user_id' => $subscriber->user_id ?: $owner?->id,
            'source' => $subscriber->source ?: $source,
            'unsubscribed_at' => null,
        ]);

        if ($trusted || $owner || ! setting('newsletter_double_opt_in')) {
            $subscriber->fill(['status' => NewsletterSubscriber::SUBSCRIBED, 'confirmed_at' => now()])->save();

            return [$subscriber, 'subscribed'];
        }

        $subscriber->status = NewsletterSubscriber::PENDING;
        $subscriber->token = Str::random(48);
        $subscriber->save();
        $this->sendConfirmation($subscriber);

        return [$subscriber, 'pending'];
    }

    public function confirm(NewsletterSubscriber $subscriber): void
    {
        if (! $subscriber->isSubscribed()) {
            $subscriber->update(['status' => NewsletterSubscriber::SUBSCRIBED, 'confirmed_at' => now(), 'unsubscribed_at' => null]);
        }
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): void
    {
        if ($subscriber->status !== NewsletterSubscriber::UNSUBSCRIBED) {
            $subscriber->update(['status' => NewsletterSubscriber::UNSUBSCRIBED, 'unsubscribed_at' => now()]);
        }
        // Anything still waiting for this address in a running campaign is dropped.
        NewsletterDelivery::where('subscriber_id', $subscriber->id)->where('status', 'pending')->update(['status' => 'skipped']);
    }

    /** The subscription row for a user's own address, if any. */
    public function forUser(User $user): ?NewsletterSubscriber
    {
        return NewsletterSubscriber::where('email', NewsletterSubscriber::normalize($user->email))->first();
    }

    protected function sendConfirmation(NewsletterSubscriber $subscriber): void
    {
        $url = $this->mailer->siteUrls()->route('newsletter.confirm', $subscriber->token);
        $site = (string) setting('site_name');
        $body = __('Hello,')."\n\n"
            .__('Please confirm that you want to receive the :site newsletter.', ['site' => $this->mailer->escape($site)])."\n\n"
            .'['.__('Confirm my subscription').']('.$url.')'."\n\n"
            .__('If you did not ask for this, ignore this email and you will not hear from us.');

        try {
            MailSettings::apply();
            Mail::to($subscriber->email)->send(new TemplateMail(__('Confirm your :site newsletter subscription', ['site' => $site]), $body));
        } catch (\Throwable $e) {
            Log::warning('Newsletter confirmation failed', ['subscriber' => $subscriber->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Start sending: everyone subscribed right now gets the campaign. Returns the number of recipients.
     */
    public function start(NewsletterCampaign $campaign): int
    {
        if (! in_array($campaign->status, [NewsletterCampaign::DRAFT, NewsletterCampaign::SCHEDULED], true)) {
            return $campaign->recipients_count;
        }

        $now = now();
        NewsletterSubscriber::subscribed()->select('id')->chunkById(500, function ($subscribers) use ($campaign, $now) {
            NewsletterDelivery::insertOrIgnore($subscribers->map(fn ($s) => [
                'campaign_id' => $campaign->id, 'subscriber_id' => $s->id, 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now,
            ])->all());
        });

        $count = $campaign->deliveries()->count();
        $campaign->update([
            'status' => $count > 0 ? NewsletterCampaign::SENDING : NewsletterCampaign::SENT,
            'started_at' => $now,
            'finished_at' => $count > 0 ? null : $now,
            'recipients_count' => $count,
        ]);

        return $count;
    }

    public function cancel(NewsletterCampaign $campaign): void
    {
        $campaign->deliveries()->where('status', 'pending')->update(['status' => 'skipped']);
        $campaign->update(['status' => NewsletterCampaign::CANCELLED, 'finished_at' => now()]);
    }

    /** Is there anything for the sender to do? Cheap enough to ask once a minute. */
    public function hasWork(): bool
    {
        return NewsletterCampaign::active()->exists();
    }

    /**
     * Send the next batch across active campaigns. Returns the number of emails attempted.
     * Does nothing while mail sending is off: campaigns simply wait.
     */
    public function processBatch(?int $limit = null): int
    {
        if (! setting('mail_enabled')) {
            return 0;
        }
        $lock = Cache::lock(self::LOCK, 300);
        if (! $lock->get()) {
            return 0;
        }

        try {
            $limit ??= max(1, min(500, (int) setting('newsletter_batch_size', 20)));

            NewsletterCampaign::where('status', NewsletterCampaign::SCHEDULED)->where('scheduled_at', '<=', now())
                ->get()->each(fn ($campaign) => $this->start($campaign));

            $done = 0;
            foreach (NewsletterCampaign::where('status', NewsletterCampaign::SENDING)->orderBy('started_at')->get() as $campaign) {
                if ($done >= $limit) {
                    break;
                }
                $done += $this->sendCampaignBatch($campaign, $limit - $done);
            }

            return $done;
        } finally {
            $lock->release();
        }
    }

    protected function sendCampaignBatch(NewsletterCampaign $campaign, int $limit): int
    {
        MailSettings::apply();
        $deliveries = $campaign->deliveries()->with('subscriber')->where('status', 'pending')->orderBy('id')->take($limit)->get();

        foreach ($deliveries as $delivery) {
            $subscriber = $delivery->subscriber;
            if (! $subscriber || ! $subscriber->isSubscribed()) {
                $delivery->update(['status' => 'skipped']);

                continue;
            }

            [$subject, $body] = $this->render($campaign, $subscriber);
            $unsubscribe = $this->mailer->siteUrls()->route('newsletter.unsubscribe', $subscriber->token);

            try {
                Mail::to($subscriber->email, $subscriber->name)->send(new TemplateMail($subject, $body, $unsubscribe, __('Unsubscribe from the newsletter')));
                $delivery->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
                $campaign->increment('sent_count');
            } catch (\Throwable $e) {
                Log::warning('Newsletter email failed', ['campaign' => $campaign->id, 'subscriber' => $subscriber->id, 'error' => $e->getMessage()]);
                $delivery->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000)]);
                $campaign->increment('failed_count');
            }
        }

        if (! $campaign->deliveries()->where('status', 'pending')->exists()) {
            $campaign->update(['status' => NewsletterCampaign::SENT, 'finished_at' => now()]);
        }

        return $deliveries->count();
    }

    /**
     * Fill the per-recipient placeholders. Course placeholders were filled when the campaign was made.
     *
     * @return array{0: string, 1: string}
     */
    public function render(NewsletterCampaign $campaign, ?NewsletterSubscriber $subscriber = null, ?string $fallbackName = null): array
    {
        $urls = $this->mailer->siteUrls();
        $values = [
            'name' => $this->mailer->escape((string) ($subscriber?->name ?? $fallbackName ?? '')),
            'site_name' => $this->mailer->escape((string) setting('site_name')),
            'courses_url' => $urls->route('courses.index'),
        ];
        $fill = fn (string $text) => preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn ($m) => $values[$m[1]] ?? $m[0], $text);
        // "Merhaba {{name}}," without a name reads "Merhaba,".
        $tidy = fn (string $text) => $values['name'] === '' ? preg_replace('/[ \t]*\{\{\s*name\s*\}\}/', '', $text) : $text;

        $subject = strip_tags(str_replace('\\', '', $fill($tidy($campaign->subject))));

        return [mb_substr($subject, 0, 250), $fill($tidy($campaign->body))];
    }

    /**
     * A course went live: prepare (or send) the "new course" email, once per course.
     */
    public function courseLaunched(Course $course): ?NewsletterCampaign
    {
        $mode = setting('newsletter_new_course', 'draft');
        if (! self::enabled() || $mode === 'off' || ! $course->published) {
            return null;
        }
        // Only a first launch: a course published long ago and put back online is not "new".
        if ($course->published_at && $course->published_at->lt(now()->subDay())) {
            return null;
        }
        if (NewsletterCampaign::where('course_id', $course->id)->exists()) {
            return null;
        }

        $campaign = NewsletterCampaign::create([
            'course_id' => $course->id,
            'status' => NewsletterCampaign::DRAFT,
        ] + $this->courseContent($course));

        if ($mode === 'send') {
            $this->start($campaign);
        }

        return $campaign;
    }

    /** @return array{subject: string, body: string} */
    public function courseContent(Course $course, ?string $subject = null, ?string $body = null): array
    {
        $course->loadMissing('instructors');
        $values = [
            'course' => $this->mailer->escape($course->title),
            'course_url' => $this->mailer->siteUrls()->route('courses.show', $course),
            'course_summary' => $this->mailer->escape((string) Str::limit(strip_tags((string) $course->short_introduction), 400)),
            'instructor' => $this->mailer->escape($course->instructors->pluck('name')->implode(', ')),
        ];
        $fill = fn (string $text) => preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn ($m) => $values[$m[1]] ?? $m[0], $text);

        return [
            'subject' => mb_substr(str_replace('\\', '', $fill($subject ?? (string) setting('newsletter_new_course_subject'))), 0, 250),
            'body' => $fill($body ?? (string) setting('newsletter_new_course_body')),
        ];
    }
}
