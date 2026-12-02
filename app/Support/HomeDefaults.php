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
                'eyebrow' => 'Ücretsiz eğitim platformu',
                'title' => 'Kendi hızınızda yeni beceriler kazanın',
                'subtitle' => 'Uzman eğitmenlerin hazırladığı eğitimler, canlı derslerle ilerleyen gruplar ve doğrulanabilir sertifikalar tek bir yerde. Kayıt ücretsiz.',
                'theme' => 'accent',
                'button_label' => 'Eğitimleri keşfet',
                'button_url' => '/courses',
                'secondary_label' => null,
                'secondary_url' => null,
            ],
            [
                'eyebrow' => 'Canlı dersler',
                'title' => 'Bir grupla birlikte öğrenin',
                'subtitle' => 'Ders programı, canlı oturumlar ve ödevlerle her hafta düzenli ilerleyin.',
                'theme' => 'violet',
                'button_label' => 'Yaklaşan grupları gör',
                'button_url' => '/batches',
                'secondary_label' => null,
                'secondary_url' => null,
            ],
            [
                'eyebrow' => 'Sertifika',
                'title' => 'Emeğinizi sertifikayla belgeleyin',
                'subtitle' => 'Eğitimi tamamlayın, herkese açık doğrulama bağlantısı olan sertifikanızı paylaşın.',
                'theme' => 'emerald',
                'button_label' => 'Ücretsiz hesap oluştur',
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
                'eyebrow' => 'Neler sunuyoruz',
                'title' => 'Öğrenmek için ihtiyacınız olan her şey',
                'subtitle' => 'Kendi hızınızda ya da bir grupla; her adımda yanınızdayız.',
                'items' => [
                    ['icon' => 'ri-play-circle-line', 'title' => 'Kendi hızınızda öğrenin', 'text' => 'Videolu ve uygulamalı dersleri istediğiniz zaman, istediğiniz yerden takip edin.'],
                    ['icon' => 'ri-live-line', 'title' => 'Canlı dersler', 'text' => 'Gruplarda eğitmenlerle canlı oturumlara katılın, sorularınızı anında sorun.'],
                    ['icon' => 'ri-file-list-3-line', 'title' => 'Quiz ve ödevler', 'text' => 'Öğrendiklerinizi pekiştirin, eğitmenlerden geri bildirim alın.'],
                    ['icon' => 'ri-award-line', 'title' => 'Sertifika', 'text' => 'Tamamladığınız eğitimler için doğrulanabilir sertifika kazanın.'],
                ],
            ],
            ['type' => HomeBlockType::Courses, 'eyebrow' => 'Katalog', 'title' => 'Popüler eğitimler', 'subtitle' => 'Öğrencilerimizin en çok tercih ettiği eğitimler.', 'item_limit' => 6, 'button_label' => 'Tüm eğitimler', 'button_url' => '/courses'],
            self::tagline(),
            [
                'type' => HomeBlockType::Steps,
                'eyebrow' => 'Nasıl çalışır?',
                'title' => 'Üç adımda öğrenmeye başlayın',
                'items' => [
                    ['title' => 'Ücretsiz hesabınızı oluşturun', 'text' => 'E-posta adresinizle bir dakikada kaydolun. Kredi kartı gerekmez.'],
                    ['title' => 'Eğitiminizi seçin', 'text' => 'Kendi hızınızda bir eğitime başlayın ya da tarihli bir gruba katılın.'],
                    ['title' => 'Öğrenin, sertifikanızı alın', 'text' => 'Dersleri tamamlayın, quizleri çözün. İlerlemeniz otomatik kaydedilir.'],
                ],
                'button_label' => 'Ücretsiz kayıt ol',
                'button_url' => '/register',
            ],
            ['type' => HomeBlockType::Batches, 'eyebrow' => 'Takvim', 'title' => 'Yaklaşan gruplar', 'item_limit' => 3, 'button_label' => 'Tüm gruplar', 'button_url' => '/batches'],
            ['type' => HomeBlockType::Testimonials, 'eyebrow' => 'Yorumlar', 'title' => 'Öğrencilerimiz ne diyor?', 'item_limit' => 3, 'background' => 'muted'],
            self::faq(),
            ['type' => HomeBlockType::Posts, 'eyebrow' => 'Blog', 'title' => 'Blogdan son yazılar', 'item_limit' => 3, 'button_label' => 'Tüm yazılar', 'button_url' => '/blog'],
            ['type' => HomeBlockType::Cta, 'title' => 'Bugün öğrenmeye başlayın', 'subtitle' => 'Ücretsiz hesabınızı oluşturun, ilk dersinize hemen başlayın. Kredi kartı gerekmez.', 'button_label' => 'Ücretsiz kayıt ol', 'button_url' => '/register', 'background' => 'accent'],
        ];
    }

    public static function tagline(): array
    {
        return [
            'type' => HomeBlockType::Tagline,
            'title' => "Her gün biraz daha ilerleyin.\nÖğrendiklerinizi sertifikayla belgeleyin.",
        ];
    }

    public static function faq(): array
    {
        return [
            'type' => HomeBlockType::Faq,
            'eyebrow' => 'Sıkça sorulan sorular',
            'title' => 'Aklınıza takılanlar',
            'items' => [
                ['title' => 'Eğitimler ücretli mi?', 'text' => 'Hayır. Tüm eğitimlere ücretsiz bir hesapla kaydolabilirsiniz; kredi kartı bilgisi istenmez.'],
                ['title' => 'Kayıt olmadan dersleri görebilir miyim?', 'text' => 'Her eğitimin açıklamasını ve müfredatını herkes görebilir. Önizlemeye açık dersleri kayıt olmadan izleyebilirsiniz; diğer dersler için eğitime kaydolmanız gerekir.'],
                ['title' => 'Eğitimi kendi hızımda tamamlayabilir miyim?', 'text' => 'Evet. İlerlemeniz otomatik kaydedilir ve kaldığınız dersten istediğiniz zaman devam edebilirsiniz.'],
                ['title' => 'Grup nedir, eğitimden farkı ne?', 'text' => 'Gruplar belirli tarihlerde başlayan, ders programı ve canlı oturumları olan eğitimlerdir. Bir gruba katıldığınızda gruptaki tüm eğitimlere otomatik olarak kaydolursunuz.'],
                ['title' => 'Sertifikamı nasıl alırım?', 'text' => 'Sertifika veren eğitimlerde tüm dersleri tamamladığınızda sertifikanız otomatik oluşturulur. Her sertifikanın herkese açık bir doğrulama bağlantısı ve PDF çıktısı vardır.'],
                ['title' => 'Quiz ve ödevler nasıl değerlendiriliyor?', 'text' => 'Quizler gönderdiğiniz anda puanlanır. Açık uçlu sorular ve ödevler eğitmenler tarafından değerlendirilir ve size geri bildirim verilir.'],
                ['title' => 'Telefondan kullanabilir miyim?', 'text' => 'Evet. Platform telefon, tablet ve bilgisayarda aynı şekilde çalışır.'],
                ['title' => 'Hatırlatma e-postalarını nasıl kapatırım?', 'text' => 'Hatırlatma e-postalarının altındaki “Abonelikten çık” bağlantısına tıklamanız yeterli. Hesabınızla ilgili önemli e-postalar gönderilmeye devam eder.'],
            ],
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
