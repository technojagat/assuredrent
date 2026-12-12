<?php

namespace App\Services;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Database\Schema\MySqlBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;

/**
 * add/update by tanmay das 11-12-26: tells whether a pending migration (no row in `migrations`) is in fact already
 * applied to the live schema -- common when the database was built from an SQL dump. Nothing is ever executed:
 * the migration is "pretended" (the connection only collects the SQL) and each statement is checked against a
 * snapshot of information_schema, plus read-only SELECTs for data statements.
 *
 * Schema statements:
 *   create table X                 -> X exists
 *   alter table X add Y            -> column / index / foreign key exists
 *   alter table X modify|change    -> column exists with the same type + nullability
 *   alter table X drop ...         -> column / index / foreign key absent
 *   rename table / column / index  -> new name exists and old name absent
 *   drop table X                   -> X absent
 * Data statements (heuristic, flagged as a note):
 *   insert into t (cols) values .. -> a row with the same unique-key (or natural) values exists
 *   update t set a = x where c     -> no row matches c with a value still different from x
 *   delete from t where c          -> no row matches c
 *   select / show / set            -> ignored (reads, not changes); anything else -> unknown
 *
 * Extra rules:
 *   - Final state: when one migration touches the same column / index / table several times, only the last step
 *     is judged (earlier ones are "superseded within this migration").
 *   - Superseded by a later migration: a missing / different target counts as applied (note) when a later
 *     migration file renames, drops or re-modifies that same object and that later step matches the database.
 *   - Real-schema guards: when the normal pretend (where hasTable/hasColumn guards always say "missing") does not
 *     prove the migration applied, it is pretended again with hasTable/hasColumn/hasIndex answering from the real
 *     schema. If the guards then skip every step, running it would execute nothing -> applied (note); otherwise the
 *     statements that would actually run are judged.
 */
class MigrationStatusInspector
{
    public const APPLIED = 'applied';
    public const APPLIED_NOTES = 'applied_notes';
    public const NOT_APPLIED = 'not_applied';
    public const PARTIAL = 'partial';
    public const UNKNOWN = 'unknown';

    private const STOP_WORDS = [
        'null', 'not', 'default', 'auto_increment', 'comment', 'after', 'first', 'collate', 'character', 'charset',
        'primary', 'unique', 'on', 'generated', 'as', 'invisible', 'srid', 'check', 'references', 'virtual', 'stored',
    ];

    private const ID = '`?([A-Za-z0-9_$]+)`?';

    /** @var array{tables: array, columns: array, indexes: array, uniques: array, fks: array}|null */
    private ?array $schema = null;

    /** @var array<string, string|false> object key => later migration that supersedes it (false = none) */
    private array $supersedeCache = [];

    /** @var array<string, string>|null migration name => path, every file in filename order */
    private ?array $allFiles = null;

    public function __construct(private Migrator $migrator)
    {
    }

    /**
     * @return array{status:string, label:string, statements: array<int, array>, error:?string, pass:string}
     */
    public function inspect(string $path): array
    {
        $name = $this->migrator->getMigrationName($path);

        try {
            $rows = $this->analyse($this->pretendQueries($path, null), $name, true);
        } catch (\Throwable $e) {
            return $this->summary([], 'Could not pretend the migration: ' . $e->getMessage(), 'standard');
        }
        $first = $this->summary($rows, null, 'standard');
        if (in_array($first['status'], [self::APPLIED, self::APPLIED_NOTES], true) || !$this->supportsGuards()) {
            return $first;
        }

        // Second opinion: let hasTable/hasColumn guards see the real schema, i.e. what would really run now.
        try {
            $real = $this->pretendQueries($path, $this->realResolver());
        } catch (\Throwable $e) {
            return $first;
        }
        $rows2 = $this->analyse($real, $name, true);
        $checked = array_filter($rows2, fn ($r) => $r['result'] !== 'ignored');
        if (!$checked) {
            $note = [
                'sql' => '(no SQL with real schema guards)', 'result' => true, 'note' => true, 'keys' => [],
                'reason' => 'With hasTable/hasColumn answering from the real schema, the guards skip every step -- running it now would execute nothing.',
            ];
            return $this->summary(array_merge([$note], $this->asReference($rows)), null, 'real-guards');
        }
        return $this->summary($rows2, null, 'real-guards');
    }

