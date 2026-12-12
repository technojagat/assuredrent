{{-- add/update by tanmay das 11-12-26: Database Migrations runner (Super Admin only, no sidebar link) --}}
@extends('layouts.admin')

@section('title', 'Database Migrations')

@section('content')
@php $result = session('migration_result'); @endphp

<div class="alert alert-danger d-flex align-items-start">
    <i class="fas fa-exclamation-triangle fa-lg mr-3 mt-1" aria-hidden="true"></i>
    <div>
        <strong>These actions change the live database. Take a backup first.</strong><br>
        Each "Run" applies exactly one migration file. There is no rollback from this page.
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap align-items-center" style="gap:1.5rem;">
        <div>
            <div class="text-muted small">Environment (APP_ENV)</div>
            <span class="badge badge-{{ $appEnv === 'production' ? 'danger' : 'info' }} px-3 py-2" style="font-size:1rem;">{{ $appEnv }}</span>
        </div>
        <div>
            <div class="text-muted small">Connection</div>
            <strong style="font-size:1.1rem;">{{ $connectionName }}</strong>
        </div>
        <div>
            <div class="text-muted small">Database</div>
            <strong style="font-size:1.1rem;">{{ $databaseName }}</strong>
        </div>
        <div>
            <div class="text-muted small">Migrations ran / pending</div>
            <strong style="font-size:1.1rem;">{{ $ranCount }} / {{ count($pending) }}</strong>
        </div>
    </div>
</div>

@if ($result)
    <div class="card shadow-sm mb-3 border-{{ $result['success'] ? 'success' : 'danger' }}">
        <div class="card-header bg-{{ $result['success'] ? 'success' : 'danger' }} text-white">
            <strong>
                {{ ['preview' => 'Preview SQL', 'run' => 'Run', 'mark' => 'Mark as ran', 'mark-all' => 'Mark all "Already applied" as ran'][$result['action']] ?? $result['action'] }}:
                {{ $result['success'] ? 'Success' : 'Failed' }}
            </strong>
            &mdash; <code class="text-white">{{ $result['file'] }}</code>
        </div>
        <div class="card-body">
            <pre class="mb-0 p-3 bg-light border rounded" style="max-height:420px; overflow:auto; white-space:pre-wrap; word-break:break-word;">{{ $result['output'] }}</pre>
        </div>
    </div>
@endif

