<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Turkish UI now says "eğitim" instead of "kurs". Update the demo records that were seeded
 * with the old wording. Only the known demo rows are touched; nothing else is rewritten.
 */
return new class extends Migration
{
    private const DEMO_COURSES = ['Laravel ile Modern Web Geliştirme', "Python'a Giriş", 'UI Tasarımının Temelleri', 'Veri Görselleştirme ile Hikâye Anlatımı'];

    public function up(): void
    {
        DB::table('badges')->where('title', 'Kurs Bitirici')->update([
            'title' => 'Eğitim Bitirici',
            'description' => 'Bir eğitimi baştan sona tamamladın.',
        ]);

        foreach (DB::table('courses')->whereIn('title', self::DEMO_COURSES)->get(['id', 'description']) as $course) {
            DB::table('courses')->where('id', $course->id)->update(['description' => $this->convert($course->description)]);
        }

        DB::table('lessons')->where('body', 'Bu kurs çok yakında yayında!')->update(['body' => 'Bu eğitim çok yakında yayında!']);
    }

    public function down(): void
    {
        // Wording change only; nothing to restore.
    }

    private function convert(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        $suffixes = ['larınızı' => 'lerinizi', 'larına' => 'lerine', 'ları' => 'leri', 'lara' => 'lere', 'lar' => 'ler', 'tan' => 'den', 'ta' => 'de', 'un' => 'in', 'u' => 'i', 'a' => 'e', '' => ''];

        return preg_replace_callback('/\b([Kk])urs(larınızı|larına|ları|lara|lar|tan|ta|un|u|a)?\b/u', function ($m) use ($suffixes) {
            return ($m[1] === 'K' ? 'E' : 'e').'ğitim'.$suffixes[$m[2] ?? ''];
        }, $text);
    }
};