    /** Forget cached schema / lookups (after something changed the schema). */
    public function refresh(): void
    {
        $this->schema = null;
        $this->supersedeCache = [];
    }

    // ------------------------------------------------------------------------------------------------------------
    // Pretend
    // ------------------------------------------------------------------------------------------------------------

    /**
     * Raw SQL + bindings the migration's up() would send. With $resolver, the Schema facade's hasTable / hasColumn /
     * hasColumns / getColumnListing / hasIndex answer from it instead of the (always empty) pretend reads.
     *
     * @param  Closure(string $kind, string $table, ?string $name): bool|null  $resolver
     * @return array<int, array{query:string, bindings:array}>
     */
    private function pretendQueries(string $path, ?Closure $resolver): array
    {
        // Migrator::resolvePath / getQueries are protected; they are exactly what `migrate --pretend` uses.
        $resolve = new ReflectionMethod($this->migrator, 'resolvePath');
        $migration = $resolve->invoke($this->migrator, $path);

        $getQueries = new ReflectionMethod($this->migrator, 'getQueries');

        if ($resolver === null) {
            $queries = $getQueries->invoke($this->migrator, $migration, 'up');
        } else {
            Schema::swap($this->guardedBuilder($this->connection(), $resolver, $this->schema()));
            try {
                $queries = $getQueries->invoke($this->migrator, $migration, 'up');
            } finally {
                Schema::clearResolvedInstance('db.schema');
                app()->forgetInstance('db.schema'); // the original `db.schema` binding takes over again
            }
        }

        $out = [];
        foreach ($queries as $q) {
            $sql = trim((string) ($q['query'] ?? ''));
            if ($sql !== '') {
                $out[] = ['query' => $sql, 'bindings' => (array) ($q['bindings'] ?? [])];
            }
        }
        return $out;
    }

    private function guardedBuilder(Connection $connection, Closure $resolver, array $schema): MySqlBuilder
    {
        return new class($connection, $resolver, $schema) extends MySqlBuilder {
            public function __construct(Connection $connection, private Closure $guard, private array $snapshot)
            {
                parent::__construct($connection);
            }

            private function plain($table): string
            {
                $table = (string) $table;
                return strtolower(str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table);
            }

            public function hasTable($table)
            {
                return (bool) ($this->guard)('table', $this->plain($table), null);
            }

            public function hasColumn($table, $column)
            {
                return (bool) ($this->guard)('column', $this->plain($table), strtolower((string) $column));
            }

            public function hasColumns($table, array $columns)
            {
                foreach ($columns as $c) {
                    if (!$this->hasColumn($table, $c)) {
                        return false;
                    }
                }
                return true;
            }

            public function getColumnListing($table)
            {
                $t = $this->plain($table);
                return array_values(array_filter(
                    array_keys($this->snapshot['columns'][$t] ?? []),
                    fn ($c) => ($this->guard)('column', $t, $c)
                ));
            }

            public function hasIndex($table, $index, $type = null)
            {
                return is_string($index)
                    ? (bool) ($this->guard)('index', $this->plain($table), strtolower($index))
                    : false;
            }
        };
    }

    /** Guards answer from the real schema. */
    private function realResolver(?string $optimisticKey = null): Closure
    {
        $s = $this->schema();
        [$okKind, $okTable, $okName] = $optimisticKey ? $this->splitKey($optimisticKey) : [null, null, null];

        return function (string $kind, string $table, ?string $name) use ($s, $okKind, $okTable, $okName): bool {
            if ($okKind !== null) {
                // "What if the target object still existed?": the target answers yes; for a column target, every
                // other column of that table answers no, so rename guards like hasColumn(from) && !hasColumn(to) fire.
                if ($kind === 'table' && $table === $okTable) {
                    return true;
                }
                if ($okKind === 'col' && $kind === 'column' && $table === $okTable) {
                    return $name === $okName;
                }
                if (in_array($okKind, ['idx', 'fk'], true) && $kind === 'index' && $table === $okTable && $name === $okName) {
                    return true;
                }
            }
            return match ($kind) {
                'table'  => isset($s['tables'][$table]),
                'column' => isset($s['columns'][$table][$name]),
                'index'  => isset($s['indexes'][$table][$name]) || isset($s['fks'][$table][$name]),
                default  => false,
            };
        };
    }

