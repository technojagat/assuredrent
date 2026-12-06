@extends('layouts.admin')
@section('title','Step 4: Credit Score')

{{-- add/update by tanmay das 25-09-26: wizard step 4. The credit score (out of the admin-set maximum), the company that
     checked it and the credit report. Submitting this step submits the profile for admin approval. --}}

@section('content')
@include('tenant.partials.wizard-progress', ['currentStep' => 4])

<div class="card">
  <div class="card-header spc-cheader"><h4>Step 4: Credit Score</h4></div>
  <div class="card-body">
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    @php
      $savedProvider = old('credit_score_provider', optional($profile)->credit_score_provider);
    @endphp

    <form method="POST" action="{{ route('tenant.app.step4.store') }}" enctype="multipart/form-data"
          class="js-lock-on-submit" id="step4Form">
      @csrf
      {{-- add/update by tanmay das 27-10-26: the tenant's browser time zone, stored with the submission --}}
      <input type="hidden" id="submission_tz" name="submission_tz">
      <script>
        (function () {
          try {
            var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
            if (tz) document.getElementById('submission_tz').value = tz;
          } catch (e) {}
        })();
      </script>

      <div class="card form-card shadow-sm mb-4">
        <div class="card-header card-spc-bg d-flex align-items-center justify-content-between">
          <h5 class="mb-0"><i class="fas fa-tachometer-alt mr-2"></i> Credit Score <span class="text-danger">*</span></h5>
          <small class="text-muted">Your score, who checked it, and the report</small>
        </div>
        <div class="card-body">
          <div class="row">
            {{-- add/update by tanmay das 26-09-26: inputs on the left, gauge on the right from md up;
                 the gauge column comes first in the DOM so on phones it still sits above the inputs --}}
            <div class="col-md-6 order-md-2 mb-3 d-flex flex-column justify-content-center">
              {{-- live gauge: follows the score as it's typed --}}
              @include('partials.credit-score-gauge', [
                'score' => old('credit_score', optional($profile)->credit_score),
                'max' => $creditScoreMax,
                'bindInput' => 'credit_score',
                'size' => 'lg', // add/update by tanmay das 26-09-26
              ])
            </div>

            <div class="col-md-6 order-md-1 mb-3">
              <div class="form-group">
                <label for="credit_score" class="mb-1">My Credit Score <span class="text-danger">*</span></label>
                <div class="input-group">
                  <input type="number" id="credit_score" name="credit_score" inputmode="numeric"
                         class="form-control @error('credit_score') is-invalid @enderror"
                         min="0" max="{{ $creditScoreMax }}" step="1" required
                         value="{{ old('credit_score', optional($profile)->credit_score) }}"
                         aria-describedby="creditScoreMaxText creditScoreHelp">
                  <div class="input-group-append">
                    <span class="input-group-text" id="creditScoreMaxText">/ {{ $creditScoreMax }}</span>
                  </div>
                  @error('credit_score')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                {{-- display only: the server stores the admin setting, not this value --}}
                <input type="hidden" name="credit_score_max" value="{{ $creditScoreMax }}">
                <small id="creditScoreHelp" class="form-text text-muted">A whole number from 0 to {{ $creditScoreMax }}, as shown on your report.</small>
              </div>

              <div class="form-group">
                <label for="credit_score_provider" class="mb-1">Credit Score Checked With <span class="text-danger">*</span></label>
                <select id="credit_score_provider" name="credit_score_provider" required
                        class="form-control @error('credit_score_provider') is-invalid @enderror">
                  <option value="">-- Select --</option>
                  @foreach($creditProviders as $provider)
                    <option value="{{ $provider }}" {{ $savedProvider === $provider ? 'selected' : '' }}>{{ $provider }}</option>
                  @endforeach
                </select>
                @error('credit_score_provider')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="upload-tile">
                <div class="upload-tile-head">
                  <span class="title">{{ \App\Models\TenantDocument::labelFor('CREDIT_REPORT') }}</span>
                  @if($creditReport)
                    <span class="badge badge-success ml-2">Uploaded</span>
                  @else
                    <span class="badge badge-light ml-2">Required</span>
                  @endif
                </div>

                @if($creditReport)
                  <div class="small text-muted mb-2">
                    Last updated: {{ optional($creditReport->uploaded_at)->format('d M Y') }} ·
                    @if(\App\Support\StoredFile::exists($creditReport->file_path))
                    <a href="{{ $creditReport->url ?? asset($creditReport->file_path) }}" target="_blank" rel="noopener" class="badge badge-primary">View Document</a>
                    @else
                    <span class="text-danger">file not available, please upload it again</span>
                    @endif
                  </div>
                @endif

                <label class="upload-drop">
                  <i class="fas fa-cloud-upload-alt upload-icon"></i>
                  <div class="upload-help">
                    <strong>Click to upload</strong> or drag & drop
                    <div class="text-muted">PDF (max 2MB)</div>
                  </div>
                  <input type="file" name="credit_report" class="upload-input" accept=".pdf"
                         {{ $creditReport ? '' : 'required' }}>
                </label>
                @error('credit_report')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-between">
        <a href="{{ route('tenant.app.step3') }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left mr-1"></i> Back</a>
        <button type="submit" class="btn btn-primary js-primary-submit" id="step4FinishBtn">
          <i class="fas fa-check mr-1"></i> Create Profile
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('step4Form');
  const finishBtn = document.getElementById('step4FinishBtn');
  if (!form || !finishBtn) return;

  // Filename preview on the report tile
  form.addEventListener('change', function (e) {
    if (!e.target.matches('.upload-input')) return;
    const help = e.target.closest('.upload-drop')?.querySelector('.upload-help');
    const file = e.target.files && e.target.files[0];
    if (help && file) {
      help.innerHTML = '';
      const name = document.createElement('strong');
      name.textContent = file.name;
      const note = document.createElement('div');
      note.className = 'text-muted';
      note.textContent = 'Ready to upload';
      help.append(name, note);
    }
  });

  if (typeof Swal === 'undefined') return;

  // Submitting this step submits the profile, so confirm first (moved here from step 3).
  // Capture phase so it runs before the global js-lock-on-submit handler.
  form.addEventListener('submit', function (e) {
    if (form.dataset.confirmed === '1') return;
    e.preventDefault();
    e.stopImmediatePropagation();

    // let the browser report empty / out-of-range fields before asking
    if (!form.checkValidity()) { form.reportValidity(); return; }

    Swal.fire({
      title: 'Submit application?',
      html: 'You won’t be able to edit your documents or credit score after submission.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Yes, submit',
      cancelButtonText: 'Review again',
      reverseButtons: true,
      allowOutsideClick: false
    }).then(function (res) {
      if (!res.isConfirmed) return;
      form.dataset.confirmed = '1';
      finishBtn.disabled = true;
      finishBtn.innerHTML = '<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>Submitting...';
      form.submit();
    });
  }, true);
});
</script>
@endpush
