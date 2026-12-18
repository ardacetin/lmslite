<?php

use App\Models\ContentPackage;
use App\Models\Course;
use App\Models\PackageAttempt;
use App\Services\PackageTracker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Reader\XLSX\Reader;

/** Builds a zip from [path => contents] and wraps it as an upload. */
function packageUpload(array $files, string $name = 'package.zip'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'pkg');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($files as $file => $contents) {
        $zip->addFromString($file, $contents);
    }
    $zip->close();

    return new UploadedFile($path, $name, 'application/zip', null, true);
}

function scorm12Manifest(string $href = 'index.html'): string
{
    return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<manifest identifier="demo" version="1.0" xmlns="http://www.imsproject.org/xsd/imscp_rootv1p1p2" xmlns:adlcp="http://www.adlnet.org/xsd/adlcp_rootv1p2">
  <metadata><schema>ADL SCORM</schema><schemaversion>1.2</schemaversion></metadata>
  <organizations default="org"><organization identifier="org"><title>Demo Course</title>
    <item identifier="i1" identifierref="r1"><title>Demo SCO</title></item>
  </organization></organizations>
  <resources><resource identifier="r1" type="webcontent" adlcp:scormtype="sco" href="{$href}"><file href="{$href}"/></resource></resources>
</manifest>
XML;
}

function scorm2004Manifest(): string
{
    return <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<manifest identifier="demo2004" xmlns="http://www.imsglobal.org/xsd/imscp_v1p1" xmlns:adlcp="http://www.adlnet.org/xsd/adlcp_v1p3">
  <metadata><schema>ADL SCORM</schema><schemaversion>2004 4th Edition</schemaversion></metadata>
  <organizations default="o"><organization identifier="o"><title>Twenty Oh Four</title>
    <item identifier="i" identifierref="r" parameters="?start=1"><title>Start</title></item>
  </organization></organizations>
  <resources><resource identifier="r" type="webcontent" adlcp:scormType="sco" xml:base="content/" href="launch.html"/></resources>
</manifest>
XML;
}

function h5pFiles(string $prefix = ''): array
{
    return [
        $prefix.'h5p.json' => json_encode(['title' => 'Quiz H5P', 'mainLibrary' => 'H5P.MultiChoice', 'preloadedDependencies' => [['machineName' => 'H5P.MultiChoice', 'majorVersion' => 1, 'minorVersion' => 16]]]),
        $prefix.'content/content.json' => '{"question":"2+2?"}',
        $prefix.'H5P.MultiChoice-1.16/library.json' => json_encode(['machineName' => 'H5P.MultiChoice', 'majorVersion' => 1, 'minorVersion' => 16, 'preloadedJs' => [['path' => 'js/multichoice.js']]]),
        $prefix.'H5P.MultiChoice-1.16/js/multichoice.js' => 'window.mc = 1;',
    ];
}

beforeEach(function () {
    Storage::fake('local');
    $this->admin = userWithRole('admin');
    $this->course = Course::factory()->withLessons(1, 2)->create(['enforce_lesson_completion' => false]);
    [$this->lesson, $this->second] = $this->course->orderedLessons()->all();
});

function uploadPackage(UploadedFile $file, $lesson, $user, array $extra = [])
{
    return test()->actingAs($user)->put(route('studio.lessons.update', $lesson), array_merge(['title' => $lesson->title, 'package' => $file], $extra));
}

it('imports a SCORM 1.2 package and stores it privately', function () {
    uploadPackage(packageUpload(['imsmanifest.xml' => scorm12Manifest(), 'index.html' => '<html>SCO</html>', 'shared/app.js' => 'x()']), $this->lesson, $this->admin)
        ->assertSessionHasNoErrors();

    $package = $this->lesson->fresh()->package;
    expect($package->type)->toBe(ContentPackage::SCORM_12)
        ->and($package->title)->toBe('Demo Course')
        ->and($package->entry)->toBe('index.html')
        ->and($package->file_count)->toBe(3);
    Storage::disk('local')->assertExists($package->directory().'/index.html');
    Storage::disk('local')->assertExists($package->directory().'/shared/app.js');
});

