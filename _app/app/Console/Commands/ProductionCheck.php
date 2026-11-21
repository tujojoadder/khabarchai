<?php

namespace App\Console\Commands;

use App\Support\StoredStatistics;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductionCheck extends Command
{
    protected $signature = 'production:check';

    protected $description = 'Check deployment prerequisites without exposing credentials';

    public function handle(): int
    {
        $this->warn('Laravel 10 is end-of-life; passing these checks does not mean security support.');
        $checks = [
            'Requested Laravel 10 runtime (EOL)' => str_starts_with(app()->version(), '10.'),
            'Application outside document root' => ! str_starts_with(realpath(base_path()).DIRECTORY_SEPARATOR, realpath(public_path()).DIRECTORY_SEPARATOR),
            'Required payment/database extensions' => extension_loaded('curl') && extension_loaded('pdo_mysql') && extension_loaded('mbstring'),
            'APP_ENV is production' => app()->environment('production'),
            'Persistent rate-limit cache configured' => ! in_array(config('cache.default'), ['array', 'null'], true),
            'Explicit CORS origins configured' => ! in_array('*', config('cors.allowed_origins', []), true),
            'Explicit proxy addresses configured' => ! str_contains((string) config('app.trusted_proxies'), '*'),
            'APP_DEBUG disabled' => ! config('app.debug'),
            'HTTPS APP_URL' => str_starts_with((string) config('app.url'), 'https://'),
            'APP_KEY present' => (bool) config('app.key'),
            'PHP GD image decoder' => extension_loaded('gd'),
            'Secure HTTP-only session cookie' => config('session.secure') && config('session.http_only'),
            'Live SSLCommerz credentials present' => (bool) config('sslcommerz.apiCredentials.store_id') && (bool) config('sslcommerz.apiCredentials.store_password'),
            'Live gateway selected' => str_contains((string) config('sslcommerz.apiDomain'), 'securepay.sslcommerz.com'),
            'Mail transport configured for password reset' => ! in_array(config('mail.default'), ['log', 'array', null], true),
        ];
        $environmentFile = app()->environmentFilePath();
        if(config('push.enabled')){
            $checks['Browser push configured'] = \App\Services\NotificationDelivery::ready();
            $checks['Web Push crypto extensions'] = extension_loaded('openssl') && extension_loaded('curl') && extension_loaded('mbstring');
            $lastRun=\Illuminate\Support\Facades\Cache::get('notifications:last-run');
            $checks['Notification cron ran recently'] = $lastRun && \Carbon\Carbon::parse($lastRun)->greaterThan(now()->subMinutes(5));
        }
        if (is_file($environmentFile)) {
            $raw = file_get_contents($environmentFile);
            preg_match_all('/^([A-Z][A-Z0-9_]*)\s*=/m', $raw, $keys);
            $checks['Environment keys are not duplicated'] = count($keys[1]) === count(array_unique($keys[1]));
            $checks['Environment does not request production debug'] = ! preg_match('/^APP_DEBUG\s*=\s*["\']?(true|1)["\']?\s*$/mi', $raw);
        }
        try {
            $migrationNames = array_map(fn ($path) => basename($path, '.php'), glob(database_path('migrations/*.php')));
            $ran = DB::table('migrations')->pluck('migration')->all();
            $checks['All application migrations applied'] = count(array_diff($migrationNames, $ran)) === 0;
            $checks['Payout ledger matches frozen source orders'] = StoredStatistics::ledgerError() === null;
            $checks['Summary row exists'] = Schema::hasTable('platform_statistics') && DB::table('platform_statistics')->where('id', 1)->exists();
            $checks['All 24 summary triggers installed'] = DB::table('information_schema.triggers')->where('trigger_schema', DB::connection()->getDatabaseName())->where('trigger_name', 'like', 'kc_%')->count() === 24;
            $checks['Geography data present'] = Schema::hasTable('districts') && DB::table('districts')->whereNotNull('lat')->whereNotNull('lon')->exists();
            $checks['Legacy support images protected'] = ! DB::table('support_requests')->whereNotNull('image')->where('image', 'not like', 'support-private/%')->exists();
        } catch (\Throwable $e) {
            $checks['Database deployment prerequisites'] = false;
        }
        foreach ($checks as $label => $ok) {
            $this->line(($ok ? 'PASS ' : 'FAIL ').$label);
        }
        $this->warn('Checks do not prove real gateway settlement, SMTP delivery, cron execution, web-server upload rules, production load capacity. Verify these in staging.');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
