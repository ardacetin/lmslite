<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Site-wide key/value settings (stored in `settings`, cached forever, busted on write).
 */
class Settings
{
    public const DEFAULTS = [
        'site_name' => 'LMSLite',
        'site_tagline' => 'Learn, practise and get certified.',
        'logo' => null,
        'logo_dark' => null,
        'logo_show_name' => false,
        'favicon' => null,
        'brand_color' => null,
        'allow_signup' => true,
        'allow_guest_access' => true,
        'require_email_verification' => true,
        'default_locale' => 'tr',
        'show_batches' => true,
        'show_programs' => true,
        'show_certificates' => true,
        'show_blog' => true,
        'accessibility_widget' => false,
        'home_initialized' => false,
        'home_show_proof' => true,
        'front_page_id' => null,
        'site_url' => null,
        'mail_enabled' => false,
        'mail_driver' => 'smtp',
        'resend_api_key' => null,
        'mail_host' => null,
        'mail_port' => 587,
        'mail_encryption' => 'tls',
        'mail_username' => null,
        'mail_password' => null,
        'mail_from_address' => null,
        'mail_from_name' => null,
        'contact_email' => null,
        'certificate_signatory' => null,
        'certificate_signatory_title' => null,
        'privacy_policy' => null,
        'privacy_policy_updated_at' => null,
        'terms_of_service' => null,
        'terms_of_service_updated_at' => null,
        'points_enabled' => true,
        'points_lesson_completed' => 10,
        'points_quiz_passed' => 20,
        'points_quiz_high_score' => 10,
        'points_assignment_passed' => 20,
        'points_course_completed' => 100,
        'points_backfilled' => false,
        'newsletter_enabled' => true,
        'newsletter_double_opt_in' => true,
        'newsletter_batch_size' => 20,
        'newsletter_new_course' => 'draft',
        'newsletter_new_course_subject' => 'Yeni eğitim: {{course}}',
        'newsletter_new_course_body' => "Merhaba {{name}},\n\n**{{site_name}}** kataloğuna yeni bir eğitim eklendi.\n\n### {{course}}\n\n{{course_summary}}\n\n[Eğitimi incele]({{course_url}})\n\nTüm eğitimlere göz atmak için: [Eğitimler]({{courses_url}})",
    ];

    public const BOOLEANS = ['logo_show_name', 'allow_signup', 'allow_guest_access', 'require_email_verification', 'show_batches', 'show_programs', 'show_certificates', 'show_blog', 'accessibility_widget', 'home_initialized', 'home_show_proof', 'mail_enabled', 'points_enabled', 'points_backfilled', 'newsletter_enabled', 'newsletter_double_opt_in'];

    protected ?array $values = null;

    public function all(): array
    {
        if ($this->values === null) {
            $stored = Cache::rememberForever('lms.settings', function () {
                try {
                    return Schema::hasTable('settings') ? Setting::query()->pluck('value', 'key')->all() : [];
                } catch (\Throwable) {
                    return [];
                }
            });

            $values = array_merge(self::DEFAULTS, $stored);
            foreach (self::BOOLEANS as $key) {
                $values[$key] = filter_var($values[$key], FILTER_VALIDATE_BOOLEAN);
            }
            $this->values = $values;
        }

        return $this->values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('lms.settings');
        $this->values = null;
    }
}