it('reads the SCORM 2004 launch page through xml:base and item parameters', function () {
    uploadPackage(packageUpload(['imsmanifest.xml' => scorm2004Manifest(), 'content/launch.html' => '<html>2004</html>']), $this->lesson, $this->admin)
        ->assertSessionHasNoErrors();

    $package = $this->lesson->fresh()->package;
    expect($package->type)->toBe(ContentPackage::SCORM_2004)->and($package->entry)->toBe('content/launch.html?start=1');
});

it('imports H5P packages, also when wrapped in a folder', function () {
    uploadPackage(packageUpload(h5pFiles('my-quiz/'), 'quiz.h5p'), $this->lesson, $this->admin)->assertSessionHasNoErrors();

    $package = $this->lesson->fresh()->package;
    expect($package->type)->toBe(ContentPackage::H5P)->and($package->title)->toBe('Quiz H5P');
    Storage::disk('local')->assertExists($package->directory().'/h5p.json');
    Storage::disk('local')->assertExists($package->directory().'/H5P.MultiChoice-1.16/library.json');
});

it('rejects files that are not packages', function (array $files, string $message) {
    uploadPackage(packageUpload($files), $this->lesson, $this->admin)->assertSessionHasErrors(['package' => __($message, ['file' => 'missing.html'])]);
    expect($this->lesson->fresh()->package)->toBeNull();
    expect(Storage::disk('local')->directories('packages'))->toBe([]);
})->with([
    'no manifest' => [['readme.txt' => 'hi'], 'This is not a SCORM or H5P package: imsmanifest.xml or h5p.json was not found.'],
    'missing launch file' => [['imsmanifest.xml' => scorm12Manifest('missing.html')], 'The launch page named in imsmanifest.xml (:file) is not in the package.'],
    'zip slip' => [['imsmanifest.xml' => scorm12Manifest(), 'index.html' => 'x', '../../evil.html' => 'x'], 'The package contains a file with an unsafe path.'],
    'h5p without libraries' => [['h5p.json' => '{"title":"x","mainLibrary":"H5P.Foo","preloadedDependencies":[{"machineName":"H5P.Foo","majorVersion":1,"minorVersion":0}]}', 'content/content.json' => '{}'], 'The H5P package does not include its libraries. Download it again with "Download" (reuse) turned on.'],
]);

it('rejects a corrupt upload', function () {
    $path = tempnam(sys_get_temp_dir(), 'pkg');
    file_put_contents($path, 'not a zip');
    uploadPackage(new UploadedFile($path, 'broken.zip', 'application/zip', null, true), $this->lesson, $this->admin)
        ->assertSessionHasErrors(['package' => __('The file is not a valid ZIP or H5P package.')]);
});

it('skips server-side scripts and config files inside a package', function () {
    uploadPackage(packageUpload(['imsmanifest.xml' => scorm12Manifest(), 'index.html' => 'x', 'shell.php' => '<?php echo 1;', 'a/.htaccess' => 'x', 'b/run.phtml' => 'x']), $this->lesson, $this->admin)
        ->assertSessionHasNoErrors();

    $dir = $this->lesson->fresh()->package->directory();
    Storage::disk('local')->assertExists($dir.'/index.html');
    Storage::disk('local')->assertMissing($dir.'/shell.php');
    Storage::disk('local')->assertMissing($dir.'/a/.htaccess');
    Storage::disk('local')->assertMissing($dir.'/b/run.phtml');
});

it('lets instructors of the course upload packages, but not other users', function () {
    $instructor = userWithRole('instructor');
    $this->course->instructors()->attach($instructor);

    $this->actingAs($instructor)->get(route('studio.lessons.edit', $this->lesson))->assertOk()->assertSee('name="package"', false);
    uploadPackage(packageUpload(['imsmanifest.xml' => scorm12Manifest(), 'index.html' => 'x']), $this->lesson, $instructor)->assertSessionHasNoErrors();
    expect($this->lesson->fresh()->package)->not->toBeNull()
        ->and($this->lesson->fresh()->package->uploaded_by)->toBe($instructor->id);

    // An instructor of another course cannot touch this lesson.
    $other = userWithRole('instructor');
    uploadPackage(packageUpload(h5pFiles(), 'quiz.h5p'), $this->lesson, $other)->assertForbidden();

    // Neither can a learner.
    uploadPackage(packageUpload(h5pFiles(), 'quiz.h5p'), $this->lesson, userWithRole())->assertForbidden();
    expect($this->lesson->fresh()->package->type)->toBe(ContentPackage::SCORM_12);

    $this->actingAs(userWithRole('moderator'))->get(route('studio.lessons.edit', $this->lesson))->assertOk()->assertSee('name="package"', false);
});

