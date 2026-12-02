<?php

use App\Models\Assignment;
use App\Models\Badge;
use App\Models\Batch;
use App\Models\Certificate;
use App\Models\CertificateRequest;
use App\Models\Course;
use App\Models\Post;
use App\Models\Program;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizSubmission;
use App\Models\User;
use Database\Seeders\DemoSeeder;

beforeEach(function () {
    $this->seed(DemoSeeder::class);
    $this->course = Course::where('title', 'Laravel ile Modern Web Geliştirme')->first();
    $this->lesson = $this->course->firstLesson();
    $this->batch = Batch::first();
    $this->quiz = Quiz::first();
});

it('renders public pages for guests', function () {
    foreach ([
        route('home'),
        route('courses.index'),
        route('courses.index', ['tab' => 'upcoming', 'q' => 'Laravel']),
        route('courses.show', $this->course),
        route('lessons.show', [$this->course, $this->lesson]), // free preview
        route('batches.index'),
        route('batches.show', $this->batch),
        route('programs.index'),
        route('programs.show', Program::first()),
        route('blog.index'),
        route('blog.show', Post::first()),
        route('blog.feed'),
        route('certificates.show', Certificate::first()),
        route('profile.show', User::where('email', 'ogrenci@lmslite.test')->first()),
        route('login'),
        route('register'),
        route('password.request'),
    ] as $url) {
        $this->get($url)->assertOk();
    }
});

it('renders learner pages', function () {
    $student = User::where('email', 'ogrenci@lmslite.test')->first();
    $this->actingAs($student);

    $submission = QuizSubmission::where('user_id', $student->id)->first();
    foreach ([
        route('dashboard'),
        route('courses.index', ['tab' => 'enrolled']),
        route('courses.show', $this->course),
        route('lessons.show', [$this->course, $this->course->lessons()->where('title', 'Eloquent ORM')->first()]),
        route('lessons.show', [$this->course, $this->course->lessons()->where('title', 'Test yazmak')->first()]),
        route('quizzes.show', $this->quiz),
        route('quizzes.attempt', $this->quiz),
        route('quizzes.result', $submission),
        route('batches.show', $this->batch),
        route('batches.show', ['batch' => $this->batch, 'tab' => 'courses']),
        route('batches.show', ['batch' => $this->batch, 'tab' => 'schedule']),
        route('batches.show', ['batch' => $this->batch, 'tab' => 'live']),
        route('batches.show', ['batch' => $this->batch, 'tab' => 'assessments']),
        route('certificates.index'),
        route('notifications.index'),
        route('settings.profile'),
        route('assignments.show', Assignment::first()),
    ] as $url) {
        $this->get($url)->assertOk();
    }

    $this->get(route('certificates.pdf', Certificate::first()))->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('renders studio pages for an admin', function () {
    $admin = User::where('email', 'admin@lmslite.test')->first();
    $this->actingAs($admin);

    $submission = QuizSubmission::where('status', 'pending_review')->first();
    $evaluationRequest = CertificateRequest::create([
        'user_id' => User::where('email', 'ogrenci@lmslite.test')->value('id'),
        'course_id' => $this->course->id,
        'evaluator_id' => User::where('email', 'degerlendirici@lmslite.test')->value('id'),
        'date' => today()->addDay(), 'start_time' => '10:00', 'end_time' => '10:30',
    ]);

    foreach ([
        route('studio.dashboard'),
        route('studio.courses.index'),
        route('studio.courses.create'),
        route('studio.courses.edit', $this->course),
        route('studio.courses.curriculum', $this->course),
        route('studio.courses.settings', $this->course),
        route('studio.courses.students', $this->course),
        route('studio.lessons.create', $this->course->chapters->first()),
        route('studio.lessons.edit', $this->lesson),
        route('studio.questions.index'),
        route('studio.questions.create'),
        route('studio.questions.edit', Question::first()),
        route('studio.quizzes.index'),
        route('studio.quizzes.create'),
        route('studio.quizzes.edit', $this->quiz),
        route('studio.quizzes.submissions', $this->quiz),
        route('studio.quiz-submissions.show', $submission),
        route('studio.assignments.index'),
        route('studio.assignments.create'),
        route('studio.assignments.edit', Assignment::first()),
        route('studio.assignment-submissions.index'),
        route('studio.batches.index'),
        route('studio.batches.create'),
        route('studio.batches.show', $this->batch),
        route('studio.batches.edit', $this->batch),
        route('studio.batches.students', $this->batch),
        route('studio.batches.schedule', $this->batch),
        route('studio.evaluations.index'),
        route('studio.evaluations.show', $evaluationRequest),
        route('studio.availability.index'),
        route('studio.certificates.index'),
        route('studio.programs.index'),
        route('studio.programs.create'),
        route('studio.programs.edit', Program::first()),
        route('studio.posts.index'),
        route('studio.posts.create'),
        route('studio.posts.edit', Post::first()),
        route('studio.badges.index'),
        route('studio.badges.create'),
        route('studio.badges.edit', Badge::first()),
        route('studio.categories.index'),
        route('studio.users.index'),
        route('studio.users.edit', User::first()),
        route('studio.settings.edit'),
    ] as $url) {
        $this->get($url)->assertOk();
    }
});

it('renders pages in english too', function () {
    $this->post(route('locale.update'), ['locale' => 'en']);
    $this->get(route('courses.index'))->assertOk()->assertSee('Courses');
});