    private function supportsGuards(): bool
    {
        return in_array($this->connection()->getDriverName(), ['mysql', 'mariadb'], true);
    }

    // ------------------------------------------------------------------------------------------------------------
    // Analysis
    // ------------------------------------------------------------------------------------------------------------

    /** Check every statement, then apply the final-state and superseded-by-later-migration rules. */
    private function analyse(array $queries, string $migrationName, bool $withExtras): array
    {
        $rows = [];
        foreach ($queries as $q) {
            foreach ($this->checkStatement($q['query'], $q['bindings'], $withExtras) as $row) {
                $rows[] = $row;
            }
        }
        if (!$withExtras) {
            return $rows;
        }

        // Final state within this migration: an earlier step on an object that a later step touches again is not judged.
        $count = count($rows);
        for ($i = 0; $i < $count; $i++) {
            if (!$rows[$i]['keys'] || $rows[$i]['result'] === 'ignored') {
                continue;
            }
            for ($j = $i + 1; $j < $count; $j++) {
                if (array_intersect($rows[$i]['keys'], $rows[$j]['keys'])) {
                    $rows[$i]['reason'] = 'Superseded by a later step in this migration (was: ' . $rows[$i]['reason'] . ')';
                    $rows[$i]['result'] = 'ignored';
                    break;
                }
            }
        }

        // Superseded by a later migration file.
        foreach ($rows as &$row) {
            if ($row['result'] !== false || !$row['keys']) {
                continue;
            }
            foreach ($row['keys'] as $key) {
                $by = $this->supersededBy($key, $migrationName);
                if ($by !== null) {
                    $row['result'] = true;
                    $row['note'] = true;
                    $row['reason'] .= " -- applied (superseded by $by)";
                    break;
                }
            }
        }
        unset($row);

        return $rows;
    }

    /** A later migration (filename order) that renames / drops / re-modifies this object, and whose step matches the DB. */
    private function supersededBy(string $key, string $migrationName): ?string
    {
        $cacheKey = $migrationName . '|' . $key;
        if (array_key_exists($cacheKey, $this->supersedeCache)) {
            return $this->supersedeCache[$cacheKey] ?: null;
        }
        $found = null;
        if ($this->supportsGuards()) {
            $resolver = $this->realResolver($key);
            foreach ($this->allFiles() as $name => $path) {
                if (strcmp($name, $migrationName) <= 0) {
                    continue;
                }
                try {
                    $queries = $this->pretendQueries($path, $resolver);
                } catch (\Throwable $e) {
                    continue;
                }
                foreach ($this->analyse($queries, $name, false) as $r) {
                    if ($r['result'] === true && in_array($key, $r['keys'], true)) {
                        $found = $name;
                        break 2;
                    }
                }
            }
        }
        $this->supersedeCache[$cacheKey] = $found ?? false;
        return $found;
    }

    /** Earlier pass rows, shown for reference only. */
    private function asReference(array $rows): array
    {
        return array_map(function ($r) {
            if ($r['result'] !== 'ignored') {
                $r['reason'] = '[standard pretend, for reference] ' . $r['reason'];
                $r['result'] = 'ignored';
                $r['reference'] = true;
            }
            return $r;
        }, $rows);
    }