it('serves package files only to people who may open the lesson', function () {
    uploadPackage(packageUpload(['imsmanifest.xml' => scorm12Manifest(), 'index.html' => '<html>SCO</html>', 'css/site.css' => 'body{}']), $this->lesson, $this->admin);
    auth()->logout();
    $package = $this->lesson->fresh()->package;

    $this->get($package->launchUrl())->assertNotFound();

    $outsider = userWithRole();
    $this->actingAs($outsider)->get($package->launchUrl())->assertForbidden();

    $student = userWithRole();
    $student->enrollments()->create(['course_id' => $this->course->id]);
    $this->actingAs($student)->get($package->launchUrl())->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    $css = $this->actingAs($student)->get($package->fileUrl('css/site.css'))->assertOk();
    expect($css->headers->get('Content-Type'))->toStartWith('text/css');

    $this->actingAs($student)->get($package->fileUrl('css/../../../.env'))->assertNotFound();
    $this->actingAs($student)->get($package->fileUrl('imsmanifest.xml'))->assertOk();
    $this->actingAs($student)->get($package->fileUrl('nope.html'))->assertNotFound();
});

it('lets guests try packages of preview lessons without saving anything', function () {
    $this->lesson->update(['include_in_preview' => true]);
    uploadPackage(packageUpload(['imsmanifest.xml' => scorm12Manifest(), 'index.html' => '<html>SCO</html>']), $this->lesson, $this->admin);
    auth()->logout();
    $package = $this->lesson->fresh()->package;

    $this->get(route('lessons.show', [$this->course, $this->lesson]))->assertOk()->assertSee('scormPlayer', false)->assertSee(__('Sign in to save your progress.'));
    $this->get($package->launchUrl())->assertOk();
    $this->postJson(route('lessons.package.track', [$this->course, $this->lesson]), ['values' => []])->assertUnauthorized();
});

it('records SCORM 1.2 progress and completes the lesson', function () {
    uploadPackage(packageUpload(['imsmanifest.xml' => scorm12Manifest(), 'index.html' => 'x']), $this->lesson, $this->admin);
    $student = userWithRole();
    $student->enrollments()->create(['course_id' => $this->course->id]);
    $url = route('lessons.package.track', [$this->course, $this->lesson]);

    $this->actingAs($student)->get(route('lessons.show', [$this->course, $this->lesson]))->assertOk()
        ->assertSee(__('Finish the interactive content to complete this lesson.'))
        ->assertDontSee(route('lessons.complete', [$this->course, $this->lesson]));

    $this->actingAs($student)->postJson($url, ['values' => ['cmi.core.lesson_status' => 'incomplete', 'cmi.suspend_data' => 'page=3', 'cmi.core.lesson_location' => '3', 'cmi.core.student_name' => 'Hacker']])
        ->assertOk()->assertJson(['status' => 'incomplete', 'lessonCompleted' => false]);

    $this->actingAs($student)->postJson($url, ['values' => ['cmi.core.lesson_status' => 'passed', 'cmi.core.score.raw' => '80', 'cmi.core.score.max' => '100', 'cmi.core.session_time' => '0000:05:30.00', 'cmi.core.exit' => 'suspend'], 'finish' => true])
        ->assertOk()->assertJson(['status' => 'passed', 'lessonCompleted' => true, 'justCompleted' => true]);

    $attempt = PackageAttempt::where('user_id', $student->id)->first();
    expect((float) $attempt->score)->toBe(80.0)
        ->and($attempt->total_seconds)->toBe(330)
        ->and($attempt->sessions)->toBe(1)
        ->and($attempt->cmi['values'])->not->toHaveKey('cmi.core.student_name')
        ->and($this->lesson->isCompletedBy($student))->toBeTrue();

    // The next launch resumes where the learner left off.
    $data = app(PackageTracker::class)->scormData($this->lesson->fresh()->package, $student, $attempt);
    expect($data['cmi.core.entry'])->toBe('resume')
        ->and($data['cmi.suspend_data'])->toBe('page=3')
        ->and($data['cmi.core.total_time'])->toBe('0000:05:30')
        ->and($data)->not->toHaveKey('cmi.core.exit');

    // A later "incomplete" never takes back a finished result.
    $this->actingAs($student)->postJson($url, ['values' => ['cmi.core.lesson_status' => 'incomplete']])->assertJson(['status' => 'passed']);

    // Manual completion is not offered for package lessons.
    $this->actingAs($student)->post(route('lessons.complete', [$this->course, $this->second]))->assertRedirect();
    $this->actingAs($student)->post(route('lessons.complete', [$this->course, $this->lesson]))->assertForbidden();
});

