<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\Course;

class AnnouncementController extends Controller
{
    public function index(Course $course)
    {
        $this->authorize('viewAnnouncements', $course);

        return view('learn.announcements.index', [
            'course' => $course,
            'announcements' => $course->announcements()->with('author')->paginate(10),
        ]);
    }
}
