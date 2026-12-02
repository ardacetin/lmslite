<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Turkish demo blog posts, authored by a moderator. Safe to run more than once. */
class BlogDemoSeeder extends Seeder
{
    public function run(): void
    {
        $author = User::where('email', 'moderator@lmslite.test')->first()
            ?? User::role([Role::Moderator->value, Role::Admin->value])->first();

        $posts = [
            [
                'title' => 'LMSLite ile öğrenmeye hoş geldiniz',
                'excerpt' => 'Eğitimler, gruplar, quizler ve sertifikalarla dolu yeni öğrenme platformumuzu tanıtıyoruz.',
                'tags' => ['duyuru', 'platform'],
                'featured' => true,
                'days' => 10,
                'body' => "Yeni öğrenme platformumuz yayında! 🎉\n\n## Neler yapabilirsiniz?\n\n- **Eğitimler:** Kendi hızınızda ilerleyin, kaldığınız yerden devam edin.\n- **Gruplar:** Canlı derslerle bir ekip içinde birlikte öğrenin.\n- **Quiz ve ödevler:** Öğrendiklerinizi pekiştirin, geri bildirim alın.\n- **Sertifikalar:** Tamamladığınız eğitimler için doğrulanabilir sertifika kazanın.\n\n> Başlamak için **Eğitimler** sayfasına göz atın ve ilk eğitiminize kaydolun.",
            ],
            [
                'title' => 'Verimli çalışmak için 5 ipucu',
                'excerpt' => 'Kısa oturumlar, düzenli tekrar ve not almak: öğrenmeyi kalıcı hale getiren alışkanlıklar.',
                'tags' => ['ipuçları', 'öğrenme'],
                'featured' => false,
                'days' => 6,
                'body' => "Öğrenmek bir maraton; doğru alışkanlıklar farkı yaratır.\n\n1. **Kısa oturumlar planlayın.** 25 dakika odaklanın, 5 dakika ara verin.\n2. **Not alın.** Her dersin altındaki *Notlarım* alanını kullanın.\n3. **Düzenli tekrar yapın.** Quizleri birkaç gün arayla yeniden çözün.\n4. **Uygulayın.** Ödevler, öğrendiğinizi gerçek bir işe dönüştürür.\n5. **Toplulukla öğrenin.** Gruplara katılın, canlı derslerde soru sorun.",
            ],
            [
                'title' => 'Kış Dönemi Laravel Bootcamp başladı',
                'excerpt' => '6 hafta sürecek yoğun programımızda canlı dersler, haftalık ödevler ve bitirme projesi sizi bekliyor.',
                'tags' => ['duyuru', 'gruplar', 'laravel'],
                'featured' => false,
                'days' => 2,
                'body' => "Laravel Bootcamp'in kış dönemi başladı.\n\n### Program\n\n- Haftada iki canlı ders (Salı ve Perşembe, 20:00)\n- Haftalık ödevler ve quizler\n- Bitirme projesi ve sertifika\n\nKontenjan dolmadan **Gruplar** sayfasından katılabilirsiniz.",
            ],
        ];

        foreach ($posts as $data) {
            Post::firstOrCreate(['title' => $data['title']], [
                'excerpt' => $data['excerpt'],
                'body' => $data['body'],
                'tags' => $data['tags'],
                'featured' => $data['featured'],
                'published' => true,
                'published_at' => now()->subDays($data['days']),
                'author_id' => $author?->id,
            ]);
        }
    }
}