it('records SCORM 2004 success and score', function () {
    uploadPackage(packageUpload(['imsmanifest.xml' => scorm2004Manifest(), 'content/launch.html' => 'x']), $this->lesson, $this->admin);
    $student = userWithRole();
    $student->enrollments()->create(['course_id' => $this->course->id]);

    $this->actingAs($student)->postJson(route('lessons.package.track', [$this->course, $this->lesson]), [
        'values' => ['cmi.completion_status' => 'completed', 'cmi.success_status' => 'failed', 'cmi.score.scaled' => '0.4', 'cmi.session_time' => 'PT1M5S'],
        'finish' => true,
    ])->assertOk()->assertJson(['status' => 'failed', 'lessonCompleted' => false]);

    $attempt = PackageAttempt::where('user_id', $student->id)->first();
    expect((float) $attempt->score)->toBe(40.0)->and($attempt->total_seconds)->toBe(65);
});

it('records H5P results', function () {
    uploadPackage(packageUpload(h5pFiles(), 'quiz.h5p'), $this->lesson, $this->admin);
    $student = userWithRole();
    $student->enrollments()->create(['course_id' => $this->course->id]);
    $url = route('lessons.package.track', [$this->course, $this->lesson]);

    $this->actingAs($student)->get(route('lessons.show', [$this->course, $this->lesson]))->assertOk()->assertSee('h5pPlayer', false);

    $this->actingAs($student)->postJson($url, ['completed' => true, 'success' => false, 'raw' => 1, 'max' => 4, 'seconds' => 20])
        ->assertOk()->assertJson(['status' => 'failed', 'lessonCompleted' => false]);
    $this->actingAs($student)->postJson($url, ['completed' => true, 'success' => true, 'raw' => 4, 'max' => 4, 'seconds' => 15])
        ->assertOk()->assertJson(['status' => 'passed', 'lessonCompleted' => true]);

    $attempt = PackageAttempt::where('user_id', $student->id)->first();
    expect((float) $attempt->score)->toBe(100.0)->and($attempt->total_seconds)->toBe(35);
});

it('does not complete the lesson on its own when auto-complete is off', function () {
    uploadPackage(packageUpload(h5pFiles(), 'quiz.h5p'), $this->lesson, $this->admin, ['package_auto_complete' => '0']);
    $student = userWithRole();
    $student->enrollments()->create(['course_id' => $this->course->id]);

    $this->actingAs($student)->postJson(route('lessons.package.track', [$this->course, $this->lesson]), ['completed' => true, 'success' => true])
        ->assertJson(['status' => 'passed', 'lessonCompleted' => false]);
    $this->actingAs($student)->post(route('lessons.complete', [$this->course, $this->lesson]))->assertRedirect();
    expect($this->lesson->isCompletedBy($student))->toBeTrue();
});