    private function summary(array $statements, ?string $error, string $pass): array
    {
        $true = $false = $unknown = $notes = 0;
        foreach ($statements as $s) {
            if ($s['result'] === 'ignored') {
                continue;
            }
            if ($s['result'] === true) {
                $true++;
                $notes += !empty($s['note']) ? 1 : 0;
            } elseif ($s['result'] === false) {
                $false++;
            } else {
                $unknown++;
            }
        }

        if ($error !== null) {
            [$status, $label] = [self::UNKNOWN, 'Unknown (error)'];
        } elseif (!$true && !$false && !$unknown) {
            [$status, $label] = [self::UNKNOWN, 'Unknown (no SQL emitted)'];
        } elseif ($true && $false) {
            [$status, $label] = [self::PARTIAL, 'Partially applied'];
        } elseif ($unknown) {
            [$status, $label] = [self::UNKNOWN, 'Unknown'];
        } elseif ($true) {
            [$status, $label] = $notes ? [self::APPLIED_NOTES, 'Applied (with notes)'] : [self::APPLIED, 'Already applied'];
        } else {
            [$status, $label] = [self::NOT_APPLIED, 'Not applied'];
        }

        return ['status' => $status, 'label' => $label, 'statements' => $statements, 'error' => $error, 'pass' => $pass];
    }

    // ------------------------------------------------------------------------------------------------------------
    // Statement checks
    // ------------------------------------------------------------------------------------------------------------

    /** @return array<int, array{sql:string, result:bool|null|string, reason:string, note:bool, keys:string[]}> */
    private function checkStatement(string $sql, array $bindings, bool $checkData): array
    {
        $s = $this->schema();
        $flat = trim(preg_replace('/\s+/', ' ', $sql));
        $short = mb_strlen($flat) > 300 ? mb_substr($flat, 0, 300) . '...' : $flat;
        $row = fn ($result, string $reason, array $keys = [], bool $note = false, ?string $text = null) =>
            ['sql' => $text ?? $short, 'result' => $result, 'reason' => $reason, 'note' => $note, 'keys' => $keys];
        $id = self::ID;

        if (preg_match('/^(select|show|set|pragma|explain|describe)\b/i', $flat)) {
            return [$row('ignored', 'Read / session statement')];
        }
        if (preg_match("/^create table (?:if not exists )?$id/i", $flat, $m)) {
            $t = strtolower($m[1]);
            return [$row(isset($s['tables'][$t]), isset($s['tables'][$t]) ? "Table $m[1] exists" : "Table $m[1] missing", ["tbl:$t"])];
        }
        if (preg_match('/^drop table (?:if exists )?(.+)$/i', $flat, $m)) {
            $names = array_map(fn ($n) => strtolower(trim($n, ' `')), explode(',', $m[1]));
            $present = array_filter($names, fn ($n) => isset($s['tables'][$n]));
            return [$row(!$present, $present ? 'Table still exists: ' . implode(', ', $present) : 'Table absent', array_map(fn ($n) => "tbl:$n", $names))];
        }
        if (preg_match("/^rename table $id to $id$/i", $flat, $m)) {
            [$a, $b] = [strtolower($m[1]), strtolower($m[2])];
            $ok = isset($s['tables'][$b]) && !isset($s['tables'][$a]);
            return [$row($ok, $ok ? "Renamed to $m[2]" : "Expected $m[2] present and $m[1] absent", ["tbl:$a", "tbl:$b"])];
        }
        if (preg_match("/^create (?:unique |fulltext |spatial )?index $id on $id/i", $flat, $m)) {
            [$n, $t] = [strtolower($m[1]), strtolower($m[2])];
            $ok = isset($s['indexes'][$t][$n]);
            return [$row($ok, $ok ? "Index $m[1] exists" : "Index $m[1] missing", ["idx:$t.$n"])];
        }
        if (preg_match("/^alter table $id (.+)$/is", $flat, $m)) {
            $table = strtolower($m[1]);
            $rows = [];
            foreach ($this->splitTopLevel($m[2]) as $clause) {
                [$result, $reason, $keys] = $this->checkAlterClause($table, $clause);
                $rows[] = $row($result, $reason, $keys, false, "alter table `$m[1]` " . (mb_strlen($clause) > 250 ? mb_substr($clause, 0, 250) . '...' : $clause));
            }
            return $rows ?: [$row(null, 'Empty alter statement')];
        }
        if (preg_match('/^(insert|update|delete)\b/i', $flat, $m)) {
            if (!$checkData) {
                return [$row(null, 'Data statement')];
            }
            try {
                [$result, $reason] = match (strtolower($m[1])) {
                    'insert' => $this->checkInsert($flat, $bindings),
                    'update' => $this->checkUpdate($flat),
                    'delete' => $this->checkDelete($flat),
                };
            } catch (\Throwable $e) {
                [$result, $reason] = [null, 'Data check failed: ' . mb_substr($e->getMessage(), 0, 200)];
            }
            return [$row($result, $reason, [], $result === true)];
        }

        return [$row(null, 'Unrecognised statement -- cannot tell')];
    }

