# LMSLite

[Frappe LMS](https://github.com/frappe/lms)'ten esinlenen, **Laravel + PHP + MySQL** ile yazılmış bir öğrenme yönetim sistemi.
Arayüz, [BoardUI](https://github.com/BoardUI/boardui) tasarım sisteminin token'ları (renk, tipografi, gölge, köşe yuvarlaklığı, koyu tema) üzerine **Blade + Alpine.js + Tailwind CSS v4** ile kurulmuştur.

> A learning management system inspired by Frappe LMS, built with Laravel 13, Blade, Alpine.js and Tailwind v4 using BoardUI design tokens. Turkish (default) and English UI.

## Özellikler

| Modül | İçerik |
|---|---|
| **Kurslar** | Kurs → Bölüm → Ders hiyerarşisi, Markdown içerik, YouTube/Vimeo/MP4 video, ek dosya, ücretsiz önizleme dersleri, kategoriler, etiketler, ilgili kurslar, yorum ve puanlama |
| **Öğrenme** | Kendi kendine kayıt, ilerleme takibi, sıralı ders kilidi (*enforce lesson completion*), kaldığın yerden devam, kişisel ders notları |
| **Kurs editörü** | Detaylar / Müfredat (sürükle-bırak bölüm ve ders, dersler bölümler arası taşınabilir) / Ayarlar / Öğrenciler, öğrenci görünümü, incelemeye gönder → moderatör yayınlar |
| **Quiz** | Soru bankası (tek seçimli, çoklu seçimli, kısa cevap, açık uçlu), süre sınırı, deneme hakkı, soru karıştırma ve limitleme, negatif puanlama, zamanlama, açık uçlu cevaplar için elle puanlama, cevapları gösterme |
| **Ödev** | PDF / doküman / görsel / URL / metin teslimi, geçti/kaldı notlandırma ve geri bildirim, örnek cevap, dosyalar yalnızca sahibi ve değerlendirene açık |
| **Gruplar (batch)** | Tarih/saat/saat dilimi, kontenjan, son kayıt tarihi, gruba katılınca tüm kurslara otomatik kayıt, toplu öğrenci ekleme, ders programı, canlı dersler (Zoom/Meet bağlantısı), değerlendirmeler, geri bildirim, grup panosu |
| **Sertifika** | Kurs tamamlanınca otomatik sertifika, toplu grup sertifikası, elle sertifika, herkese açık doğrulama sayfası, PDF çıktısı |
| **Değerlendirme** | Değerlendiricinin haftalık müsaitlik saatleri ve izinleri, öğrencinin randevu alması, toplantı bağlantısı, geçti → sertifika |
| **Programlar** | Birden fazla kurstan oluşan öğrenme yolları, kurs sırası zorunluluğu |
| **Rozetler** | Ders/kurs/quiz/ödev/sertifika olaylarıyla eşik değerli otomatik rozetler, elle rozet verme |
| **Yönetim** | Rol tabanlı yetkilendirme, kullanıcı yönetimi, site ayarları (marka, kayıt, misafir erişimi, menü), istatistik panosu |
| **Diğer** | Uygulama içi bildirimler, herkese açık profil, TR/EN dil desteği, açık/koyu tema, mobil uyumlu |

### Roller

| Rol | Yetkiler |
|---|---|
| `student` | Kurslara, gruplara ve programlara katılır |
| `instructor` | Kurs, quiz, ödev ve grup oluşturur; kendi içeriğini yönetir |
| `evaluator` | Sertifika değerlendirmelerini yürütür, teslimleri notlandırır |
| `moderator` | Kurs yayınlar; grup, program, rozet, kategori ve sertifikaları yönetir |
| `admin` | Her şey, kullanıcılar ve site ayarları dahil |

## Teknoloji

- PHP 8.3+, Laravel 13, Laravel Fortify (kimlik doğrulama), spatie/laravel-permission (roller)
- Blade bileşenleri + Alpine.js (`@alpinejs/sort`, `focus`, `collapse`)
- Tailwind CSS v4 + BoardUI tema token'ları (`resources/css/boardui`, MIT)
- Remix Icon, Inter, EasyMDE (Markdown editör), ApexCharts (istatistik)
- barryvdh/laravel-dompdf (sertifika PDF)
- Pest (testler)

## Kurulum

Gereksinimler: PHP 8.3+ (`pdo_mysql`, `mbstring`, `gd`, `intl`), Composer, Node.js 20+, MySQL 8 / MariaDB 10.6+ (geliştirme için SQLite da olur).

```bash
git clone https://github.com/ardacetin/lmslite.git
cd lmslite
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
```

`.env` içinde veritabanını ayarlayın (MySQL örneği):

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lmslite
DB_USERNAME=root
DB_PASSWORD=secret
```

Ardından:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

`local` ortamında `--seed` demo veri de yükler (diğer ortamlarda sorar). Yalnızca rolleri yükleyip kendi yöneticinizi oluşturmak için:

```bash
php artisan db:seed --class=RoleSeeder
php artisan lms:admin admin@example.com --name="Ad Soyad"
```

### Demo hesapları

Tüm şifreler `password`.

| Rol | E-posta |
|---|---|
| Yönetici | `admin@lmslite.test` |
| Moderatör | `moderator@lmslite.test` |
| Eğitmen | `egitmen@lmslite.test` |
| Değerlendirici | `degerlendirici@lmslite.test` |
| Öğrenci | `ogrenci@lmslite.test` |

## Birden fazla sitede kullanım

Her site bu reponun `production` dalından kurulan ayrı bir kurulumdur: kendi veritabanı, kendi `.env` dosyası ve yüklenen dosyaları vardır. Site adı, logo, renkler, ana sayfa, e-posta ve yasal metinler panelden yönetilir; kod aynı kalır. Fork veya elle kopya gerekmez.

`main`e her birleştirmede **Build production branch** iş akışı:

1. Vite dosyalarını derleyip `production` dalına yazar (`public/build/version.txt` derlenen commit'i içerir).
2. `deploy/sites.json` içindeki siteleri sırayla Hostinger API ile günceller (`git pull` + `composer install` + `migrate`).
3. Her sitenin yeni sürümü (`/build/version.txt`) sunduğunu ve `/up` adresinin sağlıklı yanıt verdiğini doğrular. Bir site güncellenmezse iş kırmızı olur ve sıradaki sitelere dokunulmaz.

Deploy'u elle başlatmak için: GitHub → Actions → **Build production branch** → **Run workflow**.

Gereken gizli değer: GitHub → Settings → Secrets and variables → Actions → `HOSTINGER_API_TOKEN` (hPanel → Hesap → API'den oluşturulur). Tanımlı değilse deploy adımı uyarı verip atlanır.

### Yeni site ekleme

1. Hostinger'da domaini ve boş bir MySQL veritabanı oluşturun.
2. hPanel → Git'te bu repoyu bağlayın: `https://github.com/ardacetin/lmslite.git`, dal `production`, klasör örn. `lmslite`; domainin kök dizinini `lmslite/public`a yönlendirin (mevcut siteyle aynı).
3. Sunucuda `lmslite/.env` dosyasını oluşturun: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://yeni-domain`, yeni bir `APP_KEY` ve veritabanı bilgileri. Bu dosya repoya girmez.
4. İlk yöneticiyi oluşturun: `php artisan db:seed --class=RoleSeeder --force` ve `php artisan lms:admin eposta@ornek.com --name="Ad Soyad"`.
5. `deploy/sites.json` dosyasına siteyi ekleyin (`domain`, hesap `username`, `directory`). Bundan sonraki her güncelleme bu siteye de otomatik gider.

Sunucudaki dosyaları elle düzenlemeyin: her deploy repodaki hâlini geri yükler. Siteye özel her şey `.env` ve panel ayarlarında durmalıdır.

## Geliştirme

```bash
npm run dev          # Vite (HMR)
php artisan test     # Pest test paketi
vendor/bin/pint      # kod stili
```

### Proje yapısı

```
app/
  Enums/                 durum ve tür enum'ları (TR/EN etiketli)
  Events/, Listeners/    LessonCompleted, CourseCompleted, QuizSubmitted, ... → rozet/sertifika
  Http/Controllers/Learn öğrenci ve herkese açık sayfalar
  Http/Controllers/Studio eğitmen / değerlendirici / yönetici paneli
  Models/                Course, Chapter, Lesson, Enrollment, Quiz, Batch, Certificate, ...
  Policies/              Course, Batch, Quiz, Assignment, Certificate, Program, Question
  Services/              EnrollmentService, ProgressService, QuizGrader, CertificateService,
                         EvaluationService, BadgeService
resources/
  css/boardui/           BoardUI tema ve tipografi token'ları
  views/components/ui/   BoardUI tarzı Blade bileşenleri (button, input, card, table, tabs, modal, ...)
  views/learn/           öğrenci arayüzü
  views/studio/          yönetim arayüzü
lang/                    tr.json, en.json ve Türkçe doğrulama mesajları
```

## Kapsam dışı (şimdilik)

Ödeme ve ücretli kurslar, SCORM, programlama alıştırmaları, iş ilanları ve Zoom/Google Meet API entegrasyonu (canlı ders bağlantıları elle girilir).

## Lisans

MIT. Arayüz token'ları [BoardUI](https://github.com/BoardUI/boardui) (MIT) projesinden uyarlanmıştır; bkz. `resources/css/boardui/LICENSE`.
