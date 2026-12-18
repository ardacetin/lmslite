<?php

namespace App\Console\Commands;

use App\Services\NewsletterService;
use Illuminate\Console\Command;

class SendNewsletters extends Command
{
    protected $signature = 'lms:send-newsletters {--limit= : Emails to send in this run (default: the panel setting)}';

    protected $description = 'Send the next batch of newsletter emails for running and due campaigns';

    public function handle(NewsletterService $newsletter): int
    {
        if (! $newsletter->hasWork()) {
            $this->info('No newsletter to send.');

            return self::SUCCESS;
        }

        $sent = $newsletter->processBatch($this->option('limit') ? (int) $this->option('limit') : null);
        $this->info("{$sent} newsletter email(s) processed.");

        return self::SUCCESS;
    }
}