    /** @return array{0: ?bool, 1: string, 2: string[]} */
    private function checkAlterClause(string $table, string $clause): array
    {
        $s = $this->schema();
        $id = self::ID;
        $cols = $s['columns'][$table] ?? [];
        $idx = $s['indexes'][$table] ?? [];
        $fks = $s['fks'][$table] ?? [];
        $tableExists = isset($s['tables'][$table]);
        $l = fn ($v) => strtolower($v);

        if (preg_match("/^add constraint $id foreign key/i", $clause, $m)) {
            $ok = isset($fks[$l($m[1])]);
            return [$ok, $ok ? "Foreign key $m[1] exists" : "Foreign key $m[1] missing", ["fk:$table." . $l($m[1])]];
        }
        if (preg_match("/^add (?:unique|index|key|fulltext|spatial)(?: index| key)? $id/i", $clause, $m)) {
            $ok = isset($idx[$l($m[1])]);
            return [$ok, $ok ? "Index $m[1] exists" : "Index $m[1] missing", ["idx:$table." . $l($m[1])]];
        }
        if (preg_match('/^add primary key/i', $clause)) {
            $ok = isset($idx['primary']);
            return [$ok, $ok ? 'Primary key exists' : 'Primary key missing', ["idx:$table.primary"]];
        }
        if (preg_match("/^add (?:column )?$id (.+)$/is", $clause, $m)) {
            $ok = isset($cols[$l($m[1])]);
            return [$ok, $ok ? "Column $m[1] exists" : "Column $m[1] missing", ["col:$table." . $l($m[1])]];
        }
        if (preg_match("/^modify (?:column )?$id (.+)$/is", $clause, $m)) {
            return [...$this->compareColumn($cols, $m[1], $m[2]), ["col:$table." . $l($m[1])]];
        }
        if (preg_match("/^change (?:column )?$id $id (.+)$/is", $clause, $m)) {
            $keys = array_unique(["col:$table." . $l($m[1]), "col:$table." . $l($m[2])]);
            if (strcasecmp($m[1], $m[2]) !== 0 && isset($cols[$l($m[1])])) {
                return [false, "Old column $m[1] still exists", $keys];
            }
            return [...$this->compareColumn($cols, $m[2], $m[3]), $keys];
        }
        if (preg_match("/^rename (column|index|key) $id to $id$/i", $clause, $m)) {
            $isCol = strtolower($m[1]) === 'column';
            $set = $isCol ? $cols : $idx;
            $p = $isCol ? 'col' : 'idx';
            $ok = isset($set[$l($m[3])]) && !isset($set[$l($m[2])]);
            return [$ok, $ok ? "$m[2] renamed to $m[3]" : "Expected $m[3] present and $m[2] absent", ["$p:$table." . $l($m[2]), "$p:$table." . $l($m[3])]];
        }
        if (preg_match("/^rename (?:to |as )?$id$/i", $clause, $m)) {
            $ok = isset($s['tables'][$l($m[1])]) && !$tableExists;
            return [$ok, $ok ? "Table renamed to $m[1]" : "Expected table $m[1] present and old table absent", ["tbl:$table", 'tbl:' . $l($m[1])]];
        }
        if (preg_match("/^drop foreign key $id$/i", $clause, $m)) {
            $ok = !isset($fks[$l($m[1])]);
            return [$ok, $ok ? "Foreign key $m[1] absent" : "Foreign key $m[1] still exists", ["fk:$table." . $l($m[1])]];
        }
        if (preg_match("/^drop (?:index|key) $id$/i", $clause, $m)) {
            $ok = !isset($idx[$l($m[1])]);
            return [$ok, $ok ? "Index $m[1] absent" : "Index $m[1] still exists", ["idx:$table." . $l($m[1])]];
        }
        if (preg_match('/^drop primary key$/i', $clause)) {
            return [null, 'Drop primary key -- cannot tell', ["idx:$table.primary"]];
        }
        if (preg_match("/^drop (?:column )?$id$/i", $clause, $m)) {
            $ok = !isset($cols[$l($m[1])]);
            return [$ok, $ok ? "Column $m[1] absent" : "Column $m[1] still exists", ["col:$table." . $l($m[1])]];
        }

        return [null, 'Unrecognised alter clause -- cannot tell', []];
    }

