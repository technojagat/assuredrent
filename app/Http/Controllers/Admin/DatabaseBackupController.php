<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

// add/update by tanmay das 01-08-26: rewritten to produce a phpMyAdmin-style .sql export
// (header banner, structure/data per table, then a separate "Indexes for dumped tables" /
// "AUTO_INCREMENT for dumped tables" / "Constraints for dumped tables" section, matching
// how phpMyAdmin's own SQL export is laid out) instead of mysqldump's inline-key format.
class DatabaseBackupController extends Controller
{
    /**
     * Kept well under MySQL's default max_allowed_packet (1 MB) -- some hosts run even
     * lower -- so a single batched INSERT from the dump never gets rejected outright.
     * Discovered by testing restore against this project's own dev DB: a 500-row batch
     * containing large JSON columns (income_verifications) hit "Got a packet bigger than
     * max_allowed_packet" and aborted the restore partway through.
     */
    private const MAX_STATEMENT_BYTES = 512 * 1024;

    /**
     * Generate the database backup to a temp file first, then send it as a regular
     * file download (real Content-Length header, needed for the frontend progress bar).
     */
    public function download(Request $request)
    {
        set_time_limit(600);

        $timestamp = now()->format('Ymd_His');
        $filename  = "database_backup_{$timestamp}.sql";
        $tempDir   = storage_path('app/backups');
        $tempPath  = $tempDir.DIRECTORY_SEPARATOR.$filename;

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        try {
            $this->writeBackup($tempPath);
        } catch (\Throwable $e) {
            Log::error('Database backup generation failed', ['error' => $e->getMessage()]);
            if (file_exists($tempPath)) {
                @unlink($tempPath);
            }
            abort(500, 'Failed to generate database backup.');
        }

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/sql',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Restore the database from an uploaded .sql file. This is destructive: every
     * existing table is dropped first (foreign key checks disabled) so the dump's
     * CREATE TABLE statements -- which don't include DROP TABLE IF EXISTS, since the
     * export in writeBackup() never emits one -- can run cleanly, then every statement
     * in the file is executed in order. There is no undo; the admin UI must confirm
     * before calling this.
     */
    public function restore(Request $request)
    {
        set_time_limit(600);

        $request->validate([
            'backup_file' => ['required', 'file', 'max:40960', 'mimetypes:text/plain,text/x-sql,application/sql,application/octet-stream'],
        ]);

        $file = $request->file('backup_file');
        if (strtolower($file->getClientOriginalExtension()) !== 'sql') {
            return response()->json(['message' => 'The backup file must have a .sql extension.'], 422);
        }

        $sql = file_get_contents($file->getRealPath());
        if ($sql === false || trim($sql) === '') {
            return response()->json(['message' => 'The uploaded backup file is empty or unreadable.'], 422);
        }

        $statements = $this->splitSqlStatements($sql);
        if (empty($statements)) {
            return response()->json(['message' => 'No SQL statements were found in the uploaded file.'], 422);
        }

        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');

            foreach ($this->getTables() as $table) {
                DB::statement("DROP TABLE IF EXISTS `{$table}`");
            }

            foreach ($statements as $statement) {
                $upper = strtoupper($statement);
                if (str_starts_with($upper, '--') || str_starts_with($upper, 'START TRANSACTION') || str_starts_with($upper, 'COMMIT')) {
                    continue;
                }
                $this->executeStatement($statement);
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        } catch (\Throwable $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            Log::error('Database restore failed', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => $e->getMessage().' -- the database may now be partially restored; restore a known-good backup to recover.',
            ], 500);
        }

        return response()->json(['message' => 'Database restored successfully from the uploaded backup.']);
    }

