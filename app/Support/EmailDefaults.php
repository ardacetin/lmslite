<?php

namespace App\Support;

use App\Enums\EmailTemplateKey;
use App\Models\EmailTemplate;

/** Starter Turkish content for the lifecycle emails. Missing templates are created on demand. */
class EmailDefaults
{
    public static function definitions(): array
    {
        return [
            EmailTemplateKey::Welcome->value => [
                'subject' => '{{site_name}} ailesine hoş geldin, {{name}}!',
                'body' => "Merhaba **{{name}}**,\n\n{{site_name}}'e katıldığın için çok mutluyuz. Burada uzman eğitmenlerin hazırladığı eğitimlere kendi hızında katılabilir, gruplarla canlı derslere girebilir ve tamamladığın eğitimler için sertifika kazanabilirsin.\n\n[Eğitimleri keşfet]({{courses_url}})\n\nİyi öğrenmeler!",
                'delay_days' => null,
                'max_sends' => null,
            ],
            EmailTemplateKey::Invitation->value => [
                'subject' => '{{site_name}} platformuna hoş geldiniz, {{name}}',
                'body' => "Merhaba **{{name}}**,\n\nSizin için bir {{site_name}} hesabı oluşturuldu. Giriş yaparken bu e-posta adresini kullanacaksınız: **{{email}}**\n\nHesabınızı kullanmaya başlamak için önce şifrenizi oluşturun:\n\n[Şifrenizi oluşturun]({{set_password_url}})\n\nBu bağlantı 7 gün geçerlidir. Süresi dolarsa giriş sayfasındaki \"Şifremi unuttum\" bağlantısıyla yeni bir şifre belirleyebilirsiniz.\n\nİyi öğrenmeler!",
                'delay_days' => null,
                'max_sends' => null,
            ],
            EmailTemplateKey::VerifyEmail->value => [
                'subject' => '{{site_name}} için e-posta adresini doğrula',
                'body' => "Merhaba **{{name}}**,\n\n{{site_name}} hesabını kullanmaya başlamak için e-posta adresini doğrulaman gerekiyor. Aşağıdaki bağlantıya tıklaman yeterli:\n\n[E-posta adresimi doğrula]({{verification_url}})\n\nBağlantı 24 saat geçerlidir. Bu hesabı sen oluşturmadıysan bu e-postayı dikkate alma.",
                'delay_days' => null,
                'max_sends' => null,
            ],
            EmailTemplateKey::EnrollNudge->value => [
                'subject' => 'İlk eğitimine başlamaya hazır mısın, {{name}}?',
                'body' => "Merhaba **{{name}}**,\n\nHesabını oluşturalı birkaç gün oldu ama henüz bir eğitime kaydolmadın. Senin için en çok tercih edilen eğitimleri seçtik:\n\n{{popular_courses}}\n\n[Tüm eğitimlere göz at]({{courses_url}})",
                'delay_days' => 3,
                'max_sends' => 1,
            ],
            EmailTemplateKey::CourseReminder->value => [
                'subject' => '“{{course}}” seni bekliyor',
                'body' => "Merhaba **{{name}}**,\n\n**{{course}}** eğitiminde %{{progress}} ilerledin, harika bir başlangıç! Kaldığın yerden devam etmek için sadece birkaç dakika yeter.\n\n[Kaldığın yerden devam et]({{course_url}})",
                'delay_days' => 7,
                'max_sends' => 2,
            ],
            EmailTemplateKey::CourseCompleted->value => [
                'subject' => 'Tebrikler {{name}}! “{{course}}” eğitimini tamamladın 🎉',
                'body' => "Merhaba **{{name}}**,\n\n**{{course}}** eğitimini başarıyla tamamladın. Emeğin için tebrik ederiz!\n\n{{certificate_url}}\n\nÖğrenmeye devam etmek için [yeni eğitimlere göz at]({{courses_url}}).",
                'delay_days' => null,
                'max_sends' => null,
            ],
            EmailTemplateKey::CourseAnnouncement->value => [
                'subject' => '{{course}}: {{announcement_title}}',
                'body' => "Merhaba **{{name}}**,\n\n**{{course}}** eğitiminde yeni bir duyuru var.\n\n### {{announcement_title}}\n\n{{announcement}}\n\n[Duyuruyu görüntüle]({{announcement_url}})",
                'delay_days' => null,
                'max_sends' => null,
            ],
            EmailTemplateKey::WeeklySummary->value => [
                'subject' => 'Haftalık özet: {{period}}',
                'body' => "Merhaba **{{name}}**,\n\nEğitimlerinde son 7 günde olanların özeti:\n\n{{summary}}\n\n[Tüm eğitimlerini gör]({{reports_url}})",
                'delay_days' => null,
                'max_sends' => null,
            ],
        ];
    }

    public static function ensure(): void
    {
        foreach (self::definitions() as $key => $data) {
            EmailTemplate::query()->firstOrCreate(['key' => $key], $data + ['enabled' => true]);
        }
    }

    public static function template(EmailTemplateKey $key): EmailTemplate
    {
        self::ensure();

        return EmailTemplate::query()->where('key', $key->value)->firstOrFail();
    }
}