    /** modify/change: column must exist with the same type and nullability. @return array{0: ?bool, 1: string} */
    private function compareColumn(array $cols, string $name, string $definition): array
    {
        $col = $cols[strtolower($name)] ?? null;
        if (!$col) {
            return [false, "Column $name missing"];
        }
        $tokens = $this->splitTopLevel($definition, ' ');
        $typeTokens = [];
        foreach ($tokens as $tok) {
            if (in_array(strtolower($tok), self::STOP_WORDS, true)) {
                break;
            }
            $typeTokens[] = $tok;
        }
        if (!$typeTokens) {
            return [null, "Could not read the new type of $name"];
        }
        $wantType = $this->normalizeType(implode(' ', $typeTokens));
        $lower = ' ' . strtolower(implode(' ', $tokens)) . ' ';
        $wantNullable = str_contains($lower, ' not null ') ? false : (str_contains($lower, ' null ') ? true : null);

        $haveType = $this->normalizeType($col['type']);
        $typeOk = $wantType === $haveType || ($wantType === 'json' && $haveType === 'longtext'); // MariaDB stores json as longtext
        $nullOk = $wantNullable === null || $wantNullable === $col['nullable'];
        $nullText = $wantNullable === null ? '' : ($wantNullable ? ' null' : ' not null');

        if ($typeOk && $nullOk) {
            return [true, "Column $name already $wantType$nullText"];
        }
        return [false, "Column $name is {$col['type']} " . ($col['nullable'] ? 'null' : 'not null') . ", migration wants $wantType$nullText"];
    }

    private function normalizeType(string $type): string
    {
        $t = strtolower(trim($type));
        $t = preg_replace('/\b(tinyint|smallint|mediumint|int|integer|bigint)\(\d+\)/', '$1', $t);
        $t = preg_replace('/\binteger\b/', 'int', $t);
        $t = preg_replace('/,\s+/', ',', $t);
        $t = preg_replace('/\(\s+/', '(', $t);
        $t = preg_replace('/\s+\)/', ')', $t);
        return preg_replace('/\s+/', ' ', $t);
    }

    // ------------------------------------------------------------------------------------------------------------
    // Data checks (read-only)
    // ------------------------------------------------------------------------------------------------------------

    /** INSERT: every inserted row already exists (matched on a unique key, else on its non-id / non-timestamp columns). */
    private function checkInsert(string $flat, array $bindings): array
    {
        if (!preg_match('/^insert (?:ignore )?into ' . self::ID . ' \(([^)]*)\) values /i', $flat, $m)) {
            return [null, 'Insert form not recognised (e.g. insert ... select) -- cannot tell'];
        }
        $table = strtolower($m[1]);
        if (!isset($this->schema()['tables'][$table])) {
            return [false, "Table $m[1] missing"];
        }
        $cols = array_map(fn ($c) => strtolower(trim($c, ' `')), explode(',', $m[2]));
        $bindings = array_values($this->connection()->prepareBindings($bindings));
        if (!$cols || !$bindings || count($bindings) % count($cols) !== 0) {
            return [null, 'Insert values are not plain bindings -- cannot tell'];
        }

        $keyCols = null;
        $keyLabel = '';
        $uniques = $this->schema()['uniques'][$table] ?? [];
        foreach ($uniques as $name => $uCols) {
            if ($name !== 'primary' && !array_diff($uCols, $cols)) {
                [$keyCols, $keyLabel] = [$uCols, "unique key $name"];
                break;
            }
        }
        if ($keyCols === null && isset($uniques['primary']) && !array_diff($uniques['primary'], $cols)) {
            [$keyCols, $keyLabel] = [$uniques['primary'], 'primary key'];
        }
        if ($keyCols === null) {
            $keyCols = array_values(array_diff($cols, ['id', 'created_at', 'updated_at', 'deleted_at']));
            $keyLabel = 'columns ' . implode(', ', $keyCols);
        }
        if (!$keyCols) {
            return [null, 'No columns to match the inserted rows on -- cannot tell'];
        }

        $rows = array_chunk($bindings, count($cols));
        $found = 0;
        foreach ($rows as $values) {
            $data = array_combine($cols, $values);
            $q = $this->connection()->table($table);
            foreach ($keyCols as $c) {
                $data[$c] === null ? $q->whereNull($c) : $q->where($c, $data[$c]);
            }
            $found += $q->exists() ? 1 : 0;
        }
        $total = count($rows);
        if ($found === $total) {
            return [true, "All $total inserted row(s) already exist (matched on $keyLabel)"];
        }
        return [false, "$found of $total inserted row(s) exist (matched on $keyLabel)"];
    }

