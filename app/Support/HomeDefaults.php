<?php

namespace App\Support;

use App\Enums\HomeBlockType;
use App\Models\HomeBlock;
use App\Models\HomeSlide;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Starter homepage content. Shown until an admin opens the homepage editor for the first time;
 * at that point it is saved to the database so it can be edited.
 */
class HomeDefaults
{
    public static function slides(): array
    {
        return [
            [
                'eyebrow' => 'Yeni dönem başladı',
                'title' => 'Öğrenmenin en keyifli hali',
                'subtitle' => 'Uzman eğitmenlerden eğitimler, canlı derslerle desteklenen gruplar ve doğrulanabilir sertifikalar tek bir yerde.',
                'theme' => 'accent',
                'button_label' => 'Eğitimleri keşfet',
                'button_url' => '/courses',
                'secondary_label' => 'Gruplara göz at',
                'secondary_url' => '/batches',
            ],
            [
                'eyebrow' => 'Canlı dersler',
                'title' => 'Bir grupla birlikte öğrenin',
                'subtitle' => 'Ders programı, canlı oturumlar ve ödevlerle motivasyonunuzu yüksek tutun.',
                'theme' => 'violet',
                'button_label' => 'Grupları gör',
                'button_url' => '/batches',
                'secondary_label' => null,
                'secondary_url' => null,
            ],
            [
                'eyebrow' => 'Sertifika',
                'title' => 'Emeğinizi belgeleyin',
                'subtitle' => 'Eğitimleri tamamlayın, herkese açık doğrulama bağlantısı olan sertifikanızı paylaşın.',
                'theme' => 'emerald',
                'button_label' => 'Hemen başla',
                'button_url' => '/register',
                'secondary_label' => null,
                'secondary_url' => null,
            ],
        ];
    }

    public static function blocks(): array
    {
        return [
            [
                'type' => HomeBlockType::Features,
                'eyebrow' => 'Neden biz?',
                'title' => 'Öğrenmek için ihtiyacınız olan her şey',
                'subtitle' => 'Kendi hızınızda ya da bir grupla; her adımda yanınızdayız.',
                'items' => [
                    ['icon' => 'ri-play-circle-line', 'title' => 'Kendi hızında öğren', 'text' => 'Videolu ve uygulamalı dersleri istediğin zaman, istediğin yerden takip et.'],
                    ['icon' => 'ri-live-line', 'title' => 'Canlı dersler', 'text' => 'Gruplarda eğitmenlerle canlı oturumlara katıl, sorularını anında sor.'],
                    ['icon' => 'ri-file-list-3-line', 'title' => 'Quiz ve ödevler', 'text' => 'Öğrendiklerini pekiştir, eğitmenlerden geri bildirim al.'],
                    ['icon' => 'ri-award-line', 'title' => 'Sertifika', 'text' => 'Tamamladığın her eğitim için doğrulanabilir sertifika kazan.'],
                ],
            ],
            ['type' => HomeBlockType::Courses, 'eyebrow' => 'Katalog', 'title' => 'Popüler eğitimler', 'subtitle' => 'Öğrencilerimizin en çok tercih ettiği eğitimler.', 'item_limit' => 6, 'button_label' => 'Tüm eğitimler', 'button_url' => '/courses'],
            ['type' => HomeBlockType::Stats, 'title' => 'Rakamlarla platformumuz', 'background' => 'muted'],
            [
                'type' => HomeBlockType::TextImage,
                'eyebrow' => 'Nasıl çalışır?',
                'title' => 'Üç adımda öğrenmeye başlayın',
                'body' => "1. **Ücretsiz hesabınızı oluşturun.**\n2. **Size uygun eğitimi seçin** ya da bir gruba katılın.\n3. **Dersleri tamamlayın,** quizleri çözün ve sertifikanızı alın.\n\nİlerlemeniz otomatik kaydedilir; kaldığınız yerden devam edebilirsiniz.",
                'image_position' => 'right',
                'button_label' => 'Ücretsiz kayıt ol',
                'button_url' => '/register',
            ],
            ['type' => HomeBlockType::Batches, 'eyebrow' => 'Takvim', 'title' => 'Yaklaşan gruplar', 'item_limit' => 3, 'button_label' => 'Tüm gruplar', 'button_url' => '/batches'],
            ['type' => HomeBlockType::Testimonials, 'eyebrow' => 'Yorumlar', 'title' => 'Öğrencilerimiz ne diyor?', 'item_limit' => 3, 'background' => 'muted'],
            ['type' => HomeBlockType::Posts, 'eyebrow' => 'Blog', 'title' => 'Blogdan son yazılar', 'item_limit' => 3, 'button_label' => 'Tüm yazılar', 'button_url' => '/blog'],
            ['type' => HomeBlockType::Cta, 'title' => 'Bugün öğrenmeye başlayın', 'subtitle' => 'Ücretsiz hesabınızı oluşturun, ilk eğitiminize dakikalar içinde başlayın.', 'button_label' => 'Ücretsiz kayıt ol', 'button_url' => '/register', 'background' => 'accent'],
        ];
    }

    /** Unsaved models for rendering before the content has been initialised. */
    public static function slideModels(): Collection
    {
        return collect(self::slides())->map(fn ($s, $i) => new HomeSlide($s + ['position' => $i, 'is_active' => true]));
    }

    public static function blockModels(): Collection
    {
        return collect(self::blocks())->map(fn ($b, $i) => new HomeBlock($b + ['position' => $i, 'is_active' => true]));
    }

    public static function isInitialized(): bool
    {
        return (bool) setting('home_initialized', false);
    }

    /** Persist the starter content once, so admins can edit it. */
    public static function initialize(): void
    {
        if (self::isInitialized()) {
            return;
        }

        DB::transaction(function () {
            if (HomeSlide::query()->doesntExist()) {
                foreach (self::slides() as $i => $slide) {
                    HomeSlide::query()->create($slide + ['position' => $i]);
                }
            }
            if (HomeBlock::query()->doesntExist()) {
                foreach (self::blocks() as $i => $block) {
                    HomeBlock::query()->create($block + ['position' => $i]);
                }
            }
        });

        app(Settings::class)->set(['home_initialized' => true]);
    }
}
