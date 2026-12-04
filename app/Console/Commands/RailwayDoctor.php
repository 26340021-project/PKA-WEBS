<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class RailwayDoctor extends Command
{
    protected $signature = 'railway:doctor {--strict : Return a failure when warnings remain}';

    protected $description = 'Check Railway production configuration without changing the database';

    private int $failures = 0;

    private int $warnings = 0;

    public function handle(): int
    {
        $this->info('Railway deployment readiness (read-only)');

        $this->check(
            config('app.env') === 'production',
            'APP_ENV',
            'Set APP_ENV=production in Railway Variables.',
        );
        $this->check(
            ! config('app.debug'),
            'APP_DEBUG',
            'Set APP_DEBUG=false in Railway Variables.',
        );
        $this->check(
            filled(config('app.key')),
            'APP_KEY',
            'Set the existing Laravel APP_KEY in Railway. Do not rotate it for an existing database.',
        );
        $this->check(
            str_starts_with((string) config('app.url'), 'https://'),
            'APP_URL',
            'Set APP_URL to the public https:// domain.',
        );

        $this->check(
            extension_loaded('pdo_pgsql'),
            'pdo_pgsql',
            'Use a Railway PHP runtime that includes the PostgreSQL PDO extension.',
        );

        $usesPostgres = config('database.default') === 'pgsql';
        $this->check(
            $usesPostgres,
            'DB_CONNECTION',
            'Set DB_CONNECTION=pgsql and add a Railway reference variable DATABASE_URL from the PostgreSQL service.',
        );

        $databaseConnected = false;
        if ($usesPostgres && extension_loaded('pdo_pgsql')) {
            try {
                $pdo = DB::connection()->getPdo();
                $databaseConnected = $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'pgsql';
                $this->check(
                    $databaseConnected,
                    'PostgreSQL connection',
                    'Confirm DATABASE_URL references the Railway PostgreSQL service and that the service is running.',
                );
            } catch (Throwable) {
                $this->check(
                    false,
                    'PostgreSQL connection',
                    'Confirm DATABASE_URL references the Railway PostgreSQL service and that the service is running.',
                );
            }
        }

        if ($databaseConnected) {
            $this->checkMigrations();
        } else {
            $this->line('<comment>[SKIP]</comment> Migration status (requires a reachable PostgreSQL database).');
        }

        $turnstileReady = filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'));
        $this->check(
            $turnstileReady,
            'Turnstile',
            'Set TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY in Railway Variables.',
        );

        $mailReady = ! in_array(config('mail.default'), ['log', 'array'], true);
        $this->check(
            $mailReady,
            'Email transport',
            'Configure a real MAIL_MAILER and its credentials; log and array mailers do not deliver email.',
            warning: true,
        );

        $this->checkPrivateStorage();

        $this->newLine();
        $this->line("Checks: {$this->failures} errors, {$this->warnings} warnings.");
        $this->comment('This command never applies migrations or changes Railway variables.');

        return $this->failures > 0 || ($this->option('strict') && $this->warnings > 0)
            ? self::FAILURE
            : self::SUCCESS;
    }

    private function checkMigrations(): void
    {
        try {
            $migrationFiles = array_keys(app('migrator')->getMigrationFiles(database_path('migrations')));
            $ranMigrations = Schema::hasTable('migrations')
                ? DB::table('migrations')->pluck('migration')->all()
                : [];
            $pendingCount = count(array_diff($migrationFiles, $ranMigrations));

            $this->check(
                $pendingCount === 0,
                'Database migrations',
                $pendingCount > 0
                    ? "{$pendingCount} migration(s) are pending. Back up PostgreSQL, then run php artisan migrate --force."
                    : '',
            );
        } catch (Throwable) {
            $this->check(
                false,
                'Database migrations',
                'Check database access and migration table permissions before deploying.',
            );
        }
    }

    private function checkPrivateStorage(): void
    {
        $disk = (string) config('filesystems.private', 'local');
        $diskConfig = config("filesystems.disks.{$disk}");
        $isConfigured = is_array($diskConfig);

        $this->check(
            $isConfigured,
            'Private file disk',
            "Set PRIVATE_FILESYSTEM_DISK to a configured disk (currently: {$disk}).",
        );

        if (! $isConfigured) {
            return;
        }

        if (($diskConfig['driver'] ?? null) === 's3') {
            $this->check(
                filled($diskConfig['bucket'] ?? null)
                    && filled($diskConfig['key'] ?? null)
                    && filled($diskConfig['secret'] ?? null),
                'Object storage',
                'Configure AWS_BUCKET, AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, and AWS_DEFAULT_REGION.',
            );

            return;
        }

        if (($diskConfig['driver'] ?? null) === 'local') {
            $root = $diskConfig['root'] ?? storage_path('app/private');
            $this->check(
                is_dir($root) && is_writable($root),
                'Private storage directory',
                "Ensure the Railway service can write to {$root}.",
            );
            $volumePath = config('filesystems.railway_volume_path');
            $normalizedRoot = rtrim(str_replace('\\', '/', $root), '/');
            $normalizedVolumePath = is_string($volumePath)
                ? rtrim(str_replace('\\', '/', $volumePath), '/')
                : '';
            $this->check(
                $normalizedVolumePath !== ''
                    && ($normalizedRoot === $normalizedVolumePath
                        || str_starts_with($normalizedRoot, $normalizedVolumePath.'/')),
                'Persistent file storage',
                "Attach a Railway Volume at {$root}, or configure durable object storage. Local uploads are lost on redeploy otherwise.",
                warning: true,
            );

            return;
        }

        $this->check(
            false,
            'Private storage driver',
            "The configured {$disk} disk is not currently supported by the Railway readiness check.",
        );
    }

    private function check(bool $passed, string $label, string $action, bool $warning = false): void
    {
        if ($passed) {
            $this->line("<info>[OK]</info> {$label}");

            return;
        }

        if ($warning) {
            $this->warnings++;
            $this->line("<comment>[WARN]</comment> {$label}: {$action}");

            return;
        }

        $this->failures++;
        $this->line("<error>[FIX]</error> {$label}: {$action}");
    }
}