    /** UPDATE t SET a = x WHERE c: applied when no row matches c with any assigned column still different. */
    private function checkUpdate(string $flat): array
    {
        $body = substr($flat, 7);
        $setPos = $this->findTopLevel($body, ' set ');
        if ($setPos === null) {
            return [null, 'Update not recognised -- cannot tell'];
        }
        $tables = trim(substr($body, 0, $setPos));
        $rest = substr($body, $setPos + 5);
        $wherePos = $this->findTopLevel($rest, ' where ');
        $assignSql = $wherePos === null ? $rest : substr($rest, 0, $wherePos);
        $cond = $wherePos === null ? '1 = 1' : substr($rest, $wherePos + 7);
        if ($this->findTopLevel($cond, ' order by ') !== null || $this->findTopLevel($cond, ' limit ') !== null) {
            return [null, 'Update with ORDER BY / LIMIT -- cannot tell'];
        }

        $same = [];
        foreach ($this->splitTopLevel($assignSql) as $assignment) {
            $eq = $this->findTopLevel($assignment, '=');
            if ($eq === null) {
                return [null, 'Update assignment not recognised -- cannot tell'];
            }
            $same[] = '(' . trim(substr($assignment, 0, $eq)) . ' <=> ' . trim(substr($assignment, $eq + 1)) . ')';
        }
        if (!$same) {
            return [null, 'Update has no assignments -- cannot tell'];
        }

        $count = $this->safeCount("select count(*) as aggregate from $tables where ($cond) and not (" . implode(' and ', $same) . ')');
        if ($count === null) {
            return [null, 'Update could not be turned into a safe check -- cannot tell'];
        }
        return $count === 0
            ? [true, 'No rows left to update (every matching row already has the new value)']
            : [false, "$count row(s) still need this update"];
    }

    /** DELETE FROM t WHERE c: applied when no row matches c. */
    private function checkDelete(string $flat): array
    {
        if (!preg_match('/^delete from (' . self::ID . ')(?: where (.+))?$/is', $flat, $m)) {
            return [null, 'Delete not recognised -- cannot tell'];
        }
        $cond = $m[3] ?? '1 = 1';
        $count = $this->safeCount("select count(*) as aggregate from $m[1] where ($cond)");
        if ($count === null) {
            return [null, 'Delete could not be turned into a safe check -- cannot tell'];
        }
        return $count === 0 ? [true, 'No rows left to delete'] : [false, "$count row(s) still match the delete"];
    }

    /** Run a single read-only COUNT built from migration SQL (no statement separators allowed). */
    private function safeCount(string $sql): ?int
    {
        if (!preg_match('/^select count\(\*\) as aggregate from /i', $sql) || $this->findTopLevel($sql, ';') !== null) {
            return null;
        }
        $row = $this->connection()->selectOne($sql);
        return $row ? (int) $row->aggregate : null;
    }

    // ------------------------------------------------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------------------------------------------------

