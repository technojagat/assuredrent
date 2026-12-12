<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MigrationStatusInspector;
use App\Support\AdminAccess;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * add/update by tanmay das 11-12-26: Super-Admin-only page that lists database migrations not yet run on this
 * server's database and runs (or previews) one chosen migration file at a time. Built for shared hosting where
 * `php artisan migrate` cannot be run over SSH. Never runs a plain `migrate` (always --path to a single file) and
 * never offers rollback / fresh / reset. Every action is appended to storage/logs/migrations-runner.log (a file,
 * not a table, so the audit log itself never needs a migration).
 */
class MigrationRunnerController extends Controller
{
    /** Strict migration filename: date prefix + snake-case name, nothing else (no paths, no dots). */
    private const FILE_PATTERN = '/^[0-9]{4}_[0-9]{2}_[0-9]{2}_[0-9]{6}_[A-Za-z0-9_]+\.php$/';

    private const LOCK_KEY = 'admin-migration-runner';
    private const MAX_OUTPUT = 20000;   // chars of command output kept in the flash / log
    private const LOG_LIMIT = 20;       // audit entries shown on the page

    public function index(Request $request)
    {
        $this->ensureSuperAdmin();

        $migrator = $this->migrator();
        $ranRows = collect();
        $repositoryExists = $migrator->repositoryExists();
        $ran = $repositoryExists ? $migrator->getRepository()->getRan() : [];
        $ranSet = array_flip($ran);

        // add/update by tanmay das 11-12-26: each pending file also gets an "Applied?" status (pretend + schema check)
        $inspector = new MigrationStatusInspector($migrator);
        $pending = [];
        foreach ($migrator->getMigrationFiles([$this->migrationsDir()]) as $name => $path) {
            if (isset($ranSet[$name])) {
                continue;
            }
            $pending[] = [
                'file'     => $name . '.php',
                'date'     => $this->dateFromName($name),
                'size'     => @filesize($path) ?: 0,
                'modified' => @filemtime($path) ?: null,
                'check'    => $repositoryExists ? $inspector->inspect($path) : null,
            ];
        }
        $appliedCount = count(array_filter($pending, fn ($p) => ($p['check']['status'] ?? null) === MigrationStatusInspector::APPLIED));

        if ($repositoryExists) {
            $ranRows = DB::table(config('database.migrations.table', 'migrations'))
                ->orderByDesc('id')->limit(20)->get(['migration', 'batch']);
        }

        $connection = DB::connection();

        return view('admin.system.migrations', [
            'pending'          => $pending,
            'appliedCount'     => $appliedCount,
            'ranRows'          => $ranRows,
            'ranCount'         => count($ran),
            'repositoryExists' => $repositoryExists,
            'connectionName'   => $connection->getName(),
            'databaseName'     => $connection->getDatabaseName(),
            'appEnv'           => app()->environment(),
            'auditLog'         => $this->readAuditLog(),
        ]);
    }

    /** Show the SQL a migration would run (`migrate --pretend`), without touching the database. */
    public function preview(Request $request)
    {
        return $this->execute($request, true);
    }

    /** Run exactly one pending migration file. */
    public function run(Request $request)
    {
        return $this->execute($request, false);
    }

    private function execute(Request $request, bool $pretend)
    {
        $this->ensureSuperAdmin();

        $request->validate([
            'migration' => ['required', 'string', 'max:255'],
            'confirm'   => [$pretend ? 'nullable' : 'required', 'string', 'max:255'],
        ]);

        $file = (string) $request->input('migration');
        $action = $pretend ? 'preview' : 'run';

        $error = $this->validateFile($file);
        if ($error === null && !$pretend && trim((string) $request->input('confirm')) !== $file) {
            $error = 'Confirmation text does not match the migration filename. Nothing was run.';
        }
        if ($error !== null) {
            $this->audit($request, $action, $file, false, $error);
            return back()->with('migration_result', [
                'action' => $action, 'file' => $file, 'success' => false, 'output' => $error,
            ]);
        }

        @set_time_limit(300);

        // file store: works even when the cache / cache_locks tables are missing or are themselves pending
        $lock = Cache::store('file')->lock(self::LOCK_KEY, 300);
        if (!$lock->get()) {
            $msg = 'Another migration action is already running. Wait for it to finish and try again.';
            $this->audit($request, $action, $file, false, $msg);
            return back()->with('migration_result', [
                'action' => $action, 'file' => $file, 'success' => false, 'output' => $msg,
            ]);
        }

        $success = false;
        try {
            $params = ['--path' => 'database/migrations/' . $file, '--force' => true];
            if ($pretend) {
                $params['--pretend'] = true;
            }
            $exitCode = Artisan::call('migrate', $params);
            $output = trim(Artisan::output());
            $success = $exitCode === 0;

            // A real run only counts when the file is now recorded in the migrations table.
            if (!$pretend && $success && $this->isPending($file)) {
                $success = false;
                $output .= "\n\n[runner] The command finished but the migration is still not recorded as ran.";
            }
            if ($output === '') {
                $output = $pretend ? 'No SQL would be executed.' : 'Command finished with no output.';
            }
        } catch (\Throwable $e) {
            Log::error('Admin migration runner failed', [
                'action' => $action, 'migration' => $file, 'error' => $e->getMessage(), 'exception' => $e,
            ]);
            $output = 'Error: ' . $e->getMessage();
        } finally {
            $lock->release();
        }

        $output = $this->truncate($output);
        $this->audit($request, $action, $file, $success, $output);

        return back()->with('migration_result', [
            'action' => $action, 'file' => $file, 'success' => $success, 'output' => $output,
        ]);
    }

