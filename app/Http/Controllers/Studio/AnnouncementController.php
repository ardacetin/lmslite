<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Notifications\LmsNotification;
use App\Services\LifecycleMailer;
use App\Support\RichText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class AnnouncementController extends Controller
{
    public function index(Course $course)
    {
        $this->authorize('update', $course);

        return view('studio.announcements.index', [
            'course' => $course,
            'announcements' => $course->announcements()->with('author')->paginate(20),
        ]);
    }

    public function create(Course $course)
    {
        $this->authorize('update', $course);

        return view('studio.announcements.form', ['course' => $course, 'announcement' => new CourseAnnouncement]);
    }

    public function store(Request $request, Course $course)
    {
        $this->authorize('update', $course);
        $data = $this->validated($request);

        $announcement = $course->announcements()->create($data + ['user_id' => $request->user()->id]);

        // Everyone enrolled gets an in-app notification; the email is optional and goes out after the response.
        $notification = new LmsNotification(
            'New announcement in :course: :title',
            ['course' => $course->title, 'title' => $announcement->title],
            $announcement->url(),
            'ri-megaphone-line',
        );
        $course->students()->whereKeyNot($request->user()->id)
            ->chunkById(200, fn ($users) => Notification::send($users, $notification));

        if ($request->boolean('send_email')) {
            defer(fn () => app(LifecycleMailer::class)->courseAnnouncement($announcement));
        }

        return redirect()->route('studio.courses.announcements.index', $course)->with('success', __('Announcement posted.'));
    }

    public function edit(CourseAnnouncement $announcement)
    {
        $this->authorize('update', $announcement->course);

        return view('studio.announcements.form', ['course' => $announcement->course, 'announcement' => $announcement]);
    }

    public function update(Request $request, CourseAnnouncement $announcement)
    {
        $this->authorize('update', $announcement->course);
        $announcement->update($this->validated($request));

        return redirect()->route('studio.courses.announcements.index', $announcement->course)->with('success', __('Announcement saved.'));
    }

    public function destroy(CourseAnnouncement $announcement)
    {
        $this->authorize('update', $announcement->course);
        $announcement->delete();

        return back()->with('success', __('Announcement deleted.'));
    }

    /** @return array{title: string, body: string} */
    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:100000'],
            'send_email' => ['nullable', 'boolean'],
        ]);
        $data['body'] = RichText::sanitize($data['body']);
        if ($data['body'] === '') {
            throw ValidationException::withMessages(['body' => __('Write the announcement.')]);
        }

        return ['title' => trim($data['title']), 'body' => $data['body']];
    }
}
