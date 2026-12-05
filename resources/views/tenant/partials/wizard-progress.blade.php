@php
  $steps = [
    1 => ['label'=>'Present Info','route'=>route('tenant.app.step1'),'icon'=>'fas fa-user'],
    2 => ['label'=>'References','route'=>route('tenant.app.step2'),'icon'=>'fas fa-users'],
    3 => ['label'=>'Documents','route'=>route('tenant.app.step3'),'icon'=>'fas fa-file-alt'],
    4 => ['label'=>'Credit Score','route'=>route('tenant.app.step4'),'icon'=>'fas fa-tachometer-alt'], // add/update by tanmay das 25-09-26
  ];
  $totalSteps = count($steps);
@endphp

<div class="mb-3">
  <div class="d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center" style="gap: 12px;">
      @foreach($steps as $num => $meta)
        <div class="d-flex align-items-center">
          <div class="rounded-circle text-white d-flex align-items-center justify-content-center"
               style="width:36px;height:36px; {{ $num <= $currentStep ? 'background:#18152e;' : 'background:#cbd5e0;' }}">
            <strong>{{ $num }}</strong>
          </div>
          <div class="ml-2 d-flex align-items-center" style="min-width:140px;font-weight:600; {{ $num == $currentStep ? '' : 'opacity:.6' }}">
            <i class="{{ $meta['icon'] }} mr-1"></i>
            {{ $meta['label'] }}
          </div>
        </div>
        @if($num < $totalSteps)
          <div style="width:60px;height:4px;border-radius:2px; {{ $num < $currentStep ? 'background:#18152e;' : 'background:#e2e8f0;' }}"></div>
        @endif
      @endforeach
    </div>
    <div class="text-muted small">Step {{ $currentStep }} of {{ $totalSteps }}</div>
  </div>
</div>
