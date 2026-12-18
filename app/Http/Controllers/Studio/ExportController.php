<?php

namespace App\Http\Controllers\Studio;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\SignupField;
use App\Models\User;
use App\Services\CourseReport;
use App\Support\Spreadsheet;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ExportController extends Controller
{
    /** Learners of one course, as .xlsx. */
    public function courseStudents(Course $course)
    {
        $this->authorize('manageStudents', $course);
        $report = new CourseReport($course);

        return Spreadsheet::download($this->filename($course->slug, 'ogrenciler'), [
            __('Students') => $this->studentSheet($report),
        ]);
    }

    public function courseReportExcel(Course $course)
    {
        $this->authorize('update', $course);
        $report = new CourseReport($course);
        $summary = $report->summary();

        return Spreadsheet::download($this->filename($course->slug, 'rapor'), [
            __('Summary') => [
                'headers' => [__('Metric'), __('Value')],
                'widths' => [36, 24],
                'rows' => collect($this->summaryRows($course, $summary)),
            ],
            __('Students') => $this->studentSheet($report),
            __('Lessons') => [
                'headers' => [__('Chapter'), __('Lesson'), __('Completed by'), __('Completion rate').' (%)'],
                'widths' => [28, 40, 14, 18],
                'rows' => $report->lessons()->map(fn ($r) => array_values($r)),
            ],
            __('Quizzes') => [
                'headers' => [__('Quiz'), __('Questions'), __('Attempts'), __('Learners'), __('Average score').' (%)', __('Pass rate').' (%)'],
                'widths' => [36, 12, 12, 12, 18, 16],
                'rows' => $report->quizzes()->map(fn ($r) => array_values($r)),
            ],
        ]);
    }

    public function courseReportPdf(Course $course)
    {
        $this->authorize('update', $course);
        $report = new CourseReport($course);

        return Pdf::loadView('studio.reports.course', [
            'course' => $course->load('instructors', 'category'),
            'summary' => $report->summary(),
            'students' => $report->students(),
            'lessons' => $report->lessons(),
            'quizzes' => $report->quizzes(),
        ])->setPaper('a4', 'portrait')->download($this->filename($course->slug, 'rapor', 'pdf'));
    }

    /** Inactive learners of one course (same filter as the report page), as .xlsx. */
    public function courseInactive(Request $request, Course $course)
    {
        $this->authorize('update', $course);
        $days = CourseReportController::days($request);

        return Spreadsheet::download($this->filename($course->slug, 'pasif-ogrenciler'), [
            __('Inactive learners') => [
                'headers' => [__('Full name'), __('Email'), __('Progress').' (%)', __('Last activity'), __('Enrolled'), __('Current lesson')],
                'widths' => [28, 32, 14, 18, 18, 36],
                'rows' => (new CourseReport($course))->inactive($days)->map(fn ($row) => [
                    $row['enrollment']->user->name,
                    $row['enrollment']->user->email,
                    (float) $row['enrollment']->progress,
                    $row['last_activity'],
                    $row['enrollment']->created_at,
                    $row['enrollment']->currentLesson?->title,
                ]),
            ],
        ]);
    }

    /** Learners of a batch with their progress in each batch course. */
    public function batchStudents(Batch $batch)
    {
        $this->authorize('update', $batch);
        $courses = $batch->courses()->get();
        $progress = Enrollment::query()->whereIn('course_id', $courses->pluck('id'))
            ->whereIn('user_id', $batch->enrollments()->select('user_id'))->get()->groupBy('user_id')->map->keyBy('course_id');

        $rows = $batch->students()->orderBy('name')->get()->map(fn (User $u) => array_merge(
            [$u->name, $u->email, $u->username, $u->pivot->created_at],
            $courses->map(fn ($c) => (float) ($progress[$u->id][$c->id]->progress ?? 0))->all(),
        ));

        return Spreadsheet::download($this->filename($batch->slug, 'ogrenciler'), [
            __('Students') => [
                'headers' => array_merge([__('Full name'), __('Email'), __('Username'), __('Joined')], $courses->map(fn ($c) => $c->title.' (%)')->all()),
                'widths' => array_merge([28, 32, 18, 18], array_fill(0, $courses->count(), 20)),
                'rows' => $rows,
            ],
        ]);
    }

    /** All users (optionally filtered like the users screen), with learning totals. */
    public function users(Request $request)
    {
        $users = User::query()->with(['roles', 'signupAnswers'])
            ->withCount(['enrollments', 'enrollments as completed_count' => fn ($q) => $q->whereNotNull('completed_at'), 'certificates', 'batchEnrollments'])
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->when($request->query('role'), fn ($q, $r) => $q->role($r))
            ->orderBy('name')->orderBy('id')->lazy();

        // Sign-up questions become extra columns (all of them, so hidden questions' answers are not lost).
        $fields = SignupField::query()->orderBy('position')->orderBy('id')->get();

        return Spreadsheet::download('kullanicilar-'.now()->format('Y-m-d').'.xlsx', [
            __('Users') => [
                'headers' => [__('Full name'), __('Email'), __('Username'), __('Roles'), __('Joined'), __('Active'), __('Enrolled courses'), __('Completed courses'), __('Certificates'), __('Batches'), ...$fields->pluck('label')],
                'widths' => [28, 32, 18, 26, 18, 10, 16, 18, 14, 10, ...$fields->map(fn () => 24)],
                'rows' => $users->map(function (User $u) use ($fields) {
                    $answers = $u->signupAnswers->pluck('value', 'signup_field_id');

                    return [
                        $u->name, $u->email, $u->username,
                        $u->roles->map(fn ($r) => Role::tryFrom($r->name)?->label() ?? $r->name)->join(', '),
                        $u->created_at, (bool) $u->is_active,
                        $u->enrollments_count, $u->completed_count, $u->certificates_count, $u->batch_enrollments_count,
                        ...$fields->map(fn (SignupField $f) => $f->display($answers[$f->id] ?? null)),
                    ];
                }),
            ],
        ]);
    }

    protected function studentSheet(CourseReport $report): array
    {
        return [
            'headers' => [__('Full name'), __('Email'), __('Username'), __('Batch'), __('Enrolled'), __('Progress').' (%)', __('Lessons completed'), __('Total lessons'), __('Current lesson'), __('Quiz average').' (%)', __('Completed on'), __('Certificate'), __('Last activity')],
            'widths' => [28, 32, 18, 22, 18, 14, 16, 12, 32, 16, 18, 12, 18],
            'rows' => $report->students()->map(fn ($s) => array_values($s)),
        ];
    }

    protected function summaryRows(Course $course, array $s): array
    {
        return [
            [__('Course'), $course->title],
            [__('Instructors'), $course->instructors->pluck('name')->join(', ')],
            [__('Status'), $course->published ? __('Published') : $course->status->label()],
            [__('Chapters'), $s['chapters']],
            [__('Lessons'), $s['lessons']],
            [__('Students'), $s['students']],
            [__('Completed'), $s['completed']],
            [__('Completion rate').' (%)', $s['completion_rate']],
            [__('Average progress').' (%)', $s['average_progress']],
            [__('Rating'), $s['rating'].' ('.$s['reviews'].')'],
            [__('Certificates issued'), $s['certificates']],
            [__('Quiz attempts'), $s['quiz_attempts']],
            [__('Average score').' (%)', $s['quiz_average']],
            [__('Assignment submissions'), $s['assignment_submissions']],
            [__('Assignment pass rate').' (%)', $s['assignment_pass_rate']],
            [__('Generated at'), $s['generated_at']],
        ];
    }

    protected function filename(string $slug, string $suffix, string $ext = 'xlsx'): string
    {
        return Str::limit($slug, 60, '').'-'.$suffix.'-'.now()->format('Y-m-d').'.'.$ext;
    }
}
