<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Chapter;
use App\Models\ContentPackage;
use App\Models\Lesson;
use App\Models\PackageAttempt;
use App\Models\Quiz;
use App\Services\PackageImporter;
use App\Services\ProgressService;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LessonController extends Controller
{
    /** Largest package accepted, in KB (the server's own upload limit may be lower). */
    public const PACKAGE_MAX_KB = 512000;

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
        try {
            $this->handlePackage($request, $lesson);
        } catch (ValidationException $e) {
            // The package was rejected: do not leave a half-made lesson behind.
            $lesson->delete();
            throw $e;
        }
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
        $this->handlePackage($request, $lesson);

        return back()->with('success', __('Lesson saved.'));
    }

    public function destroy(Lesson $lesson)
    {
        $course = $lesson->course;
        $this->authorize('update', $course);
        if ($lesson->attachment_path) {
            Storage::disk($lesson->attachmentDisk())->delete($lesson->attachment_path);
        }
        $lesson->package?->delete();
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
            'package' => ['nullable', 'file', 'extensions:zip,h5p', 'max:'.self::PACKAGE_MAX_KB],
            'remove_package' => ['nullable', 'boolean'],
            'package_auto_complete' => ['nullable', 'boolean'],
            ...Lesson::releaseValidation(),
        ]);
        $data = array_merge($data, Lesson::releaseAttributes($data));

        foreach (['quiz_id' => Quiz::class, 'assignment_id' => Assignment::class] as $field => $model) {
            if (! empty($data[$field]) && ! $model::find($data[$field])?->isEditableBy($request->user())) {
                $data[$field] = null;
            }
        }

        unset($data['attachment'], $data['remove_attachment'], $data['package'], $data['remove_package'], $data['package_auto_complete'], $data['release_mode']);

        return $data;
    }

    /** Learners' results in the lesson's SCORM / H5P package. */
    public function packageResults(Request $request, Lesson $lesson)
    {
        $this->authorize('update', $lesson->course);
        $package = $lesson->package;
        abort_unless($package, 404);

        $search = trim((string) $request->query('q'));
        $attempts = $this->attemptsQuery($package, $search)->paginate(25)->withQueryString();

        $summary = $package->attempts()->selectRaw("count(*) as total, sum(case when status in ('completed', 'passed') then 1 else 0 end) as finished, avg(score) as average")->first();

        return view('studio.lessons.package-results', ['lesson' => $lesson, 'course' => $lesson->course, 'package' => $package, 'attempts' => $attempts, 'summary' => $summary, 'search' => $search]);
    }

    /** The same results as .xlsx (the search filter applies). */
    public function packageResultsExport(Request $request, Lesson $lesson)
    {
        $this->authorize('update', $lesson->course);
        $package = $lesson->package;
        abort_unless($package, 404);

        $rows = $this->attemptsQuery($package, trim((string) $request->query('q')))->get()->map(fn (PackageAttempt $a) => [
            $a->user->name,
            $a->user->email,
            $a->statusLabel(),
            $a->score !== null ? round((float) $a->score, 2) : null,
            $a->timeSpent(),
            $a->sessions,
            $a->completed_at,
            $a->created_at,
            $a->updated_at,
        ]);

        $name = Str::limit($lesson->course->slug, 40, '').'-'.Str::limit($lesson->slug, 40, '').'-sonuclar-'.now()->format('Y-m-d').'.xlsx';

        return Spreadsheet::download($name, [
            __('Results') => [
                'headers' => [__('Learner'), __('Email'), __('Status'), __('Score').' (%)', __('Time spent'), __('Sessions'), __('Completed at'), __('Started at'), __('Last activity')],
                'widths' => [28, 32, 14, 12, 14, 10, 18, 18, 18],
                'rows' => $rows,
            ],
        ]);
    }

    protected function attemptsQuery(ContentPackage $package, string $search)
    {
        return $package->attempts()->with('user')
            ->when($search !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))))
            ->latest('updated_at');
    }

    /** Clears one learner's saved state so the package starts over for them (lesson completion is kept). */
    public function resetAttempt(Lesson $lesson, PackageAttempt $attempt)
    {
        $this->authorize('update', $lesson->course);
        abort_unless($lesson->package && $attempt->content_package_id === $lesson->package->id, 404);
        $attempt->delete();

        return back()->with('success', __('Result reset.'));
    }

    /** SCORM / H5P package: upload (replaces the old one and its results), remove, or change its options. */
    protected function handlePackage(Request $request, Lesson $lesson): void
    {
        $autoComplete = $request->boolean('package_auto_complete', true);
        $canUpload = $request->user()->can('upload-packages');

        if ($request->hasFile('package')) {
            abort_unless($canUpload, 403);
            app(PackageImporter::class)->import($request->file('package'), $lesson, $request->user(), $autoComplete);

            return;
        }

        $package = $lesson->package;
        if (! $package) {
            return;
        }
        if ($request->boolean('remove_package')) {
            $package->delete();
        } elseif ($request->has('package_auto_complete')) {
            $package->update(['auto_complete' => $autoComplete]);
        }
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

        $lesson->loadMissing('package');
        $packageLimit = min(self::PACKAGE_MAX_KB * 1024, $this->iniBytes(ini_get('upload_max_filesize')), $this->iniBytes(ini_get('post_max_size')));
        $canUploadPackage = $user->can('upload-packages');

        return compact('lesson', 'chapter', 'course', 'quizzes', 'assignments', 'packageLimit', 'canUploadPackage');
    }

    protected function iniBytes(string|false $value): int
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0' || $value === '-1') {
            return PHP_INT_MAX;
        }
        $number = (float) $value;

        return (int) match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