    /** Position of $needle (case-insensitive) at depth 0, outside quotes / backticks; null when absent. */
    private function findTopLevel(string $text, string $needle): ?int
    {
        $depth = 0;
        $quote = null;
        $len = strlen($text);
        $nlen = strlen($needle);
        for ($i = 0; $i < $len; $i++) {
            $ch = $text[$i];
            if ($quote !== null) {
                if ($ch === '\\') {
                    $i++;
                } elseif ($ch === $quote) {
                    $quote = null;
                }
                continue;
            }
            if ($ch === "'" || $ch === '"' || $ch === '`') {
                $quote = $ch;
            } elseif ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth--;
            } elseif ($depth === 0 && strncasecmp(substr($text, $i, $nlen), $needle, $nlen) === 0) {
                return $i;
            }
        }
        return null;
    }

    /** Split on $sep at depth 0, outside quotes / backticks. */
    private function splitTopLevel(string $text, string $sep = ','): array
    {
        $parts = [];
        $buf = '';
        $depth = 0;
        $quote = null;
        $len = strlen($text);
        for ($i = 0; $i < $len; $i++) {
            $ch = $text[$i];
            if ($quote !== null) {
                $buf .= $ch;
                if ($ch === '\\' && $i + 1 < $len) {
                    $buf .= $text[++$i];
                } elseif ($ch === $quote) {
                    $quote = null;
                }
                continue;
            }
            if ($ch === "'" || $ch === '"' || $ch === '`') {
                $quote = $ch;
            } elseif ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth--;
            } elseif ($ch === $sep && $depth === 0) {
                if (trim($buf) !== '') {
                    $parts[] = trim($buf);
                }
                $buf = '';
                continue;
            }
            $buf .= $ch;
        }
        if (trim($buf) !== '') {
            $parts[] = trim($buf);
        }
        return $parts;
    }

    /** "col:table.name" -> ['col', 'table', 'name'] */
    private function splitKey(string $key): array
    {
        [$kind, $rest] = explode(':', $key, 2);
        $dot = strpos($rest, '.');
        return $dot === false ? [$kind, $rest, null] : [$kind, substr($rest, 0, $dot), substr($rest, $dot + 1)];
    }

    /** @return array<string, string> */
    private function allFiles(): array
    {
        return $this->allFiles ??= $this->migrator->getMigrationFiles([database_path('migrations')]);
    }

    private function connection(): Connection
    {
        return DB::connection($this->migrator->getConnection());
    }

    /** One snapshot of the current database's tables, columns, indexes, unique keys and foreign keys. */
    private function schema(): array
    {
        if ($this->schema !== null) {
            return $this->schema;
        }
        $db = $this->connection();
        $name = $db->getDatabaseName();

        $tables = [];
        foreach ($db->select('select TABLE_NAME as t from information_schema.TABLES where TABLE_SCHEMA = ?', [$name]) as $r) {
            $tables[strtolower($r->t)] = true;
        }
        $columns = [];
        foreach ($db->select('select TABLE_NAME as t, COLUMN_NAME as c, COLUMN_TYPE as type, IS_NULLABLE as n from information_schema.COLUMNS where TABLE_SCHEMA = ?', [$name]) as $r) {
            $columns[strtolower($r->t)][strtolower($r->c)] = ['type' => (string) $r->type, 'nullable' => $r->n === 'YES'];
        }
        $indexes = [];
        $uniques = [];
        foreach ($db->select('select TABLE_NAME as t, INDEX_NAME as i, NON_UNIQUE as nu, COLUMN_NAME as c from information_schema.STATISTICS where TABLE_SCHEMA = ? order by TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX', [$name]) as $r) {
            [$t, $i] = [strtolower($r->t), strtolower($r->i)];
            $indexes[$t][$i] = true;
            if ((int) $r->nu === 0) {
                $uniques[$t][$i][] = strtolower((string) $r->c);
            }
        }
        $fks = [];
        foreach ($db->select("select TABLE_NAME as t, CONSTRAINT_NAME as c from information_schema.TABLE_CONSTRAINTS where TABLE_SCHEMA = ? and CONSTRAINT_TYPE = 'FOREIGN KEY'", [$name]) as $r) {
            $fks[strtolower($r->t)][strtolower($r->c)] = true;
        }

        return $this->schema = compact('tables', 'columns', 'indexes', 'uniques', 'fks');
    }
}
