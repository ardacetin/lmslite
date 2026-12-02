<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CurriculumController extends Controller
{
    public function show(Course $course)
    {
        $this->authorize('update', $course);

        return view('studio.courses.curriculum', [
            'course' => $course->load('chapters.lessons.quiz', 'chapters.lessons.assignment'),
        ]);
    }

    /** Payload: { chapters: [ { id, lessons: [id, ...] }, ... ] } */
    public function reorder(Request $request, Course $course)
    {
        $this->authorize('update', $course);

        $data = $request->validate([
            'chapters' => ['required', 'array'],
            'chapters.*.id' => ['required', 'integer'],
            'chapters.*.lessons' => ['nullable', 'array'],
            'chapters.*.lessons.*' => ['integer'],
        ]);

        $chapterIds = Chapter::where('course_id', $course->id)->pluck('id')->all();
        $lessonIds = Lesson::where('course_id', $course->id)->pluck('id')->all();

        DB::transaction(function () use ($data, $chapterIds, $lessonIds) {
            foreach ($data['chapters'] as $cPos => $chapter) {
                if (! in_array($chapter['id'], $chapterIds, true)) {
                    continue;
                }
                Chapter::whereKey($chapter['id'])->update(['position' => $cPos]);
                foreach ($chapter['lessons'] ?? [] as $lPos => $lessonId) {
                    if (in_array($lessonId, $lessonIds, true)) {
                        Lesson::whereKey($lessonId)->update(['chapter_id' => $chapter['id'], 'position' => $lPos]);
                    }
                }
            }
        });

        return response()->json(['ok' => true, 'message' => __('Order saved.')]);
    }
}
