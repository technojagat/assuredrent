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
      $haveBank1    = isset($docs['BANK_STATEMENT_1']);
      $haveBank2    = isset($docs['BANK_STATEMENT_2']);
      $haveBank3    = isset($docs['BANK_STATEMENT_3']);
    @endphp

    <form method="POST" action="{{ route('tenant.app.step3.store') }}" enctype="multipart/form-data"
          class="js-lock-on-submit" id="step3Form"
          data-have-pay-slip-1="{{ $havePaySlip1 ? 1 : 0 }}"
          data-have-pay-slip-2="{{ $havePaySlip2 ? 1 : 0 }}"
          data-have-pay-slip-3="{{ $havePaySlip3 ? 1 : 0 }}"
          data-have-bank-1="{{ $haveBank1 ? 1 : 0 }}"
          data-have-bank-2="{{ $haveBank2 ? 1 : 0 }}"
          data-have-bank-3="{{ $haveBank3 ? 1 : 0 }}"
    >
      @csrf
      @include('tenant.partials.documents-form',['docs'=>$docs])

      <div class="d-flex justify-content-between">
        <a href="{{ route('tenant.app.step2') }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left mr-1"></i> Back</a>
        {{-- add/update by tanmay das 25-09-26: the profile is now submitted from step 4 (Credit Score) --}}
        <button type="submit" class="btn btn-primary js-primary-submit" id="step3FinishBtn">
          Save &amp; Next <i class="fas fa-arrow-right ml-1"></i>
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

{{-- legacy, disabled (add/update by tanmay das 25-09-26: was an HTML comment, which Blade still runs, so this 'Submit application?' dialog was live on step 3; the dialog now lives on step 4) @push('scripts')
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
@endpush --}}


@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  // Initialize the guard ONCE
  if (typeof TenantStep3Guard === 'function') {
    TenantStep3Guard({ formSel:'#step3Form', submitSel:'#step3FinishBtn' });
  }

  // add/update by tanmay das 25-09-26: the submit confirmation moved to step 4, which now submits the profile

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

  // add/update by tanmay das 01-09-26: the ID proof tiles accept an image as well as a PDF, but
  // an image is capped at 1MB server-side. Catch it here first -- a failed submit clears every
  // file input on this page, so the tenant would otherwise have to re-pick all nine documents.
  // Registered in the capture phase so it runs before the filename preview above; clearing the
  // input leaves that handler with no file, so it correctly leaves the original hint in place.
  document.querySelectorAll('.upload-drop .upload-help').forEach(function (help) {
    help.dataset.originalHtml = help.innerHTML;
  });

  document.addEventListener('change', function (e) {
    const input = e.target;
    if (!input.matches || !input.matches('.upload-input[data-image-max-bytes]')) return;

    const file = input.files && input.files[0];
    // A PDF falls through to the server's 2MB rule, same as every other document here.
    if (!file || !file.type.startsWith('image/')) return;

    const maxBytes = parseInt(input.dataset.imageMaxBytes, 10);
    if (!maxBytes || file.size <= maxBytes) return;

    input.value = '';

    const label = input.closest('.upload-drop');
    const help  = label ? label.querySelector('.upload-help') : null;
    if (help && help.dataset.originalHtml) help.innerHTML = help.dataset.originalHtml;

    const title = (input.closest('.upload-tile')?.querySelector('.title')?.innerText || 'Image').trim();
    const mb    = (file.size / (1024 * 1024)).toFixed(1);

    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: 'warning',
        title: 'Image too large',
        html: `<strong>${title}</strong> is ${mb}MB. An image must be 1MB or less &mdash; ` +
              'upload a smaller image, or a PDF of up to 2MB.'
      });
    }
  }, true);
});
</script>
@endpush