it('shows results to instructors and lets them reset one', function () {
    uploadPackage(packageUpload(h5pFiles(), 'quiz.h5p'), $this->lesson, $this->admin);
    $student = userWithRole();
    $student->enrollments()->create(['course_id' => $this->course->id]);
    $this->actingAs($student)->postJson(route('lessons.package.track', [$this->course, $this->lesson]), ['completed' => true, 'raw' => 3, 'max' => 4]);
    $attempt = PackageAttempt::where('user_id', $student->id)->first();

    $this->actingAs($student)->get(route('studio.lessons.package-results', $this->lesson))->assertForbidden();

    $this->actingAs($this->admin)->get(route('studio.lessons.package-results', $this->lesson))
        ->assertOk()->assertSee($student->name)->assertSee('75%');
    $this->actingAs($this->admin)->delete(route('studio.lessons.package-results.reset', [$this->lesson, $attempt]))->assertRedirect();
    expect(PackageAttempt::count())->toBe(0);
});

it('deletes package files and results with the package, the lesson or the course', function () {
    uploadPackage(packageUpload(['imsmanifest.xml' => scorm12Manifest(), 'index.html' => 'x']), $this->lesson, $this->admin);
    $first = $this->lesson->fresh()->package;

    // Replacing the package removes the old files.
    uploadPackage(packageUpload(h5pFiles(), 'quiz.h5p'), $this->lesson, $this->admin);
    $second = $this->lesson->fresh()->package;
    expect($second->id)->not->toBe($first->id);
    Storage::disk('local')->assertMissing($first->directory().'/index.html');

    // Removing it through the form.
    $this->actingAs($this->admin)->put(route('studio.lessons.update', $this->lesson), ['title' => $this->lesson->title, 'remove_package' => '1'])->assertSessionHasNoErrors();
    expect($this->lesson->fresh()->package)->toBeNull();
    Storage::disk('local')->assertMissing($second->directory().'/h5p.json');

    // Deleting the course takes the files of its lessons' packages with it.
    uploadPackage(packageUpload(['imsmanifest.xml' => scorm12Manifest(), 'index.html' => 'x']), $this->second, $this->admin);
    $third = $this->second->fresh()->package;
    $this->course->delete();
    expect(ContentPackage::count())->toBe(0);
    Storage::disk('local')->assertMissing($third->directory().'/index.html');
});

it('exports package results to Excel for the course team only', function () {
    uploadPackage(packageUpload(h5pFiles(), 'quiz.h5p'), $this->lesson, $this->admin);
    $url = route('lessons.package.track', [$this->course, $this->lesson]);
    foreach ([['Zeynep Yılmaz', 3], ['Mert Kaya', 4]] as [$name, $raw]) {
        $student = userWithRole();
        $student->update(['name' => $name]);
        $student->enrollments()->create(['course_id' => $this->course->id]);
        $this->actingAs($student)->postJson($url, ['completed' => true, 'success' => $raw === 4, 'raw' => $raw, 'max' => 4, 'seconds' => 90]);
    }

    $this->actingAs($this->admin)->get(route('studio.lessons.package-results', $this->lesson))
        ->assertSee(route('studio.lessons.package-results.export', $this->lesson), false);

    $response = $this->actingAs($this->admin)->get(route('studio.lessons.package-results.export', $this->lesson))->assertOk()->assertDownload();
    expect($response->headers->get('content-type'))->toContain('spreadsheetml');

    $reader = new Reader;
    $reader->open($response->baseResponse->getFile()->getPathname());
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();

    expect($rows)->toHaveCount(3)
        ->and($rows[0][0])->toBe(__('Learner'))
        ->and(collect($rows)->pluck(0)->all())->toContain('Zeynep Yılmaz', 'Mert Kaya');
    $mert = collect($rows)->firstWhere(0, 'Mert Kaya');
    expect($mert[2])->toBe(__('Passed'))->and((float) $mert[3])->toBe(100.0)->and($mert[4])->toBe('1:30');

    // The search filter carries over to the file.
    $filtered = $this->actingAs($this->admin)->get(route('studio.lessons.package-results.export', [$this->lesson, 'q' => 'Zeynep']))->assertOk();
    $reader = new Reader;
    $reader->open($filtered->baseResponse->getFile()->getPathname());
    $count = 0;
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $count++;
        }
    }
    $reader->close();
    expect($count)->toBe(2);

    $this->actingAs(userWithRole('instructor'))->get(route('studio.lessons.package-results.export', $this->lesson))->assertForbidden();
});
