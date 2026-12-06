<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * add/update by tanmay das 24-10-26: queue worker + scheduler without the command line.
 *
 * The live server is FTP-only: nobody can run `php artisan queue:work` or set up the cron that
 * `schedule:run` needs, so queued jobs never left the `jobs` table and the scheduled income-verification
 * commands never ran. This does that work from PHP, triggered by normal site traffic
 * (App\Http\Middleware\RunBackgroundTasks, after the response has been sent) and by the
 * /queue-work and /schedule-work URLs.
 *
 * Artisan::call() below is a PHP function call inside the running request -- it does not need SSH.
 *
 * What runs, matching the schedule in bootstrap/app.php:
 *   - queued jobs in the `jobs` table           -> every tick, only when there are any
 *   - income-verification:sync   (every minute) -> at most once a minute
 *   - income-verification:expire (daily 23:55)  -> at most once an hour (it only touches rows past their
 *                                                  7 days, so running it more often just expires them on time)
 *   - income-verification:send-reminders (daily 09:00) -> once a day, on the first tick after 09:00
 *                                                  (each verification is reminded once: reminder_sent_at)
 *   - kyc:backfill-dob           (hourly)       -> date of birth from Didit for KYC rows missing it, 10 per run
 */
class BackgroundRunner
{
    /** a tick never runs more often than this, however busy the site is */
    public const TICK_SECONDS = 60;

    public static function enabled(): bool
    {
        // on by default everywhere except local dev; WEB_RUNNER=true/false in .env overrides (read through config so
        // it still works after config:cache)
        $setting = config('app.web_runner');
        if ($setting !== null && $setting !== '') {
            return filter_var($setting, FILTER_VALIDATE_BOOLEAN);
        }

        return !app()->environment('local');
    }

    /**
     * Run whatever is due. $force skips the per-task intervals (used by the manual URLs).
     *
     * @return array<string, string> what ran, for the manual URLs and the log
     */
    public static function tick(bool $force = false): array
    {
        $lock = Cache::lock('bg-runner:lock', 300);
        if (!$lock->get()) {
            return ['skipped' => 'another run is in progress'];
        }

        @set_time_limit(180);
        @ignore_user_abort(true);

        $done = [];
        try {
            $done['queue'] = self::runQueue();

            if ($force || self::due('iv-sync', 60)) {
                $done['income-verification:sync'] = self::command('income-verification:sync');
            }
            if ($force || self::due('iv-expire', 3600)) {
                $done['income-verification:expire'] = self::command('income-verification:expire');
            }
            if ($force || (now()->hour >= 9 && self::due('iv-reminders:' . now()->toDateString(), 2 * 86400))) {
                $done['income-verification:send-reminders'] = self::command('income-verification:send-reminders');
            }
            // add/update by tanmay das 04-12-26: encrypt Inverite credentials saved as plain text before 04-12-26
            // (live has no SSH to run the migration's PHP part; this is a no-op once they are all encrypted)
            if ($force || self::due('iv-credentials', 3600)) {
                try {
                    $done['iv-credentials'] = 'encrypted ' . \App\Support\IncomeVerificationCredentials::encryptExisting() . ' row(s)';
                } catch (\Throwable $e) {
                    report($e);
                    $done['iv-credentials'] = 'failed: ' . $e->getMessage();
                }
            }
            // add/update by tanmay das 30-11-26: date of birth from Didit for older KYC rows, hourly, a few at a time
            if ($force || self::due('kyc-dob', 3600)) {
                $done['kyc:backfill-dob'] = self::command('kyc:backfill-dob', ['--limit' => 10]);
            }
        } finally {
            $lock->release();
        }

        return $done;
    }

    /** process queued jobs from the `jobs` table until it is empty (or ~45 s) */
    private static function runQueue(): string
    {
        if (config('queue.default') !== 'database') {
            return 'not needed (queue driver: ' . config('queue.default') . ')';
        }

        $pending = DB::table(config('queue.connections.database.table', 'jobs'))
            ->where('available_at', '<=', now()->getTimestamp())
            ->whereNull('reserved_at')
            ->count();
        if ($pending === 0) {
            return 'no pending jobs';
        }

        try {
            Artisan::call('queue:work', [
                '--stop-when-empty' => true,
                '--max-time'        => 45,
                '--tries'           => 3,
                '--timeout'         => 40,
            ]);
            $left = DB::table(config('queue.connections.database.table', 'jobs'))->count();

            return "processed (pending before: $pending, left now: $left)";
        } catch (Throwable $e) {
            Log::error('Background runner: queue failed', ['error' => $e->getMessage()]);

            return 'error: ' . $e->getMessage();
        }
    }

    private static function command(string $name, array $parameters = []): string
    {
        try {
            $code = Artisan::call($name, $parameters);

            return $code === 0 ? 'ok' : 'exit code ' . $code;
        } catch (Throwable $e) {
            Log::error('Background runner: command failed', ['command' => $name, 'error' => $e->getMessage()]);

            return 'error: ' . $e->getMessage();
        }
    }

    /** true (and marked as run) when $key has not run in the last $seconds -- atomic, so two requests can't both win */
    private static function due(string $key, int $seconds): bool
    {
        return Cache::add('bg-runner:' . $key, now()->getTimestamp(), $seconds);
    }
}