    /**
     * add/update by tanmay das 11-12-26: record one pending migration as ran (row in `migrations`) WITHOUT executing
     * it -- for databases built from an SQL dump where the change is already there. Typed confirmation required.
     */
    public function markRan(Request $request)
    {
        $this->ensureSuperAdmin();
        $request->validate([
            'migration' => ['required', 'string', 'max:255'],
            'confirm'   => ['required', 'string', 'max:255'],
        ]);

        $file = (string) $request->input('migration');
        $error = $this->validateFile($file);
        if ($error === null && trim((string) $request->input('confirm')) !== $file) {
            $error = 'Confirmation text does not match the migration filename. Nothing was marked.';
        }
        if ($error !== null) {
            $this->audit($request, 'mark', $file, false, $error);
            return back()->with('migration_result', ['action' => 'mark', 'file' => $file, 'success' => false, 'output' => $error]);
        }

        $lock = Cache::store('file')->lock(self::LOCK_KEY, 120);
        if (!$lock->get()) {
            $msg = 'Another migration action is already running. Wait for it to finish and try again.';
            $this->audit($request, 'mark', $file, false, $msg);
            return back()->with('migration_result', ['action' => 'mark', 'file' => $file, 'success' => false, 'output' => $msg]);
        }

        try {
            // status at the moment of marking, kept in the audit log
            $check = (new MigrationStatusInspector($this->migrator()))->inspect($this->migrationsDir() . DIRECTORY_SEPARATOR . $file);
            $batch = $this->markAsRan([$file]);
            $success = true;
            $output = "Recorded as ran in batch $batch (not executed). Status at the time: {$check['label']}.";
        } catch (\Throwable $e) {
            Log::error('Admin migration runner: mark as ran failed', ['migration' => $file, 'error' => $e->getMessage(), 'exception' => $e]);
            $success = false;
            $output = 'Error: ' . $e->getMessage();
        } finally {
            $lock->release();
        }

        $this->audit($request, 'mark', $file, $success, $output);
        return back()->with('migration_result', ['action' => 'mark', 'file' => $file, 'success' => $success, 'output' => $output]);
    }

    /**
     * add/update by tanmay das 11-12-26: mark every pending migration that is "Already applied" right now as ran.
     * The list is recomputed here (the client sends no file list); confirmation text must be "MARK ALL".
     */
    public function markAllApplied(Request $request)
    {
        $this->ensureSuperAdmin();
        $request->validate(['confirm' => ['required', 'string', 'max:50']]);

        $label = 'all "Already applied"';
        if (trim((string) $request->input('confirm')) !== 'MARK ALL') {
            $msg = 'Confirmation text must be MARK ALL. Nothing was marked.';
            $this->audit($request, 'mark-all', $label, false, $msg);
            return back()->with('migration_result', ['action' => 'mark-all', 'file' => $label, 'success' => false, 'output' => $msg]);
        }
        if (!$this->migrator()->repositoryExists()) {
            $msg = 'The migrations table does not exist on this database.';
            $this->audit($request, 'mark-all', $label, false, $msg);
            return back()->with('migration_result', ['action' => 'mark-all', 'file' => $label, 'success' => false, 'output' => $msg]);
        }

        @set_time_limit(300);
        $lock = Cache::store('file')->lock(self::LOCK_KEY, 300);
        if (!$lock->get()) {
            $msg = 'Another migration action is already running. Wait for it to finish and try again.';
            $this->audit($request, 'mark-all', $label, false, $msg);
            return back()->with('migration_result', ['action' => 'mark-all', 'file' => $label, 'success' => false, 'output' => $msg]);
        }

        $files = [];
        try {
            $migrator = $this->migrator();
            $ranSet = array_flip($migrator->getRepository()->getRan());
            $inspector = new MigrationStatusInspector($migrator);
            foreach ($migrator->getMigrationFiles([$this->migrationsDir()]) as $name => $path) {
                if (!isset($ranSet[$name]) && $inspector->inspect($path)['status'] === MigrationStatusInspector::APPLIED) {
                    $files[] = $name . '.php';
                }
            }

            if (!$files) {
                $success = true;
                $output = 'No pending migration is classified "Already applied". Nothing was marked.';
            } else {
                $batch = $this->markAsRan($files);
                $success = true;
                $output = 'Recorded ' . count($files) . " migration(s) as ran in batch $batch (not executed):\n" . implode("\n", $files);
            }
        } catch (\Throwable $e) {
            Log::error('Admin migration runner: mark all failed', ['error' => $e->getMessage(), 'exception' => $e]);
            $success = false;
            $output = 'Error: ' . $e->getMessage();
        } finally {
            $lock->release();
        }

        foreach ($success ? $files : [] as $file) {
            $this->audit($request, 'mark', $file, true, 'Marked as ran by "Mark all Already applied" (not executed).');
        }
        $this->audit($request, 'mark-all', $label, $success, $output);

        return back()->with('migration_result', ['action' => 'mark-all', 'file' => $label, 'success' => $success, 'output' => $this->truncate($output)]);
    }

