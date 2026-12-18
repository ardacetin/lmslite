<?php

namespace App\Console\Commands;

use Dotenv\Dotenv;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

/**
 * Runs after every `composer install` (see composer.json "post-install-cmd").
 *
 * Hosting platforms such as Hostinger run `composer install` after each Git deployment; this
 * command then migrates the database and rebuilds caches. It only acts when the deployment's
 * .env contains LMS_AUTO_DEPLOY=true, so local and CI installs are untouched.
 *
 * Steps run in-process (no proc_open needed). Cached config is cleared first, and the cache
 * commands rebuild from fresh configuration.
 */
class PostDeploy extends Command
{
    protected $signature = 'lms:post-deploy {--force : Run even when LMS_AUTO_DEPLOY is not set}';

    protected $description = 'Migrate, seed roles (and demo data once), backfill points once and rebuild caches after a deployment';

    public function handle(): int
    {
        $env = $this->readEnv();

        if (! $this->option('force') && ! $this->flag($env, 'LMS_AUTO_DEPLOY')) {
            $this->line('lms:post-deploy skipped (LMS_AUTO_DEPLOY is not enabled).');

            return self::SUCCESS;
        }

        // File-based caches first; the database cache table may not exist before migrating.
        $this->artisan('config:clear');
        $this->artisan('route:clear');
        $this->artisan('view:clear');
        $this->artisan('migrate', '--force');
        $this->artisan('db:seed', '--class=RoleSeeder', '--force');

        $marker = storage_path('app/.demo-seeded');
        if ($this->flag($env, 'LMS_SEED_DEMO') && ! file_exists($marker)) {
            $this->artisan('db:seed', '--class=DemoSeeder', '--force');
            file_put_contents($marker, now()->toIso8601String());
        }

        // Demo installations created before the blog existed get its demo posts once.
        $blogMarker = storage_path('app/.demo-seeded-blog');
        if ($this->flag($env, 'LMS_SEED_DEMO') && ! file_exists($blogMarker)) {
            $this->artisan('db:seed', '--class=BlogDemoSeeder', '--force');
            file_put_contents($blogMarker, now()->toIso8601String());
        }

        // Points for progress made before points existed, on the first deployment with points on.
        $this->artisan('lms:backfill-points', '--once');

        $this->artisan('cache:clear');
        $this->artisan('storage:link');
        $this->artisan('config:cache');
        $this->artisan('route:cache');
        $this->artisan('view:cache');

        $this->info('lms:post-deploy finished.');

        return self::SUCCESS;
    }

    /** @return array<string, string|null> */
    protected function readEnv(): array
    {
        $path = base_path('.env');

        return is_file($path) ? Dotenv::parse((string) file_get_contents($path)) : [];
    }

    protected function flag(array $env, string $key): bool
    {
        return filter_var($env[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    protected function artisan(string $command, string ...$options): void
    {
        $this->line('> php artisan '.$command.' '.implode(' ', $options));

        $parameters = [];
        foreach ($options as $option) {
            [$key, $value] = array_pad(explode('=', $option, 2), 2, true);
            $parameters[$key] = $value;
        }

        // In-process: works on hosts where proc_open/exec are disabled.
        $exit = Artisan::call($command, $parameters, $this->output);
        if ($exit !== 0) {
            throw new RuntimeException('Step failed: php artisan '.$command);
        }
    }
}
