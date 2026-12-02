<?php

namespace Database\Seeders;

use App\Enums\AssignmentType;
use App\Enums\BadgeTrigger;
use App\Enums\CourseStatus;
use App\Enums\QuestionType;
use App\Enums\Role;
use App\Models\Assignment;
use App\Models\Badge;
use App\Models\Batch;
use App\Models\Category;
use App\Models\Course;
use App\Models\Program;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\ProgressService;
use App\Services\QuizGrader;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo content (Turkish) so the platform can be explored right after installation.
 * All demo accounts use the password "password".
 */
class DemoSeeder extends Seeder
{
    public function run(EnrollmentService $enrollments, ProgressService $progress, QuizGrader $grader): void
    {
        $password = Hash::make('password');
        $make = fn (string $name, string $email, array $roles, array $extra = []) => tap(
            User::firstOrCreate(['email' => $email], ['name' => $name, 'password' => $password, 'locale' => 'tr', 'email_verified_at' => now()] + $extra),
            fn (User $u) => $u->syncRoles($roles)
        );

        $admin = $make('Site Yöneticisi', 'admin@lmslite.test', [Role::Admin->value, Role::Student->value], ['headline' => 'Platform yöneticisi']);
        $moderator = $make('Deniz Kaya', 'moderator@lmslite.test', [Role::Moderator->value, Role::Student->value], ['headline' => 'İçerik editörü']);
        $instructor = $make('Ayşe Yılmaz', 'egitmen@lmslite.test', [Role::Instructor->value, Role::Student->value], ['headline' => 'Kıdemli yazılım geliştirici', 'bio' => "10 yıldır PHP ve Laravel ile ürün geliştiriyorum.\nAçık kaynak ve eğitim tutkunu."]);
        $designer = $make('Burak Şahin', 'tasarim@lmslite.test', [Role::Instructor->value, Role::Student->value], ['headline' => 'Ürün tasarımcısı']);
        $evaluator = $make('Mehmet Demir', 'degerlendirici@lmslite.test', [Role::Evaluator->value, Role::Student->value], ['headline' => 'Teknik değerlendirici']);
        $zeynep = $make('Zeynep Arslan', 'ogrenci@lmslite.test', [Role::Student->value], ['headline' => 'Bilgisayar mühendisliği öğrencisi']);
        $can = $make('Can Öztürk', 'can@lmslite.test', [Role::Student->value]);
        $elif = $make('Elif Çelik', 'elif@lmslite.test', [Role::Student->value]);
        $extra = User::factory(12)->create(['password' => $password])->each(fn ($u) => $u->assignRole(Role::Student->value));

        // Categories
        $dev = Category::firstOrCreate(['slug' => 'yazilim'], ['name' => 'Yazılım']);
        $design = Category::firstOrCreate(['slug' => 'tasarim'], ['name' => 'Tasarım']);
        $data = Category::firstOrCreate(['slug' => 'veri-bilimi'], ['name' => 'Veri Bilimi']);

        // Badges
        Badge::firstOrCreate(['title' => 'İlk Adım'], ['description' => 'İlk dersini tamamladın.', 'icon' => 'ri-footprint-line', 'color' => 'blue', 'trigger' => BadgeTrigger::LessonsCompleted, 'threshold' => 1]);
        Badge::firstOrCreate(['title' => 'Azimli Öğrenci'], ['description' => '10 ders tamamladın.', 'icon' => 'ri-fire-line', 'color' => 'orange', 'trigger' => BadgeTrigger::LessonsCompleted, 'threshold' => 10]);
        Badge::firstOrCreate(['title' => 'Eğitim Bitirici'], ['description' => 'Bir eğitimi baştan sona tamamladın.', 'icon' => 'ri-flag-2-line', 'color' => 'lime', 'trigger' => BadgeTrigger::CourseCompleted]);
        Badge::firstOrCreate(['title' => 'Quiz Ustası'], ['description' => 'Bir quizi başarıyla geçtin.', 'icon' => 'ri-brain-line', 'color' => 'purple', 'trigger' => BadgeTrigger::QuizPassed]);
        Badge::firstOrCreate(['title' => 'Sertifikalı'], ['description' => 'İlk sertifikanı aldın.', 'icon' => 'ri-award-line', 'color' => 'yellow', 'trigger' => BadgeTrigger::CertificateIssued]);
        Badge::firstOrCreate(['title' => 'Topluluk Yıldızı'], ['description' => 'Topluluğa katkıların için teşekkürler.', 'icon' => 'ri-star-smile-line', 'color' => 'rose', 'trigger' => BadgeTrigger::Manual]);

        // ---------------------------------------------------------------- Course 1: Laravel
        $laravel = $this->course([
            'title' => 'Laravel ile Modern Web Geliştirme',
            'short_introduction' => 'Sıfırdan bir Laravel uygulaması geliştirerek rotalar, Eloquent, Blade ve test yazmayı öğrenin.',
            'description' => "## Bu eğitimde neler öğreneceksiniz?\n\n- Laravel kurulumu ve proje yapısı\n- Rotalar, controller'lar ve **Blade** şablonları\n- Eloquent ORM ile veritabanı işlemleri\n- Form doğrulama ve yetkilendirme\n- Feature testleri yazma\n\n> Eğitim sonunda kendi projenizi yayına alabileceksiniz.",
            'category_id' => $dev->id,
            'video_link' => 'https://www.youtube.com/watch?v=ImtZ5yENzgE',
            'tags' => ['php', 'laravel', 'backend'],
            'featured' => true,
            'enable_certification' => true,
        ], [$instructor], [
            'Başlangıç' => [
                ['Laravel nedir?', "Laravel, PHP için **zarif** bir web uygulama çatısıdır.\n\n### Neden Laravel?\n\n1. Geniş ekosistem\n2. Okunabilir sözdizimi\n3. Güçlü topluluk", 'https://www.youtube.com/watch?v=ImtZ5yENzgE', true],
                ['Kurulum ve proje yapısı', "```bash\ncomposer create-project laravel/laravel blog\ncd blog\nphp artisan serve\n```\n\nKlasörler: `app/`, `routes/`, `resources/views`, `database/`.", null, true],
            ],
            'Temeller' => [
                ['Rotalar ve controller\'lar', "`routes/web.php` dosyasında rotalarınızı tanımlarsınız:\n\n```php\nRoute::get('/posts', [PostController::class, 'index']);\n```", null, false],
                ['Blade şablonları', 'Blade; `@if`, `@foreach` ve bileşenler (`<x-card>`) ile güçlü bir şablon motorudur.', null, false],
                ['Eloquent ORM', "Her tablo bir **model** ile temsil edilir.\n\n```php\n\$posts = Post::where('published', true)->latest()->get();\n```", null, false],
            ],
            'İleri Konular' => [
                ['Doğrulama ve yetkilendirme', "Form Request sınıfları ve Policy'ler ile uygulamanızı güvenli hale getirin.", null, false],
                ['Test yazmak', "```php\npublic function test_home_page_loads(): void\n{\n    \$this->get('/')->assertOk();\n}\n```", null, false],
            ],
        ]);

        $laravelQuiz = $this->quiz('Laravel Temelleri Quizi', $laravel, $instructor, [
            [QuestionType::Single, 'Laravel hangi programlama dili ile yazılmıştır?', [['PHP', true], ['Python', false], ['Ruby', false], ['Go', false]]],
            [QuestionType::Multiple, 'Aşağıdakilerden hangileri Laravel bileşenidir?', [['Eloquent', true], ['Blade', true], ['Django ORM', false], ['Artisan', true]]],
            [QuestionType::UserInput, 'Geliştirme sunucusunu başlatan artisan komutu nedir? (php artisan ...)', [['serve', true]]],
            [QuestionType::Single, 'Web rotaları hangi dosyada tanımlanır?', [['routes/web.php', true], ['config/app.php', false], ['app/Http/Kernel.php', false]]],
        ]);
        $this->attachToLesson($laravel, 'Eloquent ORM', quiz: $laravelQuiz);

        $laravelAssignment = Assignment::firstOrCreate(['title' => 'Mini blog projesi'], [
            'question' => "Laravel ile yazı listeleyen ve yeni yazı ekleyebilen küçük bir blog geliştirin.\n\nProjenizin **GitHub** bağlantısını gönderin.",
            'type' => AssignmentType::Url,
            'grade_assignment' => true,
            'course_id' => $laravel->id,
            'created_by' => $instructor->id,
        ]);
        $this->attachToLesson($laravel, 'Test yazmak', assignment: $laravelAssignment);

        // ---------------------------------------------------------------- Course 2: Python (evaluation)
        $python = $this->course([
            'title' => "Python'a Giriş",
            'short_introduction' => 'Programlamaya Python ile başlayın: değişkenler, döngüler, fonksiyonlar ve veri yapıları.',
            'description' => "Hiç kod yazmamış olanlar için Python'a sıcak bir giriş.\n\nKurs sonunda bir **değerlendirme görüşmesi** ile sertifika alabilirsiniz.",
            'category_id' => $data->id,
            'tags' => ['python', 'başlangıç'],
            'enable_certification' => true,
            'evaluation_required' => true,
            'evaluator_id' => $evaluator->id,
        ], [$instructor], [
            'İlk Adımlar' => [
                ['Merhaba Python', "```python\nprint('Merhaba dünya!')\n```", null, true],
                ['Değişkenler ve tipler', "Python dinamik tipli bir dildir: `x = 5`, `isim = 'Ayşe'`.", null, false],
            ],
            'Kontrol Akışı' => [
                ['Koşullar', "```python\nif yas >= 18:\n    print('Yetişkin')\n```", null, false],
                ['Döngüler', '`for` ve `while` döngüleri ile tekrar eden işleri otomatikleştirin.', null, false],
            ],
        ]);
        $pythonQuiz = $this->quiz('Python Kontrol Akışı', $python, $instructor, [
            [QuestionType::Single, '`range(3)` hangi değerleri üretir?', [['0, 1, 2', true], ['1, 2, 3', false], ['0, 1, 2, 3', false]]],
            [QuestionType::OpenEnded, '`for` ve `while` döngüleri arasındaki farkı kendi cümlelerinizle açıklayın.', []],
        ]);
        $this->attachToLesson($python, 'Döngüler', quiz: $pythonQuiz);

        // ---------------------------------------------------------------- Course 3: UI design
        $ui = $this->course([
            'title' => 'UI Tasarımının Temelleri',
            'short_introduction' => 'Renk, tipografi, boşluk ve bileşen sistemleriyle tutarlı arayüzler tasarlayın.',
            'description' => 'Bu kısa eğitim, iyi bir arayüzün yapı taşlarını pratik örneklerle anlatır.',
            'category_id' => $design->id,
            'tags' => ['ui', 'tasarım', 'figma'],
            'enable_certification' => true,
        ], [$designer], [
            'Görsel Temeller' => [
                ['Renk sistemleri', 'Birincil, nötr ve durum renkleriyle **anlamsal** bir palet oluşturun.', null, true],
                ['Tipografi', 'Bir tip ölçeği seçin ve tutarlı kullanın: başlık, gövde, açıklama.', null, false],
            ],
            'Bileşenler' => [
                ['Boşluk ve ızgara', '4/8 px ızgarası tasarımlarınıza ritim kazandırır.', null, false],
                ['Tasarım sistemleri', 'Butonlar, girişler ve kartlar için yeniden kullanılabilir bileşenler tanımlayın.', null, false],
            ],
        ]);

        // ---------------------------------------------------------------- Course 4: upcoming
        $this->course([
            'title' => 'Veri Görselleştirme ile Hikâye Anlatımı',
            'short_introduction' => 'Doğru grafik türünü seçin ve verinizle ikna edici hikâyeler anlatın.',
            'category_id' => $data->id,
            'upcoming' => true,
        ], [$instructor], ['Yakında' => [['Tanışma', 'Bu eğitim çok yakında yayında!', null, false]]]);

        // Draft waiting for review
        $draft = $this->course([
            'title' => 'Git ve GitHub ile Ekip Çalışması',
            'short_introduction' => 'Dallanma, pull request ve kod incelemesi pratikleri.',
            'category_id' => $dev->id,
        ], [$instructor], ['Temeller' => [['Git nedir?', 'Dağıtık bir versiyon kontrol sistemi.', null, false]]]);
        $draft->update(['published' => false, 'published_at' => null, 'status' => CourseStatus::UnderReview]);

        // ---------------------------------------------------------------- Batch
        $batch = Batch::firstOrCreate(['title' => 'Laravel Bootcamp — Kış Dönemi'], [
            'description' => '6 haftalık, canlı derslerle desteklenen yoğun Laravel kampı.',
            'batch_details' => "### Program\n\n- Haftada 2 canlı ders (Salı & Perşembe 20:00)\n- Haftalık ödevler\n- Bitirme projesi ve sertifika",
            'category_id' => $dev->id,
            'start_date' => today()->subDays(3),
            'end_date' => today()->addWeeks(6),
            'start_time' => '20:00',
            'end_time' => '21:30',
            'timezone' => 'Europe/Istanbul',
            'medium' => 'online',
            'seat_count' => 30,
            'last_enrollment_date' => today()->addWeek(),
            'published' => true,
            'certification' => true,
            'created_by' => $instructor->id,
        ]);
        $batch->instructors()->syncWithoutDetaching([$instructor->id]);
        $batch->courses()->syncWithoutDetaching([$laravel->id => ['position' => 0]]);
        foreach ([$zeynep, $can, $elif, ...$extra->take(5)->all()] as $student) {
            $enrollments->enrollInBatch($student, $batch, force: true);
        }
        if ($batch->liveClasses()->doesntExist()) {
            $batch->liveClasses()->createMany([
                ['title' => 'Tanışma ve kurulum', 'host_id' => $instructor->id, 'provider' => 'meet', 'join_url' => 'https://meet.google.com/abc-defg-hij', 'starts_at' => today()->subDays(2)->setTime(20, 0), 'duration' => 90, 'recording_url' => 'https://www.youtube.com/watch?v=ImtZ5yENzgE'],
                ['title' => 'Eloquent derinlemesine', 'host_id' => $instructor->id, 'provider' => 'zoom', 'join_url' => 'https://zoom.us/j/1234567890', 'starts_at' => today()->addDays(2)->setTime(20, 0), 'duration' => 90],
                ['title' => 'Soru-cevap', 'host_id' => $instructor->id, 'provider' => 'meet', 'join_url' => 'https://meet.google.com/xyz-abcd-efg', 'starts_at' => today()->addDays(9)->setTime(20, 0), 'duration' => 60],
            ]);
            $firstLesson = $laravel->firstLesson();
            $batch->timetable()->createMany([
                ['reference_type' => 'lesson', 'reference_id' => $firstLesson->id, 'date' => today()->subDays(3), 'start_time' => '20:00', 'end_time' => '21:30'],
                ['reference_type' => 'quiz', 'reference_id' => $laravelQuiz->id, 'date' => today()->addWeek(), 'milestone' => true],
                ['title' => 'Bitirme projesi teslimi', 'date' => today()->addWeeks(6), 'milestone' => true],
            ]);
            $batch->assessments()->createMany([
                ['assessable_type' => 'quiz', 'assessable_id' => $laravelQuiz->id],
                ['assessable_type' => 'assignment', 'assessable_id' => $laravelAssignment->id],
            ]);
        }

        // ---------------------------------------------------------------- Program
        $program = Program::firstOrCreate(['title' => 'Full-Stack Geliştirici Yolu'], [
            'description' => 'Arayüz tasarımından backend geliştirmeye uçtan uca bir öğrenme yolu.',
            'published' => true,
            'enforce_course_order' => true,
            'created_by' => $moderator->id,
        ]);
        $program->courses()->syncWithoutDetaching([$ui->id => ['position' => 0], $laravel->id => ['position' => 1], $python->id => ['position' => 2]]);
        $program->members()->syncWithoutDetaching([$zeynep->id]);

        // ---------------------------------------------------------------- Evaluator availability
        if ($evaluator->evaluatorSchedules()->doesntExist()) {
            foreach ([2, 4] as $day) {
                $evaluator->evaluatorSchedules()->create(['day' => $day, 'start_time' => '10:00', 'end_time' => '10:30']);
                $evaluator->evaluatorSchedules()->create(['day' => $day, 'start_time' => '14:00', 'end_time' => '14:30']);
            }
        }

        // ---------------------------------------------------------------- Learning activity
        // Zeynep finishes the UI course (→ certificate + badges) and makes progress elsewhere.
        $enrollments->enroll($zeynep, $ui);
        foreach ($ui->orderedLessons() as $lesson) {
            $progress->markComplete($zeynep, $lesson);
        }
        $enrollments->enroll($zeynep, $python);
        foreach ($python->orderedLessons()->take(2) as $lesson) {
            $progress->markComplete($zeynep, $lesson);
        }
        foreach ($laravel->orderedLessons()->take(4) as $lesson) {
            $progress->markComplete($zeynep, $lesson);
        }
        $grader->grade($laravelQuiz, $zeynep, $this->correctAnswers($laravelQuiz), $laravelQuiz->questions->pluck('id')->all(), now()->subMinutes(8));

        foreach ($laravel->orderedLessons()->take(2) as $lesson) {
            $progress->markComplete($can, $lesson);
        }
        $enrollments->enroll($elif, $ui);
        $progress->markComplete($elif, $ui->firstLesson());

        // Can's python attempt with an open-ended answer (pending review)
        $enrollments->enroll($can, $python);
        $pythonQuiz->load('questions.options');
        $answers = [];
        foreach ($pythonQuiz->questions as $q) {
            $answers[$q->id] = $q->type === QuestionType::OpenEnded ? 'for belirli sayıda döner, while koşul doğru olduğu sürece döner.' : $q->options->firstWhere('is_correct', true)->id;
        }
        $grader->grade($pythonQuiz, $can, $answers, $pythonQuiz->questions->pluck('id')->all());

        // Some extra learners in the catalogue
        foreach ($extra as $i => $student) {
            $course = [$laravel, $ui, $python][$i % 3];
            $enrollments->enroll($student, $course);
            foreach ($course->orderedLessons()->take($i % 4) as $lesson) {
                $progress->markComplete($student, $lesson);
            }
        }

        // Reviews
        foreach ([[$zeynep, $ui, 5, 'Kısa ve çok öğretici, teşekkürler!'], [$elif, $ui, 4, 'Örnekler çok faydalı.'], [$can, $laravel, 5, 'Anlatım çok net.']] as [$user, $course, $rating, $text]) {
            $course->reviews()->updateOrCreate(['user_id' => $user->id], ['rating' => $rating, 'review' => $text]);
            $course->refreshCounters();
        }

        $this->call(BlogDemoSeeder::class);
    }