<div class="card shadow-sm mb-3">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
        <h4 class="mb-0"><i class="fas fa-database mr-2" aria-hidden="true"></i> Pending Migrations</h4>
        {{-- add/update by tanmay das 11-12-26: bulk mark; the server recomputes the list, the client sends none --}}
        @if ($appliedCount > 0)
            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal" data-target="#markAllModal">
                <i class="fas fa-check-double mr-1" aria-hidden="true"></i> Mark all "Already applied" as ran ({{ $appliedCount }})
            </button>
        @endif
    </div>
    <div class="card-body">
        @unless ($repositoryExists)
            <div class="alert alert-warning mb-3">The <code>migrations</code> table does not exist on this database.</div>
        @endunless

        @if (empty($pending))
            <p class="text-success mb-0"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i> Nothing pending. The database is up to date with the migration files.</p>
        @else
            <p class="text-muted">Run migrations in the order shown (oldest first). Use "Preview SQL" to see what a migration will do without changing the database.</p>
            {{-- add/update by tanmay das 11-12-26 --}}
            <p class="text-muted small">
                <strong>Applied?</strong> compares the SQL the migration would run with the current schema (nothing is executed).
                <span class="badge badge-success">Already applied</span> means every change is already in the database (e.g. it came from an SQL dump) &mdash; use
                <em>Mark as ran</em> instead of Run.
                {{-- add/update by tanmay das 11-12-26: heuristic verdicts get their own badge --}}
                <span class="badge badge-info">Applied (with notes)</span> means everything checks out, but at least one step was judged by a heuristic
                (data rows already present / nothing left to update, a later migration renamed or dropped the object, or the migration's own guards skip every step) &mdash;
                open the details before marking. "Mark all" only includes pure <span class="badge badge-success">Already applied</span>.
            </p>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Migration file</th>
                            <th>Applied?</th>
                            <th>Date (from name)</th>
                            <th>Size</th>
                            <th>File modified</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pending as $i => $m)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td><code>{{ $m['file'] }}</code> <span class="badge badge-warning">Pending</span></td>
                                {{-- add/update by tanmay das 11-12-26: applied status + per-statement details --}}
                                @php
                                    $check = $m['check'];
                                    $badge = ['applied' => 'success', 'applied_notes' => 'info', 'not_applied' => 'danger', 'partial' => 'warning', 'unknown' => 'secondary'][$check['status'] ?? 'unknown'];
                                    $detailId = 'chk-' . $i;
                                @endphp
                                <td>
                                    @if ($check)
                                        <a href="#{{ $detailId }}" data-toggle="collapse" class="text-decoration-none" title="Show per-statement results">
                                            <span class="badge badge-{{ $badge }}">{{ $check['label'] }}</span>
                                            <i class="fas fa-caret-down text-muted" aria-hidden="true"></i>
                                        </a>
                                        <div id="{{ $detailId }}" class="collapse mt-2 small" style="max-width:520px;">
                                            @if ($check['error'])
                                                <div class="text-danger">{{ $check['error'] }}</div>
                                            @endif
                                            @if (($check['pass'] ?? '') === 'real-guards')
                                                <div class="text-info mb-1">Checked with hasTable/hasColumn guards answering from the real schema (what would actually run now).</div>
                                            @endif
                                            @forelse (array_filter($check['statements'], fn ($st) => $st['result'] !== 'ignored' || !empty($st['keys']) || !empty($st['reference'])) as $st)
                                                <div class="border-bottom py-1 {{ $st['result'] === 'ignored' ? 'text-muted' : '' }}">
                                                    @if ($st['result'] === 'ignored')
                                                        <i class="fas fa-minus text-muted" aria-hidden="true"></i>
                                                    @elseif ($st['result'] === true)
                                                        <i class="fas fa-check text-success" aria-hidden="true"></i>
                                                    @elseif ($st['result'] === false)
                                                        <i class="fas fa-times text-danger" aria-hidden="true"></i>
                                                    @else
                                                        <i class="fas fa-question text-secondary" aria-hidden="true"></i>
                                                    @endif
                                                    {{ $st['reason'] }}
                                                    @if (!empty($st['note']) && $st['result'] === true)
                                                        <span class="badge badge-info">note</span>
                                                    @endif
                                                    <div class="text-muted text-monospace" style="word-break:break-all;">{{ \Illuminate\Support\Str::limit($st['sql'], 200) }}</div>
                                                </div>
                                            @empty
                                                <div class="text-muted">No SQL emitted in pretend mode (guarded or code-only migration).</div>
                                            @endforelse
                                        </div>
                                    @else
                                        <span class="badge badge-light">-</span>
                                    @endif
                                </td>
                                <td>{{ $m['date'] ?? '-' }}</td>
                                <td>{{ number_format($m['size'] / 1024, 1) }} KB</td>
                                <td>{{ $m['modified'] ? date('d M Y, H:i', $m['modified']) : '-' }}</td>
                                <td class="text-right text-nowrap">
                                    <form method="POST" action="{{ route('admin.system.migrations.preview') }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="migration" value="{{ $m['file'] }}">
                                        <button class="btn btn-light btn-sm"><i class="fas fa-eye mr-1" aria-hidden="true"></i> Preview SQL</button>
                                    </form>
                                    <button type="button" class="btn btn-danger btn-sm js-run-migration" data-file="{{ $m['file'] }}" data-status="{{ $check['status'] ?? '' }}">
                                        <i class="fas fa-play mr-1" aria-hidden="true"></i> Run
                                    </button>
                                    {{-- add/update by tanmay das 11-12-26 --}}
                                    <button type="button" class="btn btn-{{ ($check['status'] ?? '') === 'applied' ? 'success' : (($check['status'] ?? '') === 'applied_notes' ? 'info' : 'outline-secondary') }} btn-sm js-mark-migration"
                                            data-file="{{ $m['file'] }}" data-status="{{ $check['status'] ?? '' }}" data-label="{{ $check['label'] ?? 'Unknown' }}">
                                        <i class="fas fa-check mr-1" aria-hidden="true"></i> Mark as ran
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header">
        <a href="#ranMigrations" data-toggle="collapse" class="text-dark d-block">
            <i class="fas fa-history mr-2" aria-hidden="true"></i> Recently ran migrations (last {{ count($ranRows) }})
            <i class="fas fa-chevron-down float-right mt-1" aria-hidden="true"></i>
        </a>
    </div>
    <div id="ranMigrations" class="collapse">
        <div class="card-body table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>Migration</th><th class="text-center">Batch</th></tr></thead>
                <tbody>
                    @forelse ($ranRows as $row)
                        <tr><td><code>{{ $row->migration }}</code></td><td class="text-center"><span class="badge badge-secondary">{{ $row->batch }}</span></td></tr>
                    @empty
                        <tr><td colspan="2" class="text-muted">No migrations recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header">
        <a href="#auditLog" data-toggle="collapse" class="text-dark d-block">
            <i class="fas fa-clipboard-list mr-2" aria-hidden="true"></i> Activity log (last {{ count($auditLog) }})
            <i class="fas fa-chevron-down float-right mt-1" aria-hidden="true"></i>
        </a>
    </div>
    <div id="auditLog" class="collapse">
        <div class="card-body table-responsive">
            <p class="text-muted small">Full log: <code>storage/logs/migrations-runner.log</code></p>
            <table class="table table-sm mb-0">
                <thead><tr><th>Time</th><th>Admin</th><th>Action</th><th>Migration</th><th>Result</th><th>IP</th></tr></thead>
                <tbody>
                    @forelse ($auditLog as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log['time'] ?? '' }}</td>
                            <td>{{ $log['admin'] ?? '' }} <span class="text-muted">#{{ $log['admin_id'] ?? '' }}</span></td>
                            <td>{{ ucfirst($log['action'] ?? '') }}</td>
                            <td><code>{{ $log['migration'] ?? '' }}</code></td>
                            <td>
                                <span class="badge badge-{{ !empty($log['success']) ? 'success' : 'danger' }}">{{ !empty($log['success']) ? 'Success' : 'Failed' }}</span>
                                @if (empty($log['success']) && !empty($log['output']))
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($log['output'], 160) }}</div>
                                @endif
                            </td>
                            <td>{{ $log['ip'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">No activity yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Typed-confirmation modal for a real run --}}
<div class="modal fade" id="runMigrationModal" tabindex="-1" role="dialog" aria-labelledby="runMigrationTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('admin.system.migrations.run') }}" class="modal-content" id="runMigrationForm">
            @csrf
            <input type="hidden" name="migration" id="runMigrationFile">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="runMigrationTitle">Run migration on {{ $databaseName }} ({{ $appEnv }})</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">This will change the live database. Make sure you have a backup.</p>
                <div class="alert alert-warning py-2 d-none" id="runAppliedWarning">This migration looks <strong>already applied</strong>; running it will likely fail (e.g. "table already exists"). Use <em>Mark as ran</em> instead.</div>
                <p class="mb-2">Type the migration filename to confirm:</p>
                <p><code id="runMigrationLabel" style="user-select:all;"></code></p>
                <input type="text" name="confirm" id="runMigrationConfirm" class="form-control" autocomplete="off" spellcheck="false" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger" id="runMigrationSubmit" disabled>
                    <i class="fas fa-play mr-1" aria-hidden="true"></i> Run migration
                </button>
            </div>
        </form>
    </div>
</div>

{{-- add/update by tanmay das 11-12-26: typed-confirmation modal for "Mark as ran" (no SQL is executed) --}}
<div class="modal fade" id="markMigrationModal" tabindex="-1" role="dialog" aria-labelledby="markMigrationTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('admin.system.migrations.mark-ran') }}" class="modal-content" id="markMigrationForm">
            @csrf
            <input type="hidden" name="migration" id="markMigrationFile">
            <div class="modal-header bg-warning">
                <h5 class="modal-title" id="markMigrationTitle">Mark as ran on {{ $databaseName }} ({{ $appEnv }})</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">This adds the migration to the <code>migrations</code> table <strong>without running it</strong>. Laravel will then treat it as done.</p>
                <div class="alert alert-success py-2 d-none" id="markOkNote">Status: <strong>Already applied</strong> &mdash; every change in this migration is already in the database.</div>
                <div class="alert alert-info py-2 d-none" id="markNotesNote">Status: <strong>Applied (with notes)</strong> &mdash; every step checks out, but some by a heuristic
                    (existing data rows, a later rename / drop, or guards that skip every step). Review the details in the table before confirming.</div>
                <div class="alert alert-danger py-2 d-none" id="markRiskNote">
                    Status: <strong id="markRiskLabel"></strong>. Some changes may <strong>not</strong> be in the database. If you mark it as ran, they will never be applied
                    by migrations. Check the details first; only continue if you have applied them by hand.
                </div>
                <p class="mb-2">Type the migration filename to confirm:</p>
                <p><code id="markMigrationLabel" style="user-select:all;"></code></p>
                <input type="text" name="confirm" id="markMigrationConfirm" class="form-control" autocomplete="off" spellcheck="false" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning" id="markMigrationSubmit" disabled><i class="fas fa-check mr-1" aria-hidden="true"></i> Mark as ran</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="markAllModal" tabindex="-1" role="dialog" aria-labelledby="markAllTitle" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('admin.system.migrations.mark-all-applied') }}" class="modal-content" id="markAllForm">
            @csrf
            <div class="modal-header bg-warning">
                <h5 class="modal-title" id="markAllTitle">Mark all "Already applied" as ran</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">The status of every pending migration is checked again on the server, and only those still <strong>Already applied</strong>
                    ({{ $appliedCount }} right now) are added to the <code>migrations</code> table. Nothing is executed. Partial / unknown / not applied ones are left alone.</p>
                <p class="mb-2">Type <code>MARK ALL</code> to confirm:</p>
                <input type="text" name="confirm" id="markAllConfirm" class="form-control" autocomplete="off" spellcheck="false" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning" id="markAllSubmit" disabled><i class="fas fa-check-double mr-1" aria-hidden="true"></i> Mark all</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // add/update by tanmay das 11-12-26: open the confirm modal; enable Run only when the typed name matches exactly
    (function () {
        var fileInput = document.getElementById('runMigrationFile');
        var label = document.getElementById('runMigrationLabel');
        var confirmInput = document.getElementById('runMigrationConfirm');
        var submit = document.getElementById('runMigrationSubmit');

        document.querySelectorAll('.js-run-migration').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var file = btn.getAttribute('data-file');
                fileInput.value = file;
                label.textContent = file;
                confirmInput.value = '';
                submit.disabled = true;
                document.getElementById('runAppliedWarning').classList.toggle('d-none', ['applied', 'applied_notes'].indexOf(btn.getAttribute('data-status')) === -1);
                $('#runMigrationModal').modal('show');
            });
        });
        confirmInput.addEventListener('input', function () {
            submit.disabled = confirmInput.value.trim() !== fileInput.value;
        });
        document.getElementById('runMigrationForm').addEventListener('submit', function () {
            submit.disabled = true;
            submit.innerHTML = 'Running...';
        });

        // add/update by tanmay das 11-12-26: "Mark as ran" modal (stronger warning unless status is Already applied)
        var markFile = document.getElementById('markMigrationFile');
        var markConfirm = document.getElementById('markMigrationConfirm');
        var markSubmit = document.getElementById('markMigrationSubmit');
        document.querySelectorAll('.js-mark-migration').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var file = btn.getAttribute('data-file');
                var status = btn.getAttribute('data-status');
                var applied = status === 'applied' || status === 'applied_notes';
                markFile.value = file;
                document.getElementById('markMigrationLabel').textContent = file;
                document.getElementById('markOkNote').classList.toggle('d-none', status !== 'applied');
                document.getElementById('markNotesNote').classList.toggle('d-none', status !== 'applied_notes');
                document.getElementById('markRiskNote').classList.toggle('d-none', applied);
                document.getElementById('markRiskLabel').textContent = btn.getAttribute('data-label');
                markSubmit.className = 'btn ' + (applied ? 'btn-warning' : 'btn-danger');
                markConfirm.value = '';
                markSubmit.disabled = true;
                $('#markMigrationModal').modal('show');
            });
        });
        markConfirm.addEventListener('input', function () {
            markSubmit.disabled = markConfirm.value.trim() !== markFile.value;
        });

        var markAllConfirm = document.getElementById('markAllConfirm');
        var markAllSubmit = document.getElementById('markAllSubmit');
        markAllConfirm.addEventListener('input', function () {
            markAllSubmit.disabled = markAllConfirm.value.trim() !== 'MARK ALL';
        });

        ['markMigrationForm', 'markAllForm'].forEach(function (id) {
            document.getElementById(id).addEventListener('submit', function (e) {
                var b = e.target.querySelector('button[type=submit]');
                b.disabled = true;
                b.innerHTML = 'Saving...';
            });
        });
    })();
</script>
@endpush
