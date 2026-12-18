<?php

namespace App\Http\Controllers\Studio;

use App\Enums\CourseStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\CourseRequest;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use App\Notifications\LmsNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Course::query()->with('instructors', 'category')->withCount('chapters');

        if (! $user->isModerator()) {
            $query->whereHas('instructors', fn ($q) => $q->whereKey($user->id));
        }
        if ($search = trim((string) $request->query('q'))) {
            $query->where('title', 'like', "%{$search}%");
        }
        if ($status = $request->query('status')) {
            $status === 'published' ? $query->where('published', true) : $query->where('published', false)->where('status', $status);
        }

        return view('studio.courses.index', [
            'courses' => $query->latest('updated_at')->paginate(20)->withQueryString(),
            'reviewCount' => $user->isModerator() ? Course::where('status', CourseStatus::UnderReview)->count() : 0,
        ]);
    }

    public function create()
    {
        $this->authorize('create', Course::class);

        return view('studio.courses.form', $this->formData(new Course));
    }

    public function store(CourseRequest $request)
    {
        $this->authorize('create', Course::class);

        $course = new Course($this->payload($request));
        $course->created_by = $request->user()->id;
        $course->status = CourseStatus::Draft;
        $course->save();

        $instructors = collect($request->input('instructors', []))->push($request->user()->id)->unique();
        $course->instructors()->sync($this->validInstructors($instructors));

        return redirect()->route('studio.courses.curriculum', $course)->with('success', __('Course created. Now add chapters and lessons.'));
    }

    public function edit(Course $course)
    {
        $this->authorize('update', $course);

        return view('studio.courses.form', $this->formData($course->load('instructors')));
    }

    public function update(CourseRequest $request, Course $course)
    {
        $this->authorize('update', $course);

        $course->update($this->payload($request, $course));
        $instructors = collect($request->input('instructors', []));
        if ($instructors->isNotEmpty()) {
            $course->instructors()->sync($this->validInstructors($instructors));
        }

        return back()->with('success', __('Course saved.'));
    }

    public function destroy(Course $course)
    {
        $this->authorize('delete', $course);
        if ($course->image && ! str_starts_with($course->image, 'http')) {
            Storage::disk('public')->delete($course->image);
        }
        $course->delete();

        return redirect()->route('studio.courses.index')->with('success', __('Course deleted.'));
    }

    public function settings(Course $course)
    {
        $this->authorize('update', $course);

        return view('studio.courses.settings', [
            'course' => $course->load('relatedCourses', 'prerequisites'),
            'evaluators' => User::role([Role::Evaluator->value, Role::Moderator->value, Role::Admin->value])->orderBy('name')->pluck('name', 'id'),
            'otherCourses' => Course::whereKeyNot($course->id)->orderBy('title')->pluck('title', 'id'),
        ]);
    }

    public function updateSettings(Request $request, Course $course)
    {
        $this->authorize('update', $course);

        $data = $request->validate([
            'enforce_lesson_completion' => ['boolean'],
            'disable_self_learning' => ['boolean'],
            'enable_certification' => ['boolean'],
            'evaluation_required' => ['boolean'],
            'evaluator_id' => ['nullable', 'required_if:evaluation_required,1', Rule::in(User::role(['evaluator', 'moderator', 'admin'])->pluck('id')->all())],
            'upcoming' => ['boolean'],
            'featured' => ['boolean'],
            ...array_fill_keys(Course::DISPLAY_OPTIONS, ['boolean']),
            'related' => ['nullable', 'array'],
            'related.*' => ['integer', 'exists:courses,id'],
            'prerequisites' => ['nullable', 'array'],
            'prerequisites.*' => ['integer', 'exists:courses,id', Rule::notIn([$course->id])],
        ], [
            'prerequisites.*.not_in' => __('A course cannot be its own prerequisite.'),
        ]);

        if (! $request->user()->isModerator()) {
            unset($data['featured']);
        }
        $related = $data['related'] ?? [];
        $prerequisites = $data['prerequisites'] ?? [];
        unset($data['related'], $data['prerequisites']);

        $course->update($data);
        $course->relatedCourses()->sync(array_diff($related, [$course->id]));
        $course->prerequisites()->sync($prerequisites);

        return back()->with('success', __('Settings saved.'));
    }

    public function submitForReview(Request $request, Course $course)
    {
        $this->authorize('update', $course);
        $course->update(['status' => CourseStatus::UnderReview]);

        $moderators = User::role([Role::Moderator->value, Role::Admin->value])->whereKeyNot($request->user()->id)->get();
        Notification::send($moderators, new LmsNotification(
            ':course was submitted for review',
            ['course' => $course->title],
            route('studio.courses.edit', $course),
            'ri-inbox-archive-line',
        ));

        return back()->with('success', __('Course submitted for review.'));
    }

    public function publish(Request $request, Course $course)
    {
        $this->authorize('publish', $course);

        $course->update([
            'published' => true,
            'status' => CourseStatus::Approved,
            'published_at' => $course->published_at ?? now(),
        ]);

        Notification::send($course->instructors()->whereKeyNot($request->user()->id)->get(), new LmsNotification(
            ':course has been published',
            ['course' => $course->title],
            route('courses.show', $course),
            'ri-checkbox-circle-line',
        ));

        return back()->with('success', __('Course published.'));
    }

    public function unpublish(Course $course)
    {
        $this->authorize('publish', $course);
        $course->update(['published' => false, 'status' => CourseStatus::Draft]);

        return back()->with('success', __('Course unpublished.'));
    }

    protected function formData(Course $course): array
    {
        return [
            'course' => $course,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'instructors' => User::role([Role::Instructor->value, Role::Moderator->value, Role::Admin->value])->orderBy('name')->get(['id', 'name']),
        ];
    }

    protected function payload(CourseRequest $request, ?Course $course = null): array
    {
        $data = $request->safe()->only(['title', 'short_introduction', 'description', 'category_id', 'video_link']);
        $data['tags'] = $request->tagList();

        if ($course && $request->boolean('remove_image') && $course->image) {
            Storage::disk('public')->delete($course->image);
            $data['image'] = null;
        }
        if ($request->hasFile('image')) {
            if ($course?->image) {
                Storage::disk('public')->delete($course->image);
            }
            $data['image'] = $request->file('image')->store('courses', 'public');
        }

        return $data;
    }

    protected function validInstructors($ids): array
    {
        return User::whereIn('id', $ids)->role([Role::Instructor->value, Role::Moderator->value, Role::Admin->value])->pluck('id')->all();
    }
}
