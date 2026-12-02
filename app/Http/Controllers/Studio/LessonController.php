<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Services\ProgressService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LessonController extends Controller
{
    public function create(Request $request, Chapter $chapter)
    {
        $this->authorize('update', $chapter->course);

        return view('studio.lessons.form', $this->formData($request, new Lesson(['chapter_id' => $chapter->id, 'course_id' => $chapter->course_id]), $chapter));
    }

    public function store(Request $request, Chapter $chapter)
    {
        $course = $chapter->course;
        $this->authorize('update', $course);

        $lesson = new Lesson($this->validated($request));
        $lesson->course_id = $course->id;
        $lesson->chapter_id = $chapter->id;
        $lesson->position = (int) $chapter->lessons()->max('position') + 1;
        $this->handleAttachment($request, $lesson);
        $lesson->save();
        $course->refreshCounters();
        app(ProgressService::class)->recalculateCourse($course);

        return redirect()->route('studio.courses.curriculum', $course)->with('success', __('Lesson created.'));
    }

    public function edit(Request $request, Lesson $lesson)
    {
        $this->authorize('update', $lesson->course);

        return view('studio.lessons.form', $this->formData($request, $lesson, $lesson->chapter));
    }

    public function update(Request $request, Lesson $lesson)
    {
        $this->authorize('update', $lesson->course);

        $lesson->fill($this->validated($request));
        if ($lesson->isDirty('title')) {
            $lesson->slug = $lesson->generateUniqueSlug($lesson->title);
        }
        $this->handleAttachment($request, $lesson);
        $lesson->save();

        return back()->with('success', __('Lesson saved.'));
    }

    public function destroy(Lesson $lesson)
    {
        $course = $lesson->course;
        $this->authorize('update', $course);
        if ($lesson->attachment_path) {
            Storage::disk($lesson->attachmentDisk())->delete($lesson->attachment_path);
        }
        $lesson->delete();
        $course->refreshCounters();
        app(ProgressService::class)->recalculateCourse($course);

        return redirect()->route('studio.courses.curriculum', $course)->with('success', __('Lesson deleted.'));
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:200000'],
            'instructor_notes' => ['nullable', 'string', 'max:50000'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'include_in_preview' => ['boolean'],
            'quiz_id' => ['nullable', 'exists:quizzes,id'],
            'assignment_id' => ['nullable', 'exists:assignments,id'],
            'attachment' => ['nullable', 'file', 'max:51200'],
            'remove_attachment' => ['nullable', 'boolean'],
        ]);

        foreach (['quiz_id' => Quiz::class, 'assignment_id' => Assignment::class] as $field => $model) {
            if (! empty($data[$field]) && ! $model::find($data[$field])?->isEditableBy($request->user())) {
                $data[$field] = null;
            }
        }

        unset($data['attachment'], $data['remove_attachment']);

        return $data;
    }

    protected function handleAttachment(Request $request, Lesson $lesson): void
    {
        if (($request->boolean('remove_attachment') || $request->hasFile('attachment')) && $lesson->attachment_path) {
            Storage::disk($lesson->attachmentDisk())->delete($lesson->attachment_path);
            $lesson->attachment_path = null;
            $lesson->attachment_name = null;
        }
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $lesson->attachment_path = $file->store('lessons', 'local');
            $lesson->attachment_name = $file->getClientOriginalName();
        }
    }

    protected function formData(Request $request, Lesson $lesson, Chapter $chapter): array
    {
        $user = $request->user();
        $course = $chapter->course;

        $quizzes = Quiz::query()
            ->when(! $user->isModerator(), fn ($q) => $q->where(fn ($w) => $w->where('created_by', $user->id)->orWhere('course_id', $course->id)))
            ->orderBy('title')->pluck('title', 'id');
        $assignments = Assignment::query()
            ->when(! $user->isModerator(), fn ($q) => $q->where(fn ($w) => $w->where('created_by', $user->id)->orWhere('course_id', $course->id)))
            ->orderBy('title')->pluck('title', 'id');

        return compact('lesson', 'chapter', 'course', 'quizzes', 'assignments');
    }
}
