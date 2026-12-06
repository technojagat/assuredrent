@php
  $user = auth()->user();
  $showBanner = false; $percent=0; $stepsDone=0; $nextUrl='#';
  if ($user && (!method_exists($user,'hasRole') || $user->hasRole('tenant'))) {
      $svc = app(\App\Services\TenantOnboarding::class);
      $status = $svc->status($user->id);
      $showBanner = !$status['completed'];
      $percent = $svc->percent($user->id);
      $stepsDone = $status['stepsDone'];
      $nextUrl = $svc->nextStepRoute($user->id);
  }
@endphp

@if($showBanner)
  <div class="mb-0 rounded-0" style="background:linear-gradient(90deg,#ffe082,#ffcc80); border-bottom:1px solid rgba(0,0,0,.05);">
    <div class="container-fluid py-2 d-flex flex-column flex-md-row align-items-md-center justify-content-between" style="color:#3e2723;">
      <div class="d-flex align-items-center" style="gap:12px;">
        <i class="fas fa-clipboard-list" style="font-size:18px;"></i>
        <div>
          <div style="font-weight:600;">Complete your tenant application to unlock the dashboard</div>
          <div class="small">Progress: <strong>{{ $stepsDone }}/{{ $status['total'] ?? 4 }}</strong> steps ({{ $percent }}%)</div>
        </div>
      </div>
      <div class="mt-2 mt-md-0" style="min-width:240px;">
        <div class="progress" style="height:8px; background:#ffe0b2;">
          <div class="progress-bar" role="progressbar" style="width: {{ $percent }}%; background:#18152e;"></div>
        </div>
      </div>
      <div class="mt-2 mt-md-0">
        <a href="{{ $nextUrl }}" class="btn btn-sm btn-dark">Continue Application <i class="fas fa-arrow-right ml-1"></i></a>
      </div>
    </div>
  </div>
@endif
