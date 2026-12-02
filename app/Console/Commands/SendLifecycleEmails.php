<?php

namespace App\Console\Commands;

use App\Services\LifecycleMailer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SendLifecycleEmails extends Command
{
    protected $signature = 'lms:send-lifecycle-emails {--force : Run even if the emails already ran this hour}';

    protected $description = 'Send enrollment nudges and unfinished-course reminders that are due';

    public function handle(LifecycleMailer $mailer): int
    {
        // Same hourly lock as the web trigger, so the two paths never both run in one hour.
        if (! $this->option('force') && ! Cache::add(LifecycleMailer::HOURLY_LOCK, true, now()->addHour())) {
            $this->info('Lifecycle emails already ran this hour.');

            return self::SUCCESS;
        }

        $sent = $mailer->runScheduled();
        $this->info("{$sent} email(s) sent.");

        return self::SUCCESS;
    }
}
