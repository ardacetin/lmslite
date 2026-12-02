<?php

namespace App\Console\Commands;

use App\Services\LifecycleMailer;
use Illuminate\Console\Command;

class SendLifecycleEmails extends Command
{
    protected $signature = 'lms:send-lifecycle-emails';

    protected $description = 'Send enrollment nudges and unfinished-course reminders that are due';

    public function handle(LifecycleMailer $mailer): int
    {
        $sent = $mailer->runScheduled();
        $this->info("{$sent} email(s) sent.");

        return self::SUCCESS;
    }
}
