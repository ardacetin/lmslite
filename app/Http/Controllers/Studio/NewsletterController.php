<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Mail\TemplateMail;
use App\Models\Course;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Services\NewsletterService;
use App\Support\MailSettings;
use App\Support\Markdown;
use App\Support\Settings;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class NewsletterController extends Controller
{
    public function __construct(protected NewsletterService $newsletter) {}

    public function index()
    {
        return view('studio.newsletter.index', [
            'campaigns' => NewsletterCampaign::query()->with('course')->latest()->paginate(20),
            'counts' => NewsletterSubscriber::query()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function create(Request $request)
    {
        $campaign = new NewsletterCampaign(['subject' => '', 'body' => "Merhaba {{name}},\n\n"]);
        if ($course = Course::published()->find($request->query('course'))) {
            $campaign->fill($this->newsletter->courseContent($course) + ['course_id' => $course->id]);
        }

        return view('studio.newsletter.form', $this->formData($campaign));
    }

    public function store(Request $request)
    {
        $campaign = NewsletterCampaign::create($this->validated($request) + ['status' => NewsletterCampaign::DRAFT, 'created_by' => $request->user()->id]);

        return $this->afterSave($request, $campaign);
    }

    public function edit(NewsletterCampaign $campaign)
    {
        if (! $campaign->isEditable()) {
            return redirect()->route('studio.newsletter.show', $campaign);
        }

        return view('studio.newsletter.form', $this->formData($campaign));
    }

    public function update(Request $request, NewsletterCampaign $campaign)
    {
        abort_unless($campaign->isEditable(), 422);
        $campaign->update($this->validated($request));

        return $this->afterSave($request, $campaign);
    }

    public function show(NewsletterCampaign $campaign)
    {
        if ($campaign->status === NewsletterCampaign::DRAFT) {
            return redirect()->route('studio.newsletter.edit', $campaign);
        }

        return view('studio.newsletter.show', [
            'campaign' => $campaign->load('course', 'author'),
            'failures' => $campaign->deliveries()->with('subscriber')->where('status', 'failed')->latest('updated_at')->take(50)->get(),
            'html' => $this->previewHtml($campaign),
        ]);
    }

    public function destroy(NewsletterCampaign $campaign)
    {
        abort_if($campaign->status === NewsletterCampaign::SENDING, 422);
        $campaign->delete();

        return redirect()->route('studio.newsletter.index')->with('success', __('Campaign deleted.'));
    }

    public function cancel(NewsletterCampaign $campaign)
    {
        abort_unless(in_array($campaign->status, [NewsletterCampaign::SCHEDULED, NewsletterCampaign::SENDING], true), 422);
        $this->newsletter->cancel($campaign);

        return back()->with('success', __('Sending stopped. Subscribers who already got it are not affected.'));
    }

    /** Called by the open campaign page while it is sending, so a batch also goes out without a cron. */
    public function process(NewsletterCampaign $campaign)
    {
        if ($campaign->status === NewsletterCampaign::SENDING || $campaign->status === NewsletterCampaign::SCHEDULED) {
            $this->newsletter->processBatch();
            $campaign->refresh();
        }

        return response()->json([
            'status' => $campaign->status,
            'status_label' => $campaign->statusLabel(),
            'sent' => $campaign->sent_count,
            'failed' => $campaign->failed_count,
            'total' => $campaign->recipients_count,
            'progress' => $campaign->progress(),
            'mail_enabled' => (bool) setting('mail_enabled'),
        ]);
    }

    public function preview(Request $request)
    {
        $campaign = new NewsletterCampaign([
            'subject' => (string) $request->input('subject', ''),
            'body' => (string) $request->input('body', ''),
        ]);

        return response($this->previewHtml($campaign, $request->user()->name));
    }

    protected function previewHtml(NewsletterCampaign $campaign, ?string $name = null): string
    {
        [$subject, $body] = $this->newsletter->render($campaign, null, $name ?? 'Ayşe');

        return view('emails.template', [
            'html' => '<p style="margin:0 0 16px;font-size:12px;color:#8a8a8a;">'.e(__('Subject')).': <strong style="color:#171717;">'.e($subject).'</strong></p>'.Markdown::render($body),
            'unsubscribeUrl' => '#',
            'unsubscribeLabel' => __('Unsubscribe from the newsletter'),
        ])->render();
    }

    /** Save, then do what the pressed button asked: test, schedule or send. */
    protected function afterSave(Request $request, NewsletterCampaign $campaign)
    {
        switch ($request->input('action')) {
            case 'test':
                return $this->sendTest($request, $campaign);

            case 'schedule':
                $request->validate(['scheduled_at' => ['required', 'date', 'after:now']], [], ['scheduled_at' => __('Send at')]);
                $campaign->update(['status' => NewsletterCampaign::SCHEDULED, 'scheduled_at' => $request->date('scheduled_at')]);

                return redirect()->route('studio.newsletter.show', $campaign)->with('success', __('Campaign scheduled for :date.', ['date' => $campaign->scheduled_at->translatedFormat('d M Y H:i')]));

            case 'send':
                if (! setting('mail_enabled')) {
                    return redirect()->route('studio.newsletter.edit', $campaign)->with('error', __('Mail sending is off. Turn it on under Settings → Emails first.'));
                }
                $count = $this->newsletter->start($campaign);
                if ($count === 0) {
                    return redirect()->route('studio.newsletter.show', $campaign)->with('error', __('There are no subscribers yet, so nothing was sent.'));
                }

                return redirect()->route('studio.newsletter.show', $campaign)->with('success', trans_choice('Sending started to :count subscriber.|Sending started to :count subscribers.', $count, ['count' => $count]));

            default:
                if ($campaign->status === NewsletterCampaign::SCHEDULED && $request->input('action') === 'unschedule') {
                    $campaign->update(['status' => NewsletterCampaign::DRAFT, 'scheduled_at' => null]);
                }

                return redirect()->route('studio.newsletter.edit', $campaign)->with('success', __('Campaign saved.'));
        }
    }

    protected function sendTest(Request $request, NewsletterCampaign $campaign)
    {
        MailSettings::refresh();
        [$subject, $body] = $this->newsletter->render($campaign, null, $request->user()->name);

        try {
            Mail::to($request->user()->email)->send(new TemplateMail('[TEST] '.$subject, $body, '#', __('Unsubscribe from the newsletter')));
        } catch (\Throwable $e) {
            return redirect()->route('studio.newsletter.edit', $campaign)->with('error', __('Sending failed: :error', ['error' => mb_substr($e->getMessage(), 0, 200)]));
        }

        return redirect()->route('studio.newsletter.edit', $campaign)->with('success', MailSettings::isLive()
            ? __('Test email sent to :email.', ['email' => $request->user()->email])
            : __('Mail sending is off, so the test email was written to the log instead.'));
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:50000'],
            'course_id' => ['nullable', 'integer', Rule::exists('courses', 'id')],
        ]);
    }

    protected function formData(NewsletterCampaign $campaign): array
    {
        return [
            'campaign' => $campaign,
            'recipients' => NewsletterSubscriber::subscribed()->count(),
            'courses' => Course::published()->latest('published_at')->take(100)->get(['id', 'title', 'slug', 'short_introduction']),
        ];
    }

    // Subscribers

    public function subscribers(Request $request)
    {
        $query = NewsletterSubscriber::query()
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($q) => $q->where('email', 'like', '%'.$term.'%')->orWhere('name', 'like', '%'.$term.'%')))
            ->when(in_array($request->query('status'), NewsletterSubscriber::STATUSES, true), fn ($q) => $q->where('status', $request->query('status')));

        return view('studio.newsletter.subscribers', [
            'subscribers' => $query->latest()->paginate(30)->withQueryString(),
            'counts' => NewsletterSubscriber::query()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    /** Add addresses by hand: one per line, "email" or "Name <email>" or "email, Name". */
    public function addSubscribers(Request $request)
    {
        $request->validate(['emails' => ['required', 'string', 'max:200000'], 'consent' => ['accepted']], [], ['consent' => __('Consent')]);

        $added = $skipped = 0;
        $invalid = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) $request->input('emails')) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            [$email, $name] = $this->parseLine($line);
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
                $invalid[] = $line;

                continue;
            }
            [, $result] = $this->newsletter->subscribe($email, $name, null, 'admin', trusted: true);
            $result === 'already' ? $skipped++ : $added++;
        }

        $message = trans_choice(':count address added.|:count addresses added.', $added, ['count' => $added]);
        if ($skipped) {
            $message .= ' '.trans_choice(':count was already subscribed.|:count were already subscribed.', $skipped, ['count' => $skipped]);
        }
        if ($invalid) {
            $message .= ' '.__('Skipped invalid lines: :lines', ['lines' => mb_substr(implode(', ', array_slice($invalid, 0, 10)), 0, 300)]);
        }

        return back()->with($added || $skipped ? 'success' : 'error', $message);
    }

    /** @return array{0: string, 1: ?string} */
    protected function parseLine(string $line): array
    {
        if (preg_match('/^(.*)<([^>]+)>\s*$/', $line, $m)) {
            return [NewsletterSubscriber::normalize($m[2]), trim($m[1], " \t\"'") ?: null];
        }
        $parts = array_map('trim', preg_split('/[,;\t]/', $line, 2));
        if (filter_var($parts[0], FILTER_VALIDATE_EMAIL)) {
            return [NewsletterSubscriber::normalize($parts[0]), ($parts[1] ?? '') ?: null];
        }
        if (isset($parts[1]) && filter_var($parts[1], FILTER_VALIDATE_EMAIL)) {
            return [NewsletterSubscriber::normalize($parts[1]), $parts[0] ?: null];
        }

        return [NewsletterSubscriber::normalize($parts[0]), null];
    }

    public function toggleSubscriber(NewsletterSubscriber $subscriber)
    {
        if ($subscriber->isSubscribed()) {
            $this->newsletter->unsubscribe($subscriber);

            return back()->with('success', __(':email unsubscribed.', ['email' => $subscriber->email]));
        }
        $this->newsletter->confirm($subscriber);

        return back()->with('success', __(':email subscribed.', ['email' => $subscriber->email]));
    }

    public function destroySubscriber(NewsletterSubscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('success', __(':email deleted.', ['email' => $subscriber->email]));
    }

    public function exportSubscribers(Request $request)
    {
        $rows = NewsletterSubscriber::query()
            ->when(in_array($request->query('status'), NewsletterSubscriber::STATUSES, true), fn ($q) => $q->where('status', $request->query('status')))
            ->orderBy('email')->get()
            ->map(fn (NewsletterSubscriber $s) => [$s->email, (string) $s->name, $s->statusLabel(), $s->sourceLabel(), $s->created_at?->format('Y-m-d H:i'), $s->confirmed_at?->format('Y-m-d H:i'), $s->unsubscribed_at?->format('Y-m-d H:i')])
            ->all();

        return Spreadsheet::download('bulten-aboneleri-'.now()->format('Y-m-d').'.xlsx', [
            __('Subscribers') => [
                'headers' => [__('Email'), __('Name'), __('Status'), __('Source'), __('Subscribed at'), __('Confirmed at'), __('Unsubscribed at')],
                'widths' => [36, 24, 18, 18, 18, 18, 18],
                'rows' => $rows,
            ],
        ]);
    }

    // Settings

    public function settings()
    {
        return view('studio.newsletter.settings', ['settings' => app(Settings::class)->all()]);
    }

    public function updateSettings(Request $request, Settings $settings)
    {
        $data = $request->validate([
            'newsletter_enabled' => ['boolean'],
            'newsletter_double_opt_in' => ['boolean'],
            'newsletter_batch_size' => ['required', 'integer', 'min:1', 'max:500'],
            'newsletter_new_course' => ['required', Rule::in(['off', 'draft', 'send'])],
            'newsletter_new_course_subject' => ['required', 'string', 'max:200'],
            'newsletter_new_course_body' => ['required', 'string', 'max:20000'],
        ]);
        $data['newsletter_enabled'] = $request->boolean('newsletter_enabled');
        $data['newsletter_double_opt_in'] = $request->boolean('newsletter_double_opt_in');
        $settings->set($data);

        return back()->with('success', __('Newsletter settings saved.'));
    }
}
