@extends('layouts.admin')
@section('title','Step 3: Basic Documents')

@push('styles')
  <style>

  #app-loader {
    position: fixed;
    inset: 0;
    display: none;           
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,0.8);
    z-index: 1600;          
    pointer-events: none;    
  }
  #app-loader.is-active {
    display: flex;           
    pointer-events: auto;    
  }

  .swal2-container {
    z-index: 2000 !important;
  }

  .badge-primary {
    background: var(--primary);
    color: #fff;
</style>

@endpush

@section('content')
@include('tenant.partials.wizard-progress', ['currentStep' => 3])

<div class="card">
  <div class="card-header spc-cheader"><h4>Step 3: Basic Documents</h4></div>
  <div class="card-body">
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    @php
      $haveIdProof1 = isset($docs['ID_PROOF_1']);
      $haveIdProof2 = isset($docs['ID_PROOF_2']);
      $havePaySlip1 = isset($docs['PAY_SLIP_1']);
      $havePaySlip2 = isset($docs['PAY_SLIP_2']);
      $havePaySlip3 = isset($docs['PAY_SLIP_3']);
      $haveCredit   = isset($docs['CREDIT_REPORT_']) || isset($docs['CREDIT_REPORT_1']);
      $haveBank1    = isset($docs['BANK_STATEMENT_1']);
      $haveBank2    = isset($docs['BANK_STATEMENT_2']);
      $haveBank3    = isset($docs['BANK_STATEMENT_3']);
    @endphp

    <form method="POST" action="{{ route('tenant.app.step3.store') }}" enctype="multipart/form-data"
          class="js-lock-on-submit" id="step3Form"
          data-have-pay-slip-1="{{ $havePaySlip1 ? 1 : 0 }}"
          data-have-pay-slip-2="{{ $havePaySlip2 ? 1 : 0 }}"
          data-have-pay-slip-3="{{ $havePaySlip3 ? 1 : 0 }}"
          data-have-credit-report="{{ $haveCredit ? 1 : 0 }}"
          data-have-bank-1="{{ $haveBank1 ? 1 : 0 }}"
          data-have-bank-2="{{ $haveBank2 ? 1 : 0 }}"
          data-have-bank-3="{{ $haveBank3 ? 1 : 0 }}"
    >
      @csrf
      @include('tenant.partials.documents-form',['docs'=>$docs])

      <div class="d-flex justify-content-between">
        <a href="{{ route('tenant.app.step2') }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left mr-1"></i> Back</a>
        <button type="submit" class="btn btn-primary js-primary-submit" id="step3FinishBtn">
          <i class="fas fa-check mr-1"></i> Create Profile
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

<!-- @push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
  TenantStep3Guard({ formSel:'#step3Form', submitSel:'#step3FinishBtn' });
});
</script>

<script>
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
</script>


  <script>
  document.addEventListener('DOMContentLoaded', function () {
    // Keep your existing step guard
    TenantStep3Guard({ formSel:'#step3Form', submitSel:'#step3FinishBtn' });

    const form = document.getElementById('step3Form');
    const finishBtn = document.getElementById('step3FinishBtn');

    // Intercept the submit to show confirmation
    form.addEventListener('submit', function (e) {
      // If we've already confirmed once, allow the native submit
      if (form.dataset.confirmed === '1') return;

      // Otherwise stop and ask for confirmation
      e.preventDefault();

      Swal.fire({
        title: 'Submit application?',
        html: 'You won’t be able to edit these documents after submission.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, submit',
        cancelButtonText: 'Review again',
        reverseButtons: true,
        allowOutsideClick: false,
        allowEscapeKey: true
      }).then((result) => {
        if (result.isConfirmed) {
          form.dataset.confirmed = '1';

          // Lock the button UI
          if (finishBtn) {
            finishBtn.disabled = true;
            finishBtn.innerHTML = '<span class="spinner-border spinner-border-sm mr-2"></span>Submitting...';
          }

          // Show loader ONLY now
          if (window.AppLoader) AppLoader.show();

          form.submit();
        }
      });

    });
  });
  </script>

  <script>
    // Your existing filename preview behavior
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
  </script>
@endpush -->


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  // Initialize the guard ONCE
  if (typeof TenantStep3Guard === 'function') {
    TenantStep3Guard({ formSel:'#step3Form', submitSel:'#step3FinishBtn' });
  }

  const form = document.getElementById('step3Form');
  const finishBtn = document.getElementById('step3FinishBtn');
  if (!form || !finishBtn || typeof Swal === 'undefined') return;

  const originalBtnHTML = finishBtn.innerHTML;
  let isConfirming = false;

  function hideLoader() {
    // If you use a global loader helper
    if (window.AppLoader && typeof AppLoader.hide === 'function') AppLoader.hide();
    // Or toggle your loader element directly
    const el = document.getElementById('app-loader');
    if (el) el.classList.remove('is-active');
  }

  function restoreButton() {
    finishBtn.disabled = false;
    finishBtn.innerHTML = originalBtnHTML;
  }

  function openConfirmDialog() {
    if (isConfirming) return;
    isConfirming = true;

    Swal.fire({
      title: 'Create Profile?',
      html: 'Please review your details carefully before submission.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Yes, Create',
      cancelButtonText: 'Review again',
      reverseButtons: true,
      allowOutsideClick: false,
      allowEscapeKey: true,
      willOpen: () => {
        // If some other handler already showed spinner/loader, reset now
        restoreButton();
        hideLoader();
      }
    }).then((res) => {
      isConfirming = false;
      if (res.isConfirmed) {
        // Allow native submit to proceed and let the global lock script run once
        form.dataset.confirmed = '1';
        finishBtn.disabled = true;
        finishBtn.innerHTML = '<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>Submitting...';
        if (form.requestSubmit) form.requestSubmit(); else form.submit();
      } else {
        // User chose "Review again" — clean UI
        restoreButton();
        hideLoader();
      }
    });
  }

  // Submit intercept — capture phase so we beat other listeners (like js-lock-on-submit)
  form.addEventListener('submit', function (e) {
    if (form.dataset.confirmed === '1') return; // already confirmed, let it pass
    e.preventDefault();
    e.stopImmediatePropagation();
    openConfirmDialog();
  }, true); // <-- capture

  // Button click intercept (extra safety)
  finishBtn.addEventListener('click', function (e) {
    if (form.dataset.confirmed === '1') return;
    e.preventDefault();
    e.stopImmediatePropagation();
    openConfirmDialog();
  });

  // Enter key inside form should open confirm (except in textareas/CKEditor)
  form.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || e.shiftKey) return;
    const tag = (document.activeElement?.tagName || '').toLowerCase();
    if (tag === 'textarea' || document.activeElement?.closest('.ck-editor')) return;
    if (form.dataset.confirmed === '1') return;
    e.preventDefault();
    e.stopImmediatePropagation();
    openConfirmDialog();
  });

  // File name preview (keep single listener)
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