    /**
     * Splits a .sql file's contents into individual statements, tracking quote/backtick
     * state and `--` line comments character-by-character so a `;` inside a string value
     * (or a comment) doesn't end a statement early. Empty statements are dropped.
     */
    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $current = '';
        $length = strlen($sql);
        $inString = false;
        $stringChar = '';
        $inLineComment = false;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];

            if ($inLineComment) {
                if ($char === "\n") {
                    $inLineComment = false;
                }
                continue;
            }

            if ($inString) {
                $current .= $char;
                if ($char === '\\' && $i + 1 < $length) {
                    $current .= $sql[++$i];
                } elseif ($char === $stringChar) {
                    $inString = false;
                }
                continue;
            }

            if ($char === '-' && ($sql[$i + 1] ?? '') === '-') {
                $inLineComment = true;
                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $inString = true;
                $stringChar = $char;
                $current .= $char;
                continue;
            }

            if ($char === ';') {
                $trimmed = trim($current);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $current = '';
                continue;
            }

            $current .= $char;
        }

        $trimmed = trim($current);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }

    /**
     * Runs one statement, transparently re-batching it first if it's an oversized
     * multi-row INSERT (see MAX_STATEMENT_BYTES) so it can't be rejected by the server's
     * max_allowed_packet regardless of how large the batches were when the dump was made.
     */
    private function executeStatement(string $statement): void
    {
        if (strlen($statement) > self::MAX_STATEMENT_BYTES && stripos($statement, 'INSERT INTO') === 0) {
            foreach ($this->splitInsertByByteSize($statement) as $chunk) {
                DB::unprepared($chunk);
            }

            return;
        }

        DB::unprepared($statement);
    }

    /**
     * Re-batches "INSERT INTO `t` (`a`,`b`) VALUES (...),(...),...;" into several smaller
     * INSERT statements, each kept under MAX_STATEMENT_BYTES. Falls back to running the
     * statement unmodified if it doesn't match the expected single-table-insert shape.
     *
     * @return array<string>
     */
    private function splitInsertByByteSize(string $statement): array
    {
        if (! preg_match('/^(INSERT INTO\s+`[^`]+`\s*\([^)]*\)\s*VALUES\s*)(.*)$/is', $statement, $m)) {
            return [$statement];
        }

        $prefix = rtrim($m[1]);
        $tuples = $this->splitTopLevelTuples($m[2]);

        if (count($tuples) <= 1) {
            return [$statement];
        }

        $chunks = [];
        $currentTuples = [];
        $currentSize = strlen($prefix);

        foreach ($tuples as $tuple) {
            $tupleSize = strlen($tuple) + 2; // ",\n" separator
            if ($currentTuples !== [] && ($currentSize + $tupleSize) > self::MAX_STATEMENT_BYTES) {
                $chunks[] = $prefix."\n".implode(",\n", $currentTuples).';';
                $currentTuples = [];
                $currentSize = strlen($prefix);
            }
            $currentTuples[] = $tuple;
            $currentSize += $tupleSize;
        }

        if ($currentTuples !== []) {
            $chunks[] = $prefix."\n".implode(",\n", $currentTuples).';';
        }

        return $chunks;
    }

    /**
     * Splits an INSERT's "(...), (...), (...)" values list into individual "(...)" tuples,
     * tracking paren depth and quote state so commas/parens inside string values don't
     * confuse the boundaries.
     *
     * @return array<string>
     */
    private function splitTopLevelTuples(string $text): array
    {
        $tuples = [];
        $depth = 0;
        $current = '';
        $inString = false;
        $stringChar = '';
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];

            if ($inString) {
                $current .= $char;
                if ($char === '\\' && $i + 1 < $length) {
                    $current .= $text[++$i];
                } elseif ($char === $stringChar) {
                    $inString = false;
                }
                continue;
            }

            if ($char === "'" || $char === '"') {
                $inString = true;
                $stringChar = $char;
                $current .= $char;
                continue;
            }

            if ($char === '(') {
                $depth++;
                $current .= $char;
                continue;
            }

            if ($char === ')') {
                $depth--;
                $current .= $char;
                if ($depth === 0) {
                    $tuples[] = $current;
                    $current = '';
                }
                continue;
            }

            if ($depth === 0) {
                continue; // skip separators (commas/whitespace) between tuples
            }

            $current .= $char;
        }

        return $tuples;
    }

    /**
     * Writes a phpMyAdmin-style SQL dump: header banner, then for every table its
     * structure + data, then all indexes, then all AUTO_INCREMENT values, then all
     * foreign key constraints, then a footer -- same section order phpMyAdmin uses.
     */
    private function writeBackup(string $tempPath): void
    {
        $handle = fopen($tempPath, 'w');
        if (! $handle) {
            throw new \RuntimeException('Unable to open temp file for writing.');
        }

        $database = config('database.connections.mysql.database');
        $host = config('database.connections.mysql.host');
        $serverVersion = DB::selectOne('SELECT VERSION() as v')->v;
        $generationTime = now()->format('M d, Y \a\t h:i A');

        fwrite($handle, "-- phpMyAdmin SQL Dump\n");
        fwrite($handle, "-- version 5.2.1\n");
        fwrite($handle, "-- https://www.phpmyadmin.net/\n");
        fwrite($handle, "--\n");
        fwrite($handle, "-- Host: {$host}\n");
        fwrite($handle, "-- Generation Time: {$generationTime}\n");
        fwrite($handle, "-- Server version: {$serverVersion}\n");
        fwrite($handle, '-- PHP Version: '.PHP_VERSION."\n\n");
        fwrite($handle, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
        fwrite($handle, "START TRANSACTION;\n");
        fwrite($handle, "SET time_zone = \"+00:00\";\n\n\n");
        fwrite($handle, "/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;\n");
        fwrite($handle, "/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;\n");
        fwrite($handle, "/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;\n");
        fwrite($handle, "/*!40101 SET NAMES utf8mb4 */;\n\n");
        fwrite($handle, "--\n-- Database: `{$database}`\n--\n");

        $tables = $this->getTables();
        $tableColumnLines = [];

        // Structure + data for every table
        foreach ($tables as $table) {
            fwrite($handle, "\n-- --------------------------------------------------------\n\n");
            fwrite($handle, "--\n-- Table structure for table `{$table}`\n--\n\n");

            [$columnLines, $suffix, $rawColumnLines] = $this->buildCreateTableParts($table);
            $tableColumnLines[$table] = $rawColumnLines;

            fwrite($handle, "CREATE TABLE `{$table}` (\n");
            fwrite($handle, implode("\n", $columnLines)."\n");
            fwrite($handle, "){$suffix};\n");

            if (DB::table($table)->count() > 0) {
                fwrite($handle, "\n--\n-- Dumping data for table `{$table}`\n--\n\n");
                $this->writeTableData($handle, $table);
            }
        }

        // Indexes (PRIMARY/UNIQUE/regular), separated from CREATE TABLE like phpMyAdmin does
        fwrite($handle, "\n--\n-- Indexes for dumped tables\n--\n");
        foreach ($tables as $table) {
            $clauses = $this->buildIndexClauses($table);
            if (empty($clauses)) {
                continue;
            }
            fwrite($handle, "\n--\n-- Indexes for table `{$table}`\n--\n");
            fwrite($handle, "ALTER TABLE `{$table}`\n");
            fwrite($handle, '  '.implode(",\n  ", $clauses).";\n");
        }

        // AUTO_INCREMENT starting values
        fwrite($handle, "\n--\n-- AUTO_INCREMENT for dumped tables\n--\n");
        foreach ($tables as $table) {
            $clause = $this->buildAutoIncrementClause($table, $tableColumnLines[$table]);
            if (! $clause) {
                continue;
            }
            fwrite($handle, "\n--\n-- AUTO_INCREMENT for table `{$table}`\n--\n");
            fwrite($handle, "ALTER TABLE `{$table}`\n");
            fwrite($handle, "  {$clause}\n");
        }

        // Foreign key constraints
        $fkByTable = $this->foreignKeysByTable();
        if (! empty($fkByTable)) {
            fwrite($handle, "\n--\n-- Constraints for dumped tables\n--\n");
            foreach ($fkByTable as $table => $clauses) {
                fwrite($handle, "\n--\n-- Constraints for table `{$table}`\n--\n");
                fwrite($handle, "ALTER TABLE `{$table}`\n");
                fwrite($handle, '  '.implode(",\n  ", $clauses).";\n");
            }
        }

        fwrite($handle, "COMMIT;\n\n");
        fwrite($handle, "/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;\n");
        fwrite($handle, "/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;\n");
        fwrite($handle, "/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;\n");

        fclose($handle);
    }

    private function getTables(): array
    {
        return collect(DB::select('SHOW TABLES'))
            ->map(fn ($row) => array_values((array) $row)[0])
            ->all();
    }

    /**
     * Splits SHOW CREATE TABLE's body into plain column-definition lines (dropping
     * PRIMARY/UNIQUE/KEY/CONSTRAINT lines -- those become separate ALTER TABLE
     * statements later, same as phpMyAdmin's own export layout) and the trailing
     * "ENGINE=... DEFAULT CHARSET=..." suffix (with any AUTO_INCREMENT=N stripped out,
     * since that also becomes a separate ALTER TABLE ... MODIFY statement later).
     *
     * @return array{0: array<string>, 1: string, 2: array<string>}
     */
    private function buildCreateTableParts(string $table): array
    {
        $row = DB::select("SHOW CREATE TABLE `{$table}`")[0];
        $createSql = $row->{'Create Table'};

        $lines = explode("\n", $createSql);
        $lastLine = array_pop($lines); // ") ENGINE=... DEFAULT CHARSET=... COLLATE=..."
        array_shift($lines); // "CREATE TABLE `x` ("

        $suffix = preg_replace('/^\)\s*/', '', $lastLine);
        $suffix = preg_replace('/\s*AUTO_INCREMENT=\d+/', '', $suffix);
        $suffix = ' '.trim($suffix);

        // add/update by tanmay das 01-08-26: phpMyAdmin strips "AUTO_INCREMENT" out of the
        // inline column definition entirely (not just the trailing AUTO_INCREMENT=N on the
        // table), moving it into the separate "MODIFY ... AUTO_INCREMENT=N" statement later
        // -- keep both the clean version (for CREATE TABLE) and the raw version (still has
        // AUTO_INCREMENT, used to build that later MODIFY statement).
        $columnLines = [];
        $rawColumnLines = [];
        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if (isset($trimmed[0]) && $trimmed[0] === '`') {
                $clean = rtrim($line);
                $rawColumnLines[] = $clean;
                $columnLines[] = rtrim(preg_replace('/\s*AUTO_INCREMENT\b/i', '', $clean));
            }
        }

        $last = array_key_last($columnLines);
        $columnLines[$last] = rtrim($columnLines[$last], ',');
        $rawColumnLines[$last] = rtrim($rawColumnLines[$last], ',');

        return [$columnLines, $suffix, $rawColumnLines];
    }

    /**
     * Write INSERT statements in batches. Numeric columns are written unquoted
     * (matches phpMyAdmin); everything else (strings, dates, enums, etc.) is quoted.
     */
    private function writeTableData($handle, string $table): void
    {
        $numericTypes = ['tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint', 'decimal', 'numeric', 'float', 'double'];

        $columnTypes = collect(DB::select(
            'SELECT COLUMN_NAME, DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION',
            [$table]
        ))->pluck('DATA_TYPE', 'COLUMN_NAME');

        $sampleRow = DB::table($table)->first();
        if (! $sampleRow) {
            return;
        }

        $columns = array_keys((array) $sampleRow);
        $columnList = '`'.implode('`, `', $columns).'`';
        $isNumeric = collect($columns)->mapWithKeys(fn ($col) => [
            $col => in_array(strtolower($columnTypes->get($col, '')), $numericTypes, true),
        ]);

        $chunkSize = 500;

        DB::table($table)->orderBy(DB::raw('1'))->chunk($chunkSize, function ($rows) use ($handle, $table, $columnList, $columns, $isNumeric) {
            $values = [];
            foreach ($rows as $row) {
                $rowArray = (array) $row;
                $escapedValues = [];
                foreach ($columns as $col) {
                    $value = $rowArray[$col];
                    if ($value === null) {
                        $escapedValues[] = 'NULL';
                    } elseif ($isNumeric->get($col)) {
                        $escapedValues[] = (string) $value;
                    } else {
                        $escaped = str_replace(['\\', "'"], ['\\\\', "\\'"], $value);
                        $escapedValues[] = "'".$escaped."'";
                    }
                }

                $values[] = '('.implode(', ', $escapedValues).')';
            }

            fwrite($handle, "INSERT INTO `{$table}` ({$columnList}) VALUES\n".implode(",\n", $values).";\n");
        });
    }

    /**
     * ADD PRIMARY KEY / ADD UNIQUE KEY / ADD KEY clauses for one table, sourced from
     * INFORMATION_SCHEMA (structured, reliable) rather than parsed out of DDL text.
     */
    private function buildIndexClauses(string $table): array
    {
        $stats = DB::select(
            'SELECT INDEX_NAME, NON_UNIQUE, COLUMN_NAME, SEQ_IN_INDEX FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY INDEX_NAME, SEQ_IN_INDEX',
            [$table]
        );

        $grouped = [];
        foreach ($stats as $row) {
            $grouped[$row->INDEX_NAME]['non_unique'] = $row->NON_UNIQUE;
            $grouped[$row->INDEX_NAME]['columns'][$row->SEQ_IN_INDEX] = $row->COLUMN_NAME;
        }

        $clauses = [];
        foreach ($grouped as $indexName => $info) {
            ksort($info['columns']);
            $cols = '`'.implode('`, `', $info['columns']).'`';

            if ($indexName === 'PRIMARY') {
                $clauses[] = "ADD PRIMARY KEY ({$cols})";
            } elseif ((int) $info['non_unique'] === 0) {
                $clauses[] = "ADD UNIQUE KEY `{$indexName}` ({$cols})";
            } else {
                $clauses[] = "ADD KEY `{$indexName}` ({$cols})";
            }
        }

        return $clauses;
    }

    /**
     * "MODIFY `col` <same type/attrs from the CREATE TABLE line>, AUTO_INCREMENT=N;"
     * -- reuses the exact column definition text already extracted for CREATE TABLE,
     * so the type/attrs can never drift from what's actually in the table.
     */
    private function buildAutoIncrementClause(string $table, array $columnLines): ?string
    {
        // add/update by tanmay das 01-08-26: "SHOW TABLE STATUS LIKE ?" with a bound
        // parameter doesn't work on this MariaDB/PDO setup (the placeholder isn't quoted
        // correctly for SHOW statements) -- $table is always a name from SHOW TABLES
        // (never user input), so direct interpolation here is safe.
        $status = DB::select("SHOW TABLE STATUS LIKE '{$table}'");
        $autoIncrement = $status[0]->Auto_increment ?? null;

        if ($autoIncrement === null) {
            return null;
        }

        foreach ($columnLines as $line) {
            if (stripos($line, 'AUTO_INCREMENT') !== false) {
                $colLine = trim(rtrim($line, ','));

                return "MODIFY {$colLine}, AUTO_INCREMENT={$autoIncrement};";
            }
        }

        return null;
    }

    /**
     * ADD CONSTRAINT ... FOREIGN KEY clauses, grouped by table. ON DELETE/ON UPDATE
     * are only included when they're not the implicit default (RESTRICT), matching
     * phpMyAdmin's own convention.
     */
    private function foreignKeysByTable(): array
    {
        $fks = DB::select(
            'SELECT k.TABLE_NAME, k.COLUMN_NAME, k.CONSTRAINT_NAME, k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME,
                    r.UPDATE_RULE, r.DELETE_RULE
             FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE k
             JOIN INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA = k.TABLE_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
             WHERE k.TABLE_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME'
        );

        $grouped = [];
        foreach ($fks as $fk) {
            $clause = "ADD CONSTRAINT `{$fk->CONSTRAINT_NAME}` FOREIGN KEY (`{$fk->COLUMN_NAME}`) REFERENCES `{$fk->REFERENCED_TABLE_NAME}` (`{$fk->REFERENCED_COLUMN_NAME}`)";
            if ($fk->DELETE_RULE !== 'RESTRICT') {
                $clause .= " ON DELETE {$fk->DELETE_RULE}";
            }
            if ($fk->UPDATE_RULE !== 'RESTRICT') {
                $clause .= " ON UPDATE {$fk->UPDATE_RULE}";
            }
            $grouped[$fk->TABLE_NAME][] = $clause;
        }

        return $grouped;
    }
}
