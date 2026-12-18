<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Course;
use Illuminate\Http\Request;

class ChapterController extends Controller
{
    public function store(Request $request, Course $course)
    {
        $this->authorize('update', $course);
        $data = $request->validate(['title' => ['required', 'string', 'max:255']]);

        $course->chapters()->create($data + ['position' => (int) $course->chapters()->max('position') + 1]);

        return back()->with('success', __('Chapter added.'));
    }

    public function update(Request $request, Chapter $chapter)
    {
        $this->authorize('update', $chapter->course);
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], ...Chapter::releaseValidation()]);
        $chapter->update(['title' => $data['title'], ...Chapter::releaseAttributes($data)]);

        return back()->with('success', __('Chapter saved.'));
    }

    public function destroy(Chapter $chapter)
    {
        $course = $chapter->course;
        $this->authorize('update', $course);
        $chapter->delete();
        $course->refreshCounters();

        return back()->with('success', __('Chapter deleted.'));
    }
}
