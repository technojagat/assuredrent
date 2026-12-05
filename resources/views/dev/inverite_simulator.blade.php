{{--
    add/update by tanmay das 21-08-26: local-only Inverite simulator.
    Standalone page (no layout) because it stands in for an EXTERNAL site -- the tenant would
    be on inverite.com here, not inside AssuredRent. Rendered only when INVERITE_FAKE is on
    and the app is in the 'local' environment; the controller 404s otherwise.
--}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inverite Simulator (local dev) &mdash; {{ config('app.name') }}</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0; padding: 24px 16px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background: #eef1f5; color: #1f2933; line-height: 1.5;
        }
        .wrap { max-width: 560px; margin: 0 auto; }
        .ribbon {
            background: #92400e; color: #fff; border-radius: 8px;
            padding: 10px 14px; font-size: 14px; font-weight: 600; margin-bottom: 16px;
        }
        .card {
            background: #fff; border-radius: 12px; padding: 24px;
            box-shadow: 0 2px 10px rgba(16,24,40,.08);
        }
        h1 { font-size: 20px; margin: 0 0 4px; }
        .sub { color: #6b7280; font-size: 14px; margin: 0 0 20px; }
        dl { display: grid; grid-template-columns: auto 1fr; gap: 8px 16px; margin: 0 0 20px; font-size: 14px; }
        dt { color: #6b7280; }
        dd { margin: 0; font-weight: 600; word-break: break-all; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .badge-pending  { background: #fef3c7; color: #92400e; }
        .badge-verified { background: #d1fae5; color: #065f46; }
        .badge-failed   { background: #fee2e2; color: #991b1b; }
        .status { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; font-size: 14px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; }
        button {
            font: inherit; font-weight: 600; cursor: pointer;
            border: 0; border-radius: 8px; padding: 11px 18px; color: #fff;
        }
        button:focus-visible { outline: 3px solid #1d4ed8; outline-offset: 2px; }
        .btn-ok   { background: #059669; }
        .btn-fail { background: #b91c1c; }
        .note { margin-top: 20px; font-size: 13px; color: #6b7280; }
        form { margin: 0; }
    </style>
</head>
<body>
    <main class="wrap">
        <p class="ribbon">&#9888; Simulator &mdash; local development only. No bank is contacted and no real data is used.</p>

        <div class="card">
            <h1>Inverite bank verification</h1>
            <p class="sub">This page stands in for the screen where the tenant would log in to their bank.</p>

            @if(session('status'))
                <p class="status">{{ session('status') }}</p>
            @endif

            @php
                $badge = match($verification->status) {
                    \App\Models\IncomeVerification::STATUS_VERIFIED => 'badge-verified',
                    \App\Models\IncomeVerification::STATUS_FAILED   => 'badge-failed',
                    default                                         => 'badge-pending',
                };
            @endphp

            <dl>
                <dt>Status</dt>
                <dd><span class="badge {{ $badge }}">{{ str_replace('_', ' ', $verification->status) }}</span></dd>

                <dt>Reference</dt>
                <dd>{{ $verification->reference_id ?? '&mdash;' }}</dd>

                <dt>Request GUID</dt>
                <dd>{{ $guid }}</dd>
            </dl>

            @if($verification->status !== \App\Models\IncomeVerification::STATUS_VERIFIED)
                <div class="actions">
                    <form method="POST" action="{{ route('dev.inverite.complete', ['guid' => $guid]) }}">
                        @csrf
                        <button type="submit" class="btn-ok">Complete verification</button>
                    </form>

                    <form method="POST" action="{{ route('dev.inverite.fail', ['guid' => $guid]) }}">
                        @csrf
                        <button type="submit" class="btn-fail">Simulate failure</button>
                    </form>
                </div>
            @endif

            <p class="note">
                Completing this runs the same <code>processVerified()</code> the real Inverite webhook
                calls &mdash; the verification turns <strong>verified</strong>, the application is updated
                and the completion event fires, so the landlord report fills with sample data.
            </p>
        </div>
    </main>
</body>
</html>
