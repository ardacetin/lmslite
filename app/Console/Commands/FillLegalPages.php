<?php

namespace App\Console\Commands;

use App\Support\LegalPages;
use Illuminate\Console\Command;

/** Fill empty legal pages (privacy policy, terms of use) with the starter templates. Never overwrites written text. */
class FillLegalPages extends Command
{
    protected $signature = 'lms:legal-template {--locale=tr : Language of the starter text (tr or en)}';

    protected $description = 'Fill empty privacy policy and terms of use pages from the starter templates';

    public function handle(): int
    {
        app()->setLocale($this->option('locale') === 'en' ? 'en' : 'tr');

        foreach (LegalPages::keys() as $page) {
            if (LegalPages::published($page)) {
                $this->line("{$page}: already has text, left unchanged");

                continue;
            }
            LegalPages::save($page, LegalPages::template($page));
            $this->info("{$page}: filled from the template");
        }

        return self::SUCCESS;
    }
}
