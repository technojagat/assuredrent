@extends('layouts.admin')

@section('title', 'KYC Verification Required')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    {{ session('warning') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="fas fa-info-circle mr-2"></i>
                    {{ session('info') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <div class="card shadow-sm">
           <!--      <div class="card-header bg-primary">
                    <h5 class="mb-0 text-white">
                        <i class="fas fa-shield-alt mr-2"></i>
                        Identity Verification Required
                    </h5>
                </div> -->
                
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-id-card fa-5x text-primary opacity-50"></i>
                    </div>
                    
                    <h3 class="mb-3">Verify Your Identity to Continue</h3>
                    
                    <p class="text-muted mb-4">
                        To ensure a safe and secure community, we need to verify your identity<br>
                        before you can view or apply for properties.
                    </p>
                    
                    {{-- PENDING REVIEW (waiting for admin) --}}
                    @if(isset($pendingReviewVerification) && $pendingReviewVerification)
                        <div class="alert alert-info">
                            <i class="fas fa-hourglass-half mr-2"></i>
                            Your identity has passed the automated check and is now pending manual review by our admin team.
                            <br>
                            You will be notified once the review is complete.
                        </div>
  <!--                       <div class="mt-3">
                            <a href="{{ route('tenant.kyc.pending_review') }}" class="btn btn-info">
                                <i class="fas fa-clock mr-2"></i>
                                Check Status
                            </a>
                        </div> -->
                    
                    {{-- PENDING (waiting for Didit) --}}
                    @elseif(isset($pendingVerification) && $pendingVerification)
                        <div class="alert alert-info">
                            <i class="fas fa-hourglass-half mr-2"></i>
                            You have a pending verification. 
                          <!--   <a href="{{ route('tenant.kyc.pending') }}" class="alert-link">Check status</a> -->
                        </div>
                        
                        <form method="POST" action="{{ route('tenant.kyc.reset') }}" class="d-inline-block" data-kyc-loading="Resetting…" 
                              onsubmit="return confirm('Are you sure you want to reset this verification? You will need to start the verification process again.');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger">
                                <i class="fas fa-redo-alt mr-2"></i>
                                Try Again
                            </button>
                        </form>
                    
                    {{-- REJECTED (by Didit or admin) --}}
                    @elseif(isset($rejectedVerification) && $rejectedVerification)
                        <div class="alert alert-danger">
                            <i class="fas fa-times-circle mr-2"></i>
                            Your verification was rejected.
                            @if($rejectedVerification->rejection_reason)
                                <br><strong>Reason:</strong> {{ $rejectedVerification->rejection_reason }}
                            @else
                                Please try again with valid documents.
                            @endif
                        </div>
                        {{-- add/update by tanmay das 03-08-26: hasn't accepted the admin-managed
                             KYC acknowledgement yet -- open the modal instead of submitting straight away --}}
                        @if($needsKycAcknowledgment)
                        <button type="button" class="btn btn-primary btn-lg px-5" data-toggle="modal" data-target="#kycAckModal">
                            <i class="fas fa-redo mr-2"></i>
                            Try Again
                        </button>
                        @else
                        <form method="POST" action="{{ route('tenant.kyc.initialize') }}" class="mt-3" data-kyc-loading="Starting verification…">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-lg px-5">
                                <i class="fas fa-redo mr-2"></i>
                                Try Again
                            </button>
                        </form>
                        @endif

                    {{-- NEW VERIFICATION --}}
                    @else
                        @if($needsKycAcknowledgment)
                        <button type="button" class="btn btn-primary btn-lg px-5" data-toggle="modal" data-target="#kycAckModal">
                            <i class="fas fa-play mr-2"></i>
                            Start Verification
                        </button>
                        @else
                        <form method="POST" action="{{ route('tenant.kyc.initialize') }}" data-kyc-loading="Starting verification…">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-lg px-5">
                                <i class="fas fa-play mr-2"></i>
                                Start Verification
                            </button>
                        </form>
                        @endif

                        <p class="text-muted small mt-3">
                            <i class="fas fa-lock mr-1"></i>
                            Your information is securely processed by Didit.me
                        </p>
                    @endif
                </div>
                
                <div class="card-footer bg-light">
                    <div class="row text-center">
                        <div class="col-4">
                            <i class="fas fa-check-circle text-success mb-2"></i>
                            <small class="d-block">Secure & Encrypted</small>
                        </div>
                        <div class="col-4">
                            <i class="fas fa-bolt text-warning mb-2"></i>
                            <small class="d-block">Takes 2-3 minutes</small>
                        </div>
                        <div class="col-4">
                            <i class="fas fa-shield-alt text-primary mb-2"></i>
                            <small class="d-block">Privacy Protected</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <a href="{{ route('tenant.app.show') }}" class="text-muted">
                    <i class="fas fa-arrow-left mr-1"></i>
                    Back to My Profile
                </a>
            </div>
        </div>
    </div>
</div>

{{-- add/update by tanmay das 03-08-26: shared KYC acknowledgement modal -- both the
     "Start Verification" and rejected "Try Again" buttons above open this same instance and
     submit to the same tenant.kyc.initialize route (no per-attempt id needed, this page is
     already scoped to the single logged-in tenant). KycController::initialize() re-validates
     and persists the acknowledgment (per tenant profile) server-side before proceeding --
     so this can't be skipped by tampering with the disabled Accept button client-side. --}}
@if($needsKycAcknowledgment)
<form id="kycCheckAckForm" method="POST" action="{{ route('tenant.kyc.initialize') }}">
  @csrf
</form>

@include('partials.required-documents-modal', [
    'requiredDocuments' => $kycAckItems,
    'formId' => 'kycCheckAckForm',
    'modalId' => 'kycAckModal',
    'title' => 'Accept Terms & Conditions',
    'introText' => 'Please read and accept the following before you start identity verification.',
    'dismissible' => true,
    'googleStyle' => true,
])

<script>
  document.addEventListener('DOMContentLoaded', function () {
    var kycAckForm = document.getElementById('kycCheckAckForm');
    var kycAckAcceptBtn = document.getElementById('kycAckModalAcceptBtn');

    if (kycAckAcceptBtn) {
      kycAckAcceptBtn.addEventListener('click', function () {
        // add/update by tanmay das 12-10-26: same loading state as the other KYC buttons
        if (kycAckAcceptBtn.dataset.busy) return;
        kycAckAcceptBtn.dataset.busy = '1';
        kycAckAcceptBtn.disabled = true;
        kycAckAcceptBtn.innerHTML = '<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>Starting verification…';
        kycAckForm.submit();
      });
    }
  });
</script>
@endif

{{-- add/update by tanmay das 12-10-26: Start / Try Again wait on Didit creating a session before the
     redirect, which can take several seconds. Show a spinner and block repeat clicks, so the tenant
     sees it working and doesn't create several Didit sessions. Runs after any confirm() (onsubmit). --}}
<script>
  document.querySelectorAll('form[data-kyc-loading]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      if (form.dataset.busy) { e.preventDefault(); return; }
      form.dataset.busy = '1';
      var btn = form.querySelector('button[type="submit"]');
      if (!btn) return;
      btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
      btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>' + form.dataset.kycLoading;
    });
  });
  // Restore the buttons if the page comes back from the browser's back/forward cache.
  window.addEventListener('pageshow', function (e) { if (e.persisted) window.location.reload(); });
</script>
@endsection