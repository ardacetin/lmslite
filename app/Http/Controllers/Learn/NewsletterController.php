<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Services\NewsletterService;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function subscribe(Request $request, NewsletterService $newsletter)
    {
        abort_unless(NewsletterService::enabled(), 404);

        // Bots fill every field; people never see this one.
        if (filled($request->input('website'))) {
            return back()->with('success', __('Thanks! Please check your inbox to confirm your subscription.'));
        }

        $data = $request->validateWithBag('newsletter', [
            'email' => ['required', 'string', 'email', 'max:191'],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        [, $result] = $newsletter->subscribe($data['email'], $data['name'] ?? null, $request->user(), 'form');

        // The same answer for new and known addresses, so the form does not reveal who is subscribed.
        $message = $result === 'pending'
            ? __('Thanks! Please check your inbox to confirm your subscription.')
            : __('You are subscribed to the newsletter.');
        if ($result === 'already' && ! $request->user()) {
            $message = setting('newsletter_double_opt_in')
                ? __('Thanks! Please check your inbox to confirm your subscription.')
                : __('You are subscribed to the newsletter.');
        }

        return back()->with('success', $message);
    }

    /** Toggle from profile settings: the signed-in user's own address. */
    public function toggle(Request $request, NewsletterService $newsletter)
    {
        abort_unless(NewsletterService::enabled(), 404);
        $user = $request->user();

        if ($request->boolean('subscribe')) {
            $newsletter->subscribe($user->email, $user->name, $user, 'profile');

            return back()->with('success', __('You are subscribed to the newsletter.'));
        }

        if ($subscriber = $newsletter->forUser($user)) {
            $newsletter->unsubscribe($subscriber);
        }

        return back()->with('success', __('You are unsubscribed from the newsletter.'));
    }

    public function confirm(string $token, NewsletterService $newsletter)
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();
        $newsletter->confirm($subscriber);

        return view('learn.newsletter.status', ['subscriber' => $subscriber->fresh(), 'state' => 'confirmed']);
    }

    /**
     * From the link in every newsletter. Opening it only asks for confirmation (mail scanners open
     * links on their own); POST unsubscribes: the button, or a mail client's one-click (RFC 8058).
     */
    public function unsubscribe(Request $request, string $token, NewsletterService $newsletter)
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();
        $state = 'ask';

        if ($request->isMethod('post')) {
            if ($request->boolean('resubscribe')) {
                $newsletter->confirm($subscriber);
                $state = 'confirmed';
            } else {
                $newsletter->unsubscribe($subscriber);
                $state = 'unsubscribed';
            }
        } elseif (! $subscriber->isSubscribed()) {
            $state = 'unsubscribed';
        }

        return view('learn.newsletter.status', ['subscriber' => $subscriber->fresh(), 'state' => $state]);
    }
}
