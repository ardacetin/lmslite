<?php

use App\Models\Batch;
use App\Models\Course;
use App\Models\User;
use App\Services\ProgressService;
use Illuminate\Testing\TestResponse;
use OpenSpout\Reader\XLSX\Reader;

/** @return array<string, array<int, array<int, mixed>>> sheet name => rows */
function readXlsx(TestResponse $response): array
{
    $path = $response->baseResponse->getFile()->getPathname();
    $reader = new Reader;
    $reader->open($path);
    $sheets = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $sheets[$sheet->getName()][] = $row->toArray();
        }
    }
    $reader->close();

    return $sheets;
}

beforeEach(function () {
    $this->instructor = userWithRole('instructor');
    $this->course = Course::factory()->withLessons(1, 2)->create();
    $this->course->instructors()->attach($this->instructor);
    $this->student = User::factory()->create(['name' => 'Ayşe Öğrenci']);
    $this->student->assignRole('student');
    $this->student->enrollments()->create(['course_id' => $this->course->id]);
    app(ProgressService::class)->markComplete($this->student, $this->course->firstLesson());
});

it('exports the learners of a course to Excel', function () {
    $response = $this->actingAs($this->instructor)->get(route('studio.courses.students.export', $this->course))
        ->assertOk()->assertDownload();
    expect($response->headers->get('content-type'))->toContain('spreadsheetml');

    $rows = array_values(readXlsx($response))[0];
    expect($rows[0])->toContain('E-posta')
        ->and($rows[1][0])->toBe('Ayşe Öğrenci')
        ->and((float) $rows[1][5])->toBe(50.0);
});

it('builds course reports as Excel and PDF', function () {
    $this->actingAs($this->instructor);

    $sheets = readXlsx($this->get(route('studio.courses.report.excel', $this->course))->assertOk());
    expect(array_keys($sheets))->toBe(['Özet', 'Öğrenciler', 'Dersler', 'Quizler'])
        ->and(collect($sheets['Dersler'])->skip(1)->pluck(2)->map(fn ($v) => (int) $v)->all())->toBe([1, 0]);

    $pdf = $this->get(route('studio.courses.report.pdf', $this->course))->assertOk();
    expect($pdf->headers->get('content-type'))->toBe('application/pdf');
});

it('only lets the course team export', function () {
    $this->actingAs(userWithRole('instructor'))->get(route('studio.courses.students.export', $this->course))->assertForbidden();
    $this->actingAs(userWithRole('instructor'))->get(route('studio.courses.report.pdf', $this->course))->assertForbidden();
    $this->actingAs($this->student)->get(route('studio.courses.report.excel', $this->course))->assertForbidden();
});

it('exports all users for admins only, honouring filters', function () {
    $this->actingAs(userWithRole('moderator'))->get(route('studio.users.export'))->assertForbidden();

    $rows = array_values(readXlsx($this->actingAs(userWithRole('admin'))->get(route('studio.users.export', ['q' => 'Ayşe']))->assertOk()))[0];
    expect($rows)->toHaveCount(2)->and($rows[1][0])->toBe('Ayşe Öğrenci')->and((int) $rows[1][6])->toBe(1);
});

it('exports batch learners with their progress per course', function () {
    $batch = Batch::factory()->create();
    $batch->courses()->attach($this->course->id, ['position' => 0]);
    $batch->instructors()->attach($this->instructor);
    $batch->enrollments()->create(['user_id' => $this->student->id]);

    $rows = array_values(readXlsx($this->actingAs($this->instructor)->get(route('studio.batches.students.export', $batch))->assertOk()))[0];
    expect($rows[1][0])->toBe('Ayşe Öğrenci')->and((float) $rows[1][4])->toBe(50.0);
});

it('never writes user input as spreadsheet formulas', function () {
    $this->student->update(['name' => '=HYPERLINK("http://evil.test","x")']);

    $path = $this->actingAs($this->instructor)->get(route('studio.courses.students.export', $this->course))->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();

    expect($xml)->not->toContain('<f>')->toContain('HYPERLINK');
});