    /** Insert rows into `migrations` (one new batch for the whole call), inside a transaction. Returns the batch. */
    private function markAsRan(array $files): int
    {
        $repo = $this->migrator()->getRepository();
        $table = config('database.migrations.table', 'migrations');

        return DB::transaction(function () use ($files, $repo, $table) {
            $batch = $repo->getNextBatchNumber();
            foreach ($files as $file) {
                $name = substr($file, 0, -4);
                if (!DB::table($table)->where('migration', $name)->exists()) {
                    $repo->log($name, $batch);
                }
            }
            return $batch;
        });
    }

    /** Returns an error message, or null when the file is a valid, existing, still-pending migration. */
    private function validateFile(string $file): ?string
    {
        if ($file !== basename($file) || !preg_match(self::FILE_PATTERN, $file)) {
            return 'Invalid migration filename.';
        }
        if (!is_file($this->migrationsDir() . DIRECTORY_SEPARATOR . $file)) {
            return 'Migration file not found in database/migrations.';
        }
        if (!$this->migrator()->repositoryExists()) {
            return 'The migrations table does not exist on this database.';
        }
        if (!$this->isPending($file)) {
            return 'This migration has already been run. Nothing was done.';
        }
        return null;
    }

    private function isPending(string $file): bool
    {
        $name = substr($file, 0, -4);
        return !DB::table(config('database.migrations.table', 'migrations'))->where('migration', $name)->exists();
    }

    private function ensureSuperAdmin(): void
    {
        if (!AdminAccess::isSuperAdmin(auth()->user())) {
            abort(403, 'Only the Super Admin can manage database migrations.');
        }
    }

    private function migrator(): Migrator
    {
        return app('migrator');
    }

    private function migrationsDir(): string
    {
        return database_path('migrations');
    }

    /** "2026_12_11_000100_create_x" -> "11 Dec 2026, 00:01:00" */
    private function dateFromName(string $name): ?string
    {
        if (!preg_match('/^(\d{4})_(\d{2})_(\d{2})_(\d{2})(\d{2})(\d{2})_/', $name, $m)) {
            return null;
        }
        try {
            return \Carbon\Carbon::create($m[1], $m[2], $m[3], $m[4], $m[5], $m[6])->format('d M Y, H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function truncate(string $text): string
    {
        return mb_strlen($text) > self::MAX_OUTPUT
            ? mb_substr($text, 0, self::MAX_OUTPUT) . "\n... [output truncated]"
            : $text;
    }

    private function auditPath(): string
    {
        return storage_path('logs/migrations-runner.log');
    }

    /** Append one JSON line per action (who, what, result, output, ip, time). */
    private function audit(Request $request, string $action, string $file, bool $success, string $output): void
    {
        $user = auth()->user();
        $entry = [
            'time'      => now()->toDateTimeString(),
            'admin_id'  => $user?->id,
            'admin'     => $user?->name ?? $user?->email,
            'action'    => $action,
            'migration' => mb_substr($file, 0, 255),
            'success'   => $success,
            'ip'        => $request->ip(),
            'output'    => mb_substr($output, 0, 4000),
        ];
        try {
            File::append($this->auditPath(), json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
        } catch (\Throwable $e) {
            Log::warning('Could not write migrations-runner.log', ['error' => $e->getMessage()]);
        }
    }

    /** Last LOG_LIMIT audit entries, newest first. Reads only the file's tail so it stays cheap. */
    private function readAuditLog(): array
    {
        $path = $this->auditPath();
        if (!is_file($path)) {
            return [];
        }
        $size = filesize($path);
        $fh = @fopen($path, 'rb');
        if (!$fh) {
            return [];
        }
        $chunk = 200 * 1024;
        if ($size > $chunk) {
            fseek($fh, -$chunk, SEEK_END);
        }
        $data = stream_get_contents($fh);
        fclose($fh);

        $lines = array_filter(explode("\n", (string) $data));
        $entries = [];
        foreach (array_reverse($lines) as $line) {
            $row = json_decode(trim($line), true);
            if (is_array($row) && isset($row['action'])) {
                $entries[] = $row;
            }
            if (count($entries) >= self::LOG_LIMIT) {
                break;
            }
        }
        return $entries;
    }
}
