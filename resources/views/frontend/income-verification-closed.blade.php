<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Income Verification | {{ config('app.name', 'AssuredRent') }}</title>
  <link rel="icon" href="{{ \App\Support\Settings::faviconUrl() }}">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  {{-- add/update by tanmay das 04-12-26: shown when a tenant opens an income-verification link that is no longer open --}}
  <style>
    body { background: #f4f7fb; min-height: 100vh; display: flex; align-items: center; }
    .iv-card { max-width: 520px; border: 0; border-radius: 14px; box-shadow: 0 10px 30px rgba(28,46,74,.08); }
    .iv-card .btn-primary { background: #1C2E4A; border-color: #1C2E4A; }
  </style>
</head>
<body>
  <main class="container py-5">
    <div class="card iv-card mx-auto">
      <div class="card-body p-4 p-md-5 text-center">
        <img src="{{ \App\Support\Settings::logoUrl() }}" alt="{{ config('app.name', 'AssuredRent') }} logo" style="max-height:56px;max-width:180px" class="mb-4">
        @if($status === 'verified')
          <h1 class="h4 mb-3">Income verification already completed</h1>
          <p class="text-muted mb-4">Your income verification for this application is already done. There is nothing more to do.</p>
        @elseif($expired || $status === 'expired')
          <h1 class="h4 mb-3">This link has expired</h1>
          <p class="text-muted mb-4">Income verification links are valid for 7 days. Please ask your landlord to send you a new link.</p>
        @else
          <h1 class="h4 mb-3">This link is no longer active</h1>
          <p class="text-muted mb-4">This income verification request is closed. If you still need to verify your income, please ask your landlord to send you a new link.</p>
        @endif
        <a href="{{ route('tenant.dashboard') }}" class="btn btn-primary">Go to my dashboard</a>
      </div>
    </div>
  </main>
</body>
</html>
