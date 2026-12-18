<?php

use App\Http\Controllers\Learn;
use App\Http\Controllers\Studio;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Learner / public area
|--------------------------------------------------------------------------
*/

Route::get('/', [Learn\HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [Learn\SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [Learn\SeoController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [Learn\SeoController::class, 'llms'])->name('llms');
Route::get('/favicon.svg', [Learn\SeoController::class, 'favicon'])->name('favicon');
Route::post('/locale', [Learn\SettingsController::class, 'locale'])->name('locale.update');

Route::get('/courses', [Learn\CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{course}', [Learn\CourseController::class, 'show'])->name('courses.show');
Route::get('/courses/{course}/announcements', [Learn\AnnouncementController::class, 'index'])->middleware(['auth', 'verified'])->name('courses.announcements');
Route::get('/courses/{course}/learn', [Learn\LessonController::class, 'resume'])->name('courses.learn');
Route::get('/courses/{course}/learn/{lesson:slug}', [Learn\LessonController::class, 'show'])->scopeBindings()->name('lessons.show');
Route::get('/courses/{course}/learn/{lesson:slug}/attachment', [Learn\LessonController::class, 'attachment'])->scopeBindings()->name('lessons.attachment');
Route::get('/courses/{course}/learn/{lesson:slug}/package/{path}', [Learn\PackageController::class, 'file'])
    ->where('path', '.*')->scopeBindings()->name('lessons.package.file');

Route::get('/batches', [Learn\BatchController::class, 'index'])->name('batches.index');
Route::get('/batches/{batch}', [Learn\BatchController::class, 'show'])->name('batches.show');

Route::get('/programs', [Learn\ProgramController::class, 'index'])->name('programs.index');
Route::get('/programs/{program}', [Learn\ProgramController::class, 'show'])->name('programs.show');

Route::get('/certificates/{certificate}', [Learn\CertificateController::class, 'show'])->name('certificates.show');
Route::get('/certificates/{certificate}/pdf', [Learn\CertificateController::class, 'pdf'])->name('certificates.pdf');

Route::get('/blog', [Learn\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/feed', [Learn\BlogController::class, 'feed'])->name('blog.feed');
Route::get('/blog/{post}', [Learn\BlogController::class, 'show'])->name('blog.show');

Route::get('/{page}', [Learn\LegalPageController::class, 'show'])->whereIn('page', ['privacy', 'terms'])->name('legal.show');

Route::get('/u/{user}', [Learn\ProfileController::class, 'show'])->name('profile.show');

Route::post('/pages/{page:id}/unlock', [Learn\PageController::class, 'unlock'])->middleware('throttle:10,1')->name('pages.unlock');

Route::middleware('throttle:20,1')->group(function () {
    Route::get('/invitation/{user}/{hash}', [Learn\InvitationController::class, 'show'])->name('invitation.show');
    Route::post('/invitation/{user}/{hash}', [Learn\InvitationController::class, 'store'])->name('invitation.store');
});
// Personal calendar feed for calendar apps, which cannot log in: the secret token is the key.
Route::get('/calendar/{token}.ics', [Learn\CalendarController::class, 'feed'])
    ->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:30,1')->name('calendar.feed');
Route::post('/newsletter', [Learn\NewsletterController::class, 'subscribe'])->middleware('throttle:5,1')->name('newsletter.subscribe');
Route::get('/newsletter/confirm/{token}', [Learn\NewsletterController::class, 'confirm'])
    ->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:20,1')->name('newsletter.confirm');
Route::match(['get', 'post'], '/newsletter/unsubscribe/{token}', [Learn\NewsletterController::class, 'unsubscribe'])
    ->where('token', '[A-Za-z0-9]{48}')->middleware('throttle:20,1')->name('newsletter.unsubscribe');
Route::match(['get', 'post'], '/email/unsubscribe/{id}', [Learn\EmailPreferenceController::class, 'unsubscribe'])
    ->whereNumber('id')->middleware(['signed', 'throttle:20,1'])->name('emails.unsubscribe');

// Learner area. Unverified accounts (when verification is on) are sent to the "check your inbox" page.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [Learn\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/calendar', [Learn\CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar/reset', [Learn\CalendarController::class, 'reset'])->middleware('throttle:10,1')->name('calendar.reset');
    Route::get('/live-classes/{liveClass}/calendar.ics', [Learn\CalendarController::class, 'liveClass'])->name('calendar.live-class');

    Route::post('/courses/{course}/enroll', [Learn\CourseController::class, 'enroll'])->name('courses.enroll');
    Route::delete('/courses/{course}/enroll', [Learn\CourseController::class, 'unenroll'])->name('courses.unenroll');
    Route::post('/courses/{course}/reviews', [Learn\CourseController::class, 'review'])->name('courses.reviews.store');

    Route::scopeBindings()->group(function () {
        Route::post('/courses/{course}/learn/{lesson:slug}/complete', [Learn\LessonController::class, 'complete'])->name('lessons.complete');
        Route::delete('/courses/{course}/learn/{lesson:slug}/complete', [Learn\LessonController::class, 'incomplete'])->name('lessons.incomplete');
        Route::put('/courses/{course}/learn/{lesson:slug}/note', [Learn\LessonController::class, 'note'])->name('lessons.note');
        Route::post('/courses/{course}/learn/{lesson:slug}/package-progress', [Learn\PackageController::class, 'track'])
            ->middleware('throttle:120,1')->name('lessons.package.track');
        Route::post('/courses/{course}/learn/{lesson:slug}/questions', [Learn\LessonQuestionController::class, 'store'])
            ->middleware('throttle:10,1,lesson-questions')->name('lessons.questions.store');
    });

    // Lesson questions and answers
    Route::put('/questions/{question}', [Learn\LessonQuestionController::class, 'update'])->name('questions.update');
    Route::delete('/questions/{question}', [Learn\LessonQuestionController::class, 'destroy'])->name('questions.destroy');
    Route::post('/questions/{question}/resolve', [Learn\LessonQuestionController::class, 'resolve'])->name('questions.resolve');
    Route::post('/questions/{question}/replies', [Learn\LessonQuestionController::class, 'reply'])->middleware('throttle:10,1,lesson-questions')->name('questions.replies.store');
    Route::put('/question-replies/{reply}', [Learn\LessonQuestionController::class, 'updateReply'])->name('question-replies.update');
    Route::delete('/question-replies/{reply}', [Learn\LessonQuestionController::class, 'destroyReply'])->name('question-replies.destroy');

    Route::get('/quizzes/{quiz}', [Learn\QuizController::class, 'show'])->name('quizzes.show');
    Route::get('/quizzes/{quiz}/attempt', [Learn\QuizController::class, 'attempt'])->name('quizzes.attempt');
    Route::post('/quizzes/{quiz}/submit', [Learn\QuizController::class, 'submit'])->name('quizzes.submit');
    Route::get('/quiz-results/{submission}', [Learn\QuizController::class, 'result'])->name('quizzes.result');

    Route::get('/assignments/{assignment}', [Learn\AssignmentController::class, 'show'])->name('assignments.show');
    Route::post('/assignments/{assignment}/submit', [Learn\AssignmentController::class, 'submit'])->name('assignments.submit');
    Route::get('/assignment-submissions/{submission}/file', [Learn\AssignmentController::class, 'file'])->name('assignments.file');

    Route::post('/batches/{batch}/enroll', [Learn\BatchController::class, 'enroll'])->name('batches.enroll');
    Route::post('/batches/{batch}/feedback', [Learn\BatchController::class, 'feedback'])->name('batches.feedback');

    Route::post('/programs/{program}/join', [Learn\ProgramController::class, 'join'])->name('programs.join');

    Route::get('/my/certificates', [Learn\CertificateController::class, 'index'])->name('certificates.index');

    Route::get('/leaderboard', [Learn\LeaderboardController::class, 'index'])->name('leaderboard');
    Route::get('/courses/{course}/leaderboard', [Learn\LeaderboardController::class, 'course'])->name('courses.leaderboard');

    Route::get('/courses/{course}/evaluation', [Learn\EvaluationController::class, 'create'])->name('evaluations.create');
    Route::post('/courses/{course}/evaluation', [Learn\EvaluationController::class, 'store'])->name('evaluations.store');
    Route::post('/evaluation-requests/{certificateRequest}/cancel', [Learn\EvaluationController::class, 'cancel'])->name('evaluations.cancel');
});

// Reachable before verification, so a mistyped address can be corrected.
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [Learn\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}', [Learn\NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [Learn\NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::get('/settings/profile', [Learn\SettingsController::class, 'profile'])->name('settings.profile');
    Route::put('/settings/profile', [Learn\SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings/newsletter', [Learn\NewsletterController::class, 'toggle'])->name('settings.newsletter');
    Route::put('/settings/answers', [Learn\SettingsController::class, 'updateAnswers'])->name('settings.answers.update');
});

/*
|--------------------------------------------------------------------------
| Studio (instructors, moderators, evaluators, admins)
|--------------------------------------------------------------------------
*/

Route::prefix('studio')->name('studio.')->middleware(['auth', 'verified', 'can:access-studio'])->group(function () {
    Route::post('editor/images', [Studio\EditorUploadController::class, 'store'])->middleware('throttle:60,1')->name('editor.images');
    Route::get('/', [Studio\DashboardController::class, 'index'])->middleware('can:moderate')->name('dashboard');

    Route::middleware('can:teach')->group(function () {
        // Courses
        Route::resource('courses', Studio\CourseController::class)->except('show');
        Route::get('courses/{course}/curriculum', [Studio\CurriculumController::class, 'show'])->name('courses.curriculum');
        Route::post('courses/{course}/curriculum/reorder', [Studio\CurriculumController::class, 'reorder'])->name('courses.curriculum.reorder');
        Route::get('courses/{course}/settings', [Studio\CourseController::class, 'settings'])->name('courses.settings');
        Route::put('courses/{course}/settings', [Studio\CourseController::class, 'updateSettings'])->name('courses.settings.update');
        Route::post('courses/{course}/submit-review', [Studio\CourseController::class, 'submitForReview'])->name('courses.submit-review');
        Route::post('courses/{course}/publish', [Studio\CourseController::class, 'publish'])->name('courses.publish');
        Route::post('courses/{course}/unpublish', [Studio\CourseController::class, 'unpublish'])->name('courses.unpublish');
        Route::get('courses/{course}/students', [Studio\CourseStudentController::class, 'index'])->name('courses.students');
        Route::post('courses/{course}/students', [Studio\CourseStudentController::class, 'store'])->name('courses.students.store');
        Route::delete('courses/{course}/students/{user}', [Studio\CourseStudentController::class, 'destroy'])->name('courses.students.destroy');
        Route::get('courses/{course}/students/export', [Studio\ExportController::class, 'courseStudents'])->name('courses.students.export');
        Route::get('courses/{course}/report.xlsx', [Studio\ExportController::class, 'courseReportExcel'])->name('courses.report.excel');
        Route::get('courses/{course}/report.pdf', [Studio\ExportController::class, 'courseReportPdf'])->name('courses.report.pdf');
        Route::get('courses/{course}/announcements', [Studio\AnnouncementController::class, 'index'])->name('courses.announcements.index');
        Route::get('courses/{course}/announcements/create', [Studio\AnnouncementController::class, 'create'])->name('courses.announcements.create');
        Route::post('courses/{course}/announcements', [Studio\AnnouncementController::class, 'store'])->name('courses.announcements.store');
        Route::get('announcements/{announcement}/edit', [Studio\AnnouncementController::class, 'edit'])->name('announcements.edit');
        Route::put('announcements/{announcement}', [Studio\AnnouncementController::class, 'update'])->name('announcements.update');
        Route::delete('announcements/{announcement}', [Studio\AnnouncementController::class, 'destroy'])->name('announcements.destroy');
        Route::get('courses/{course}/questions', [Studio\LessonQuestionController::class, 'index'])->name('courses.questions');
        Route::get('courses/{course}/reports', [Studio\CourseReportController::class, 'show'])->name('courses.reports');
        Route::post('courses/{course}/reports/remind', [Studio\CourseReportController::class, 'remind'])->middleware('throttle:20,1')->name('courses.reports.remind');
        Route::get('courses/{course}/reports/inactive.xlsx', [Studio\ExportController::class, 'courseInactive'])->name('courses.reports.inactive');

        Route::post('courses/{course}/chapters', [Studio\ChapterController::class, 'store'])->name('chapters.store');
        Route::put('chapters/{chapter}', [Studio\ChapterController::class, 'update'])->name('chapters.update');
        Route::delete('chapters/{chapter}', [Studio\ChapterController::class, 'destroy'])->name('chapters.destroy');

        Route::get('chapters/{chapter}/lessons/create', [Studio\LessonController::class, 'create'])->name('lessons.create');
        Route::post('chapters/{chapter}/lessons', [Studio\LessonController::class, 'store'])->name('lessons.store');
        Route::get('lessons/{lesson}/edit', [Studio\LessonController::class, 'edit'])->name('lessons.edit');
        Route::put('lessons/{lesson}', [Studio\LessonController::class, 'update'])->name('lessons.update');
        Route::delete('lessons/{lesson}', [Studio\LessonController::class, 'destroy'])->name('lessons.destroy');
        Route::get('lessons/{lesson}/package-results', [Studio\LessonController::class, 'packageResults'])->name('lessons.package-results');
        Route::get('lessons/{lesson}/package-results.xlsx', [Studio\LessonController::class, 'packageResultsExport'])->name('lessons.package-results.export');
        Route::delete('lessons/{lesson}/package-results/{attempt}', [Studio\LessonController::class, 'resetAttempt'])->name('lessons.package-results.reset');

        // Assessments
        Route::resource('questions', Studio\QuestionController::class)->except('show');
        Route::resource('quizzes', Studio\QuizController::class)->except('show');
        Route::post('quizzes/{quiz}/questions', [Studio\QuizController::class, 'attachQuestion'])->name('quizzes.questions.attach');
        Route::put('quizzes/{quiz}/questions', [Studio\QuizController::class, 'updateQuestions'])->name('quizzes.questions.update');
        Route::delete('quizzes/{quiz}/questions/{question}', [Studio\QuizController::class, 'detachQuestion'])->name('quizzes.questions.detach');
        Route::post('quizzes/{quiz}/learners/{user}/extra-attempt', [Studio\QuizSubmissionController::class, 'grantAttempt'])->name('quizzes.attempts.grant');
        Route::delete('quizzes/{quiz}/learners/{user}/attempts', [Studio\QuizSubmissionController::class, 'resetAttempts'])->name('quizzes.attempts.reset');
        Route::resource('assignments', Studio\AssignmentController::class)->except('show');

        // Batches
        Route::resource('batches', Studio\BatchController::class)->except('show');
        Route::get('batches/{batch}', [Studio\BatchController::class, 'show'])->name('batches.show');
        Route::post('batches/{batch}/courses', [Studio\BatchController::class, 'attachCourse'])->name('batches.courses.attach');
        Route::delete('batches/{batch}/courses/{course}', [Studio\BatchController::class, 'detachCourse'])->name('batches.courses.detach');
        Route::get('batches/{batch}/students', [Studio\BatchStudentController::class, 'index'])->name('batches.students');
        Route::post('batches/{batch}/students', [Studio\BatchStudentController::class, 'store'])->name('batches.students.store');
        Route::delete('batches/{batch}/students/{user}', [Studio\BatchStudentController::class, 'destroy'])->name('batches.students.destroy');
        Route::get('batches/{batch}/students/export', [Studio\ExportController::class, 'batchStudents'])->name('batches.students.export');
        Route::post('batches/{batch}/certificates', [Studio\BatchStudentController::class, 'issueCertificates'])->name('batches.certificates');
        Route::get('batches/{batch}/schedule', [Studio\BatchScheduleController::class, 'index'])->name('batches.schedule');
        Route::post('batches/{batch}/live-classes', [Studio\BatchScheduleController::class, 'storeLiveClass'])->name('batches.live-classes.store');
        Route::put('live-classes/{liveClass}', [Studio\BatchScheduleController::class, 'updateLiveClass'])->name('live-classes.update');
        Route::delete('live-classes/{liveClass}', [Studio\BatchScheduleController::class, 'destroyLiveClass'])->name('live-classes.destroy');
        Route::post('batches/{batch}/timetable', [Studio\BatchScheduleController::class, 'storeTimetable'])->name('batches.timetable.store');
        Route::delete('timetable/{entry}', [Studio\BatchScheduleController::class, 'destroyTimetable'])->name('timetable.destroy');
        Route::post('batches/{batch}/assessments', [Studio\BatchScheduleController::class, 'storeAssessment'])->name('batches.assessments.store');
        Route::delete('batch-assessments/{assessment}', [Studio\BatchScheduleController::class, 'destroyAssessment'])->name('batch-assessments.destroy');
    });

    // Grading: instructors and evaluators
    Route::get('quizzes/{quiz}/submissions', [Studio\QuizSubmissionController::class, 'index'])->name('quizzes.submissions');
    Route::get('quiz-submissions/{submission}', [Studio\QuizSubmissionController::class, 'show'])->name('quiz-submissions.show');
    Route::put('quiz-submissions/{submission}', [Studio\QuizSubmissionController::class, 'update'])->name('quiz-submissions.update');
    Route::get('submissions/assignments', [Studio\AssignmentSubmissionController::class, 'index'])->name('assignment-submissions.index');
    Route::get('assignment-submissions/{submission}', [Studio\AssignmentSubmissionController::class, 'show'])->name('assignment-submissions.show');
    Route::put('assignment-submissions/{submission}', [Studio\AssignmentSubmissionController::class, 'update'])->name('assignment-submissions.update');

    // Evaluations (evaluators)
    Route::middleware('can:evaluate')->group(function () {
        Route::get('evaluations', [Studio\EvaluationController::class, 'index'])->name('evaluations.index');
        Route::get('evaluations/{certificateRequest}', [Studio\EvaluationController::class, 'show'])->name('evaluations.show');
        Route::put('evaluations/{certificateRequest}', [Studio\EvaluationController::class, 'update'])->name('evaluations.update');
        Route::post('evaluations/{certificateRequest}/cancel', [Studio\EvaluationController::class, 'cancel'])->name('evaluations.cancel');
        Route::get('availability', [Studio\AvailabilityController::class, 'index'])->name('availability.index');
        Route::post('availability/slots', [Studio\AvailabilityController::class, 'storeSlot'])->name('availability.slots.store');
        Route::delete('availability/slots/{schedule}', [Studio\AvailabilityController::class, 'destroySlot'])->name('availability.slots.destroy');
        Route::post('availability/leave', [Studio\AvailabilityController::class, 'storeLeave'])->name('availability.leave.store');
        Route::delete('availability/leave/{unavailability}', [Studio\AvailabilityController::class, 'destroyLeave'])->name('availability.leave.destroy');
    });

    // Certificates (moderators & evaluators)
    Route::get('certificates', [Studio\CertificateController::class, 'index'])->name('certificates.index');
    Route::post('certificates', [Studio\CertificateController::class, 'store'])->name('certificates.store');
    Route::put('certificates/{certificate}', [Studio\CertificateController::class, 'update'])->name('certificates.update');
    Route::delete('certificates/{certificate}', [Studio\CertificateController::class, 'destroy'])->name('certificates.destroy');

    // Moderation
    Route::middleware('can:moderate')->group(function () {
        Route::resource('programs', Studio\ProgramController::class)->except('show');
        Route::post('programs/{program}/courses', [Studio\ProgramController::class, 'attachCourse'])->name('programs.courses.attach');
        Route::delete('programs/{program}/courses/{course}', [Studio\ProgramController::class, 'detachCourse'])->name('programs.courses.detach');
        Route::post('programs/{program}/courses/reorder', [Studio\ProgramController::class, 'reorder'])->name('programs.courses.reorder');
        Route::post('programs/{program}/members', [Studio\ProgramController::class, 'addMember'])->name('programs.members.store');
        Route::delete('programs/{program}/members/{user}', [Studio\ProgramController::class, 'removeMember'])->name('programs.members.destroy');

        Route::resource('posts', Studio\PostController::class)->except('show');

        Route::resource('badges', Studio\BadgeController::class)->except('show');
        Route::post('badges/{badge}/assign', [Studio\BadgeController::class, 'assign'])->name('badges.assign');

        Route::get('categories', [Studio\CategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [Studio\CategoryController::class, 'store'])->name('categories.store');
        Route::put('categories/{category}', [Studio\CategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [Studio\CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::prefix('newsletter')->name('newsletter.')->controller(Studio\NewsletterController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('subscribers', 'subscribers')->name('subscribers');
            Route::post('subscribers', 'addSubscribers')->name('subscribers.store');
            Route::get('subscribers.xlsx', 'exportSubscribers')->name('subscribers.export');
            Route::post('subscribers/{subscriber}/toggle', 'toggleSubscriber')->name('subscribers.toggle');
            Route::delete('subscribers/{subscriber}', 'destroySubscriber')->name('subscribers.destroy');
            Route::get('settings', 'settings')->name('settings');
            Route::put('settings', 'updateSettings')->name('settings.update');
            Route::post('preview', 'preview')->name('preview');
            Route::get('campaigns/create', 'create')->name('create');
            Route::post('campaigns', 'store')->name('store');
            Route::get('campaigns/{campaign}', 'show')->name('show');
            Route::get('campaigns/{campaign}/edit', 'edit')->name('edit');
            Route::put('campaigns/{campaign}', 'update')->name('update');
            Route::delete('campaigns/{campaign}', 'destroy')->name('destroy');
            Route::post('campaigns/{campaign}/cancel', 'cancel')->name('cancel');
            Route::post('campaigns/{campaign}/process', 'process')->middleware('throttle:20,1')->name('process');
        });
    });

    // Administration
    Route::middleware('can:manage-settings')->group(function () {
        Route::get('users', [Studio\UserController::class, 'index'])->name('users.index');
        Route::get('users/import', [Studio\UserImportController::class, 'create'])->name('users.import');
        Route::get('users/import/template', [Studio\UserImportController::class, 'template'])->name('users.import.template');
        Route::post('users/import/preview', [Studio\UserImportController::class, 'preview'])->name('users.import.preview');
        Route::post('users/import', [Studio\UserImportController::class, 'store'])->name('users.import.store');
        Route::get('users/export', [Studio\ExportController::class, 'users'])->name('users.export');
        Route::post('users', [Studio\UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [Studio\UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [Studio\UserController::class, 'update'])->name('users.update');
        Route::get('home', [Studio\HomePageController::class, 'index'])->name('home.index');
        Route::post('home/reorder', [Studio\HomePageController::class, 'reorder'])->name('home.reorder');
        Route::post('home/reset', [Studio\HomePageController::class, 'reset'])->name('home.reset');
        Route::put('home/options', [Studio\HomePageController::class, 'options'])->name('home.options');
        Route::post('home/{kind}/{id}/toggle', [Studio\HomePageController::class, 'toggle'])->whereIn('kind', ['slides', 'blocks'])->whereNumber('id')->name('home.toggle');
        Route::get('home/slides/create', [Studio\HomePageController::class, 'createSlide'])->name('home.slides.create');
        Route::post('home/slides', [Studio\HomePageController::class, 'storeSlide'])->name('home.slides.store');
        Route::get('home/slides/{slide}/edit', [Studio\HomePageController::class, 'editSlide'])->name('home.slides.edit');
        Route::put('home/slides/{slide}', [Studio\HomePageController::class, 'updateSlide'])->name('home.slides.update');
        Route::delete('home/slides/{slide}', [Studio\HomePageController::class, 'destroySlide'])->name('home.slides.destroy');
        Route::get('home/blocks/create', [Studio\HomePageController::class, 'createBlock'])->name('home.blocks.create');
        Route::post('home/blocks', [Studio\HomePageController::class, 'storeBlock'])->name('home.blocks.store');
        Route::get('home/blocks/{block}/edit', [Studio\HomePageController::class, 'editBlock'])->name('home.blocks.edit');
        Route::put('home/blocks/{block}', [Studio\HomePageController::class, 'updateBlock'])->name('home.blocks.update');
        Route::delete('home/blocks/{block}', [Studio\HomePageController::class, 'destroyBlock'])->name('home.blocks.destroy');

        Route::get('emails', [Studio\EmailController::class, 'index'])->name('emails.index');
        Route::get('emails/logs', [Studio\EmailController::class, 'logs'])->name('emails.logs');
        Route::put('emails/settings', [Studio\EmailController::class, 'updateSettings'])->name('emails.settings');
        Route::post('emails/settings/test', [Studio\EmailController::class, 'sendTest'])->name('emails.settings.test');
        Route::get('emails/{template}/edit', [Studio\EmailController::class, 'edit'])->name('emails.edit');
        Route::put('emails/{template}', [Studio\EmailController::class, 'update'])->name('emails.update');
        Route::post('emails/{template}/toggle', [Studio\EmailController::class, 'toggle'])->name('emails.toggle');
        Route::post('emails/{template}/preview', [Studio\EmailController::class, 'preview'])->name('emails.preview');
        Route::post('emails/{template}/test', [Studio\EmailController::class, 'test'])->name('emails.test');

        Route::get('signup-fields', [Studio\SignupFieldController::class, 'index'])->name('signup-fields.index');
        Route::post('signup-fields/reorder', [Studio\SignupFieldController::class, 'reorder'])->name('signup-fields.reorder');
        Route::get('signup-fields/create', [Studio\SignupFieldController::class, 'create'])->name('signup-fields.create');
        Route::post('signup-fields', [Studio\SignupFieldController::class, 'store'])->name('signup-fields.store');
        Route::get('signup-fields/{field}/edit', [Studio\SignupFieldController::class, 'edit'])->name('signup-fields.edit');
        Route::put('signup-fields/{field}', [Studio\SignupFieldController::class, 'update'])->name('signup-fields.update');
        Route::post('signup-fields/{field}/toggle', [Studio\SignupFieldController::class, 'toggle'])->name('signup-fields.toggle');
        Route::delete('signup-fields/{field}', [Studio\SignupFieldController::class, 'destroy'])->name('signup-fields.destroy');

        Route::get('pages', [Studio\PageController::class, 'index'])->name('pages.index');
        Route::get('pages/create', [Studio\PageController::class, 'create'])->name('pages.create');
        Route::post('pages', [Studio\PageController::class, 'store'])->name('pages.store');
        Route::post('pages/bulk', [Studio\PageController::class, 'bulk'])->name('pages.bulk');
        Route::delete('pages/front-page', [Studio\PageController::class, 'resetFrontPage'])->name('pages.front.reset');
        Route::get('pages/{page}/edit', [Studio\PageController::class, 'edit'])->name('pages.edit');
        Route::put('pages/{page}', [Studio\PageController::class, 'update'])->name('pages.update');
        Route::post('pages/{page}/move', [Studio\PageController::class, 'move'])->name('pages.move');
        Route::post('pages/{page}/duplicate', [Studio\PageController::class, 'duplicate'])->name('pages.duplicate');
        Route::post('pages/{page}/front-page', [Studio\PageController::class, 'setFrontPage'])->name('pages.front');
        Route::get('pages/{page}/revisions', [Studio\PageController::class, 'revisions'])->name('pages.revisions');
        Route::post('pages/{page}/revisions/{revision}', [Studio\PageController::class, 'restoreRevision'])->name('pages.revisions.restore');
        Route::delete('pages/{page}', [Studio\PageController::class, 'destroy'])->name('pages.destroy');
        Route::post('pages/{page}/restore', [Studio\PageController::class, 'restore'])->name('pages.restore');
        Route::delete('pages/{page}/force', [Studio\PageController::class, 'forceDelete'])->name('pages.force-delete');

        Route::get('legal', [Studio\LegalPageController::class, 'index'])->name('legal.index');
        Route::get('legal/{page}/edit', [Studio\LegalPageController::class, 'edit'])->whereIn('page', ['privacy', 'terms'])->name('legal.edit');
        Route::put('legal/{page}', [Studio\LegalPageController::class, 'update'])->whereIn('page', ['privacy', 'terms'])->name('legal.update');

        Route::get('integrations', [Studio\IntegrationController::class, 'index'])->name('integrations.index');
        Route::get('integrations/docs', [Studio\IntegrationController::class, 'docs'])->name('integrations.docs');
        Route::post('integrations/tokens', [Studio\IntegrationController::class, 'storeToken'])->name('integrations.tokens.store');
        Route::delete('integrations/tokens/{token}', [Studio\IntegrationController::class, 'revokeToken'])->name('integrations.tokens.revoke');
        Route::get('integrations/webhooks/create', [Studio\WebhookController::class, 'create'])->name('integrations.webhooks.create');
        Route::post('integrations/webhooks', [Studio\WebhookController::class, 'store'])->name('integrations.webhooks.store');
        Route::get('integrations/webhooks/{webhook}/edit', [Studio\WebhookController::class, 'edit'])->name('integrations.webhooks.edit');
        Route::put('integrations/webhooks/{webhook}', [Studio\WebhookController::class, 'update'])->name('integrations.webhooks.update');
        Route::delete('integrations/webhooks/{webhook}', [Studio\WebhookController::class, 'destroy'])->name('integrations.webhooks.destroy');
        Route::post('integrations/webhooks/{webhook}/test', [Studio\WebhookController::class, 'test'])->middleware('throttle:10,1')->name('integrations.webhooks.test');

        Route::get('settings', [Studio\SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Studio\SettingsController::class, 'update'])->name('settings.update');
    });
});

// Admin-written pages (About us, Contact…) at /{slug}. A fallback route is matched after every other route.
Route::fallback([Learn\PageController::class, 'show'])->name('pages.show');
