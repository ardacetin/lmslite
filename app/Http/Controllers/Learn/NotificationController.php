<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('learn.notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(20),
        ]);
    }

    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();
        $url = $notification->data['url'] ?? null;

        return $url && $this->isInternal($url) ? redirect($url) : redirect()->route('notifications.index');
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', __('All notifications marked as read.'));
    }

    /** Only follow links back into this site (same scheme, host and port). */
    protected function isInternal(string $url): bool
    {
        $target = parse_url($url);
        $self = parse_url(url('/'));

        return is_array($target) && is_array($self)
            && ($target['scheme'] ?? null) === ($self['scheme'] ?? null)
            && strcasecmp($target['host'] ?? '', $self['host'] ?? '') === 0
            && ($target['port'] ?? null) === ($self['port'] ?? null)
            && ! isset($target['user']) && ! isset($target['pass']);
    }
}