    /**
     * @param  array<string, array<int, array{0: string, 1: string, 2: ?string, 3: bool}>>  $outline
     */
    protected function course(array $attributes, array $instructors, array $outline): Course
    {
        $course = Course::firstOrCreate(['title' => $attributes['title']], $attributes + [
            'status' => CourseStatus::Approved,
            'published' => true,
            'published_at' => now()->subDays(rand(5, 60)),
            'created_by' => $instructors[0]->id,
        ]);
        $course->instructors()->syncWithoutDetaching(collect($instructors)->pluck('id'));

        if ($course->chapters()->doesntExist()) {
            $cPos = 0;
            foreach ($outline as $chapterTitle => $lessons) {
                $chapter = $course->chapters()->create(['title' => $chapterTitle, 'position' => $cPos++]);
                foreach ($lessons as $lPos => [$title, $body, $video, $preview]) {
                    $chapter->lessons()->create([
                        'course_id' => $course->id,
                        'title' => $title,
                        'body' => $body,
                        'video_url' => $video,
                        'include_in_preview' => $preview,
                        'position' => $lPos,
                    ]);
                }
            }
        }
        $course->refreshCounters();

        return $course;
    }

    /** @param  array<int, array{0: QuestionType, 1: string, 2: array<int, array{0: string, 1: bool}>}>  $questions */
    protected function quiz(string $title, Course $course, User $author, array $questions): Quiz
    {
        $quiz = Quiz::firstOrCreate(['title' => $title], [
            'course_id' => $course->id,
            'passing_percentage' => 60,
            'max_attempts' => 3,
            'show_answers' => true,
            'show_submission_history' => true,
            'duration_minutes' => 10,
            'created_by' => $author->id,
        ]);

        if ($quiz->questions()->doesntExist()) {
            foreach ($questions as $i => [$type, $text, $options]) {
                $question = Question::create(['question' => $text, 'type' => $type, 'marks' => 1, 'created_by' => $author->id]);
                foreach ($options as $pos => [$optionText, $correct]) {
                    $question->options()->create(['text' => $optionText, 'is_correct' => $correct, 'position' => $pos]);
                }
                $quiz->questions()->attach($question->id, ['marks' => $type === QuestionType::OpenEnded ? 2 : 1, 'position' => $i]);
            }
        }

        return $quiz->load('questions.options');
    }

    protected function attachToLesson(Course $course, string $lessonTitle, ?Quiz $quiz = null, ?Assignment $assignment = null): void
    {
        $course->lessons()->where('title', $lessonTitle)->update(array_filter([
            'quiz_id' => $quiz?->id,
            'assignment_id' => $assignment?->id,
        ]));
    }

    protected function correctAnswers(Quiz $quiz): array
    {
        return $quiz->questions->mapWithKeys(fn (Question $q) => [$q->id => match ($q->type) {
            QuestionType::Single => $q->options->firstWhere('is_correct', true)?->id,
            QuestionType::Multiple => $q->options->where('is_correct', true)->pluck('id')->all(),
            QuestionType::UserInput => $q->options->first()?->text,
            default => 'Cevap',
        }])->all();
    }
}
