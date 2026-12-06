@extends('layouts.admin')

@section('title','Apply for Property')
@section('content')
<div class="container">

  <div class="d-flex align-items-center justify-content-between mb-3">
    <h1 class="mb-0">Apply for: {{ $property->property_title }}</h1>
    <span class="badge badge-light">Freshness window: <strong>{{ $freshnessDays }}</strong> days</span>
  </div>

  <form method="POST" action="{{ route('tenant.properties.apply.store', $property) }}" enctype="multipart/form-data" id="propertyApplyForm">
    @csrf

    {{-- ======== DOCUMENTS ======== --}}
    <div class="card form-card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i> Documents</h5>
    <!--     <small class="text-muted">Only upload items that are missing or expired</small> -->
      </div>
      <div class="card-body">
        @php
          $docFields = [
            'id_proof_1' => 'ID Proof 1',
            'id_proof_2' => 'ID Proof 2',
            'pay_slip_1' => 'Pay Slip 1',
            'pay_slip_2' => 'Pay Slip 2',
            'pay_slip_3' => 'Pay Slip 3',
            'credit_report' => 'Credit Report',
            'bank_statement_1' => 'Bank Statement 1',
            'bank_statement_2' => 'Bank Statement 2',
            'bank_statement_3' => 'Bank Statement 3',
          ];
        @endphp

        <div class="row">
          @foreach ($docFields as $name => $label)
            @php
              $must    = $docState['must_upload'][$name] ?? true;      // true => needs upload
              $prefill = $docState['prefill_paths'][$name] ?? null;    // existing valid file path
            @endphp

            <div class="col-md-6 mb-3">
              <div class="upload-tile h-100">
                <div class="upload-tile-head">
                  <span class="title">{{ $label }}</span>
                  @if(!$must && $prefill)
                    <span class="badge badge-success ml-2">Current & Valid</span>
                  @else
                    <span class="badge badge-warning ml-2">Missing / Expired</span>
                  @endif
                </div>

                {{-- If document is valid, show only the info + View link (NO upload input) --}}
                @if(!$must && $prefill)
                  <div class="small text-muted mb-1">Using your existing document.</div>
                  <a class="btn btn-sm btn-light" href="{{ asset('public/'.$prefill) }}" target="_blank">
                    <i class="fas fa-external-link-alt mr-1"></i> View file
                  </a>
                @else
                  {{-- Needs upload: show real drag-and-drop tile + required input --}}
                  <label class="upload-drop">
                    <i class="fas fa-cloud-upload-alt upload-icon" aria-hidden="true"></i>
                    <div class="upload-help">
                      <strong>Click to upload</strong> or drag & drop
                      <div class="text-muted">PDF (max 2MB)</div>
                    </div>
                    <input
                      type="file"
                      name="{{ $name }}"
                      class="upload-input"
                      accept=".pdf"
                      required>
                  </label>
                  @error($name)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                @endif
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </div>

    {{-- ======== OREA FORMS (always new uploads) ======== --}}
    <div class="card form-card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-file-signature mr-2"></i> OREA Forms</h5>
        <small class="text-muted">New uploads are required</small>
      </div>
      <div class="card-body row">
        <div class="col-md-6 mb-3">
          <div class="upload-tile">
            <div class="upload-tile-head">
              <span class="title">OREA 410 Form</span>
              <span class="badge badge-light ml-2">Required</span>
            </div>
            <label class="upload-drop">
              <i class="fas fa-cloud-upload-alt upload-icon"></i>
              <div class="upload-help">
                <strong>Click to upload</strong> or drag & drop
                <div class="text-muted">PDF (max 2MB)</div>
              </div>
              <input type="file" name="orea_410_form" class="upload-input" accept=".pdf" required>
            </label>
            @error('orea_410_form')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </div>
        </div>

        <div class="col-md-6 mb-3">
          <div class="upload-tile">
            <div class="upload-tile-head">
              <span class="title">OREA 400 Form</span>
              <span class="badge badge-light ml-2">Required</span>
            </div>
            <label class="upload-drop">
              <i class="fas fa-cloud-upload-alt upload-icon"></i>
              <div class="upload-help">
                <strong>Click to upload</strong> or drag & drop
                <div class="text-muted">PDF (max 2MB)</div>
              </div>
              <input type="file" name="orea_400_form" class="upload-input" accept=".pdf" required>
            </label>
            @error('orea_400_form')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </div>
        </div>
      </div>
    </div>

    {{-- ======== APPLICATION DETAILS ======== --}}
    <div class="card form-card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="far fa-calendar-alt mr-2"></i> Application Details</h5>
      </div>
      <div class="card-body row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Requested Move-in Date <span class="text-danger">*</span></label>
          <input type="date"
           name="requested_move_in"
           class="form-control"
           required
           min="{{ now()->addDay()->toDateString() }}">

          @error('requested_move_in')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Remarks (max 100 chars)</label>
          <input type="text" name="remarks" maxlength="100" class="form-control" placeholder="Anything the landlord should know?">
          @error('remarks')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-end">
      <button type="submit" class="btn btn-primary" id="propertyApplyBtn">
        <i class="fas fa-paper-plane mr-1"></i> Submit Application
      </button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('propertyApplyForm');
  const btn  = document.getElementById('propertyApplyBtn');
  if (!form || !btn) return;

  const originalHTML = btn.innerHTML;
  let confirming = false;

  function lockBtn() {
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>Submitting...';
  }
  function unlockBtn() {
    btn.disabled = false;
    btn.innerHTML = originalHTML;
  }
  function hideLoader() {
    if (window.AppLoader && typeof AppLoader.hide === 'function') AppLoader.hide();
    const el = document.getElementById('app-loader');
    if (el) el.classList.remove('is-active');
  }

  function openConfirm() {
    if (confirming) return;
    confirming = true;

    // If SweetAlert2 is not available, use native confirm
    if (typeof Swal === 'undefined') {
      const ok = confirm('Submit application? You won’t be able to edit after submission.');
      confirming = false;
      if (ok) {
        form.dataset.confirmed = '1';
        lockBtn();
        if (form.requestSubmit) form.requestSubmit(); else form.submit();
      } else {
        unlockBtn();
        hideLoader();
      }
      return;
    }

    Swal.fire({
      title: 'Submit application?',
      html: 'You won’t be able to edit these documents after submission.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Yes, submit',
      cancelButtonText: 'Review again',
      reverseButtons: true,
      allowOutsideClick: false,
      allowEscapeKey: true,
      willOpen: () => { unlockBtn(); hideLoader(); }
    }).then((res) => {
      confirming = false;
      if (res.isConfirmed) {
        form.dataset.confirmed = '1';
        lockBtn();
        if (form.requestSubmit) form.requestSubmit(); else form.submit();
      } else {
        unlockBtn();
        hideLoader();
      }
    });
  }

  // Intercept native submits (capture) so we beat other listeners
  form.addEventListener('submit', function (e) {
    if (form.dataset.confirmed === '1') return; // already confirmed once
    e.preventDefault();
    e.stopImmediatePropagation();
    openConfirm();
  }, true);

  // Intercept button click (extra safety)
  btn.addEventListener('click', function (e) {
    if (form.dataset.confirmed === '1') return;
    e.preventDefault();
    e.stopImmediatePropagation();
    openConfirm();
  });

  // Intercept Enter key submit (except in textareas/RTEs)
  form.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || e.shiftKey) return;
    const tag = (document.activeElement?.tagName || '').toLowerCase();
    if (tag === 'textarea' || document.activeElement?.closest('.ck-editor')) return;
    if (form.dataset.confirmed === '1') return;
    e.preventDefault();
    e.stopImmediatePropagation();
    openConfirm();
  });

  // Optional: show selected filename in your drop tiles
  document.addEventListener('change', function(e){
    if (!e.target.matches('.upload-input')) return;
    const label = e.target.closest('.upload-drop');
    if (!label) return;
    const name = e.target.files && e.target.files.length ? e.target.files[0].name : '';
    if (name) {
      const help = label.querySelector('.upload-help');
      if (help) help.innerHTML = `<strong>${name}</strong><div class="text-muted">Ready to upload</div>`;
    }
  });
});
</script>
@endpush


