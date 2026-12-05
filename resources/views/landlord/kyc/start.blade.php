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
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-id-card fa-5x text-primary opacity-50"></i>
                    </div>

                    <h3 class="mb-3">Verify Your Identity to Continue</h3>

                    <p class="text-muted mb-4">
                        To ensure a safe and trusted rental community, landlords must verify their identity<br>
                        before creating properties or reviewing tenant applications.
                    </p>

                    {{-- PENDING REVIEW (waiting for admin) --}}
                    @if(isset($pendingReviewVerification) && $pendingReviewVerification)
                        <div class="alert alert-info">
                            <i class="fas fa-hourglass-half mr-2"></i>
                            Your identity has passed the automated check and is now pending manual review by our admin team.
                            <br>
                            You will be notified once the review is complete.
                        </div>

                    {{-- PENDING (waiting for Didit) --}}
                    @elseif(isset($pendingVerification) && $pendingVerification)
                        <div class="alert alert-info">
                            <i class="fas fa-hourglass-half mr-2"></i>
                            You have a pending verification in progress.
                        </div>

                        <form method="POST" action="{{ route('landlord.kyc.reset') }}" class="d-inline-block" data-kyc-loading="Resetting…"
                              onsubmit="return confirm('Are you sure you want to reset this verification? You will need to start the verification process again.');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger">
                                <i class="fas fa-redo-alt mr-2"></i>
                                Try Again
                            </button>
                        </form>

                    {{-- REJECTED --}}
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

                        @if($needsKycAcknowledgment)
                            <button type="button" class="btn btn-primary btn-lg px-5" data-toggle="modal" data-target="#landlordKycAckModal">
                                <i class="fas fa-redo mr-2"></i>
                                Try Again
                            </button>
                        @else
                            <form method="POST" action="{{ route('landlord.kyc.initialize') }}" class="mt-3" data-kyc-loading="Starting verification…">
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
                            <button type="button" class="btn btn-primary btn-lg px-5" data-toggle="modal" data-target="#landlordKycAckModal">
                                <i class="fas fa-play mr-2"></i>
                                Start Verification
                            </button>
                        @else
                            <form method="POST" action="{{ route('landlord.kyc.initialize') }}" data-kyc-loading="Starting verification…">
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
                            <small class="d-block">Secure &amp; Encrypted</small>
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
                <a href="{{ route('landlord.profile.show') }}" class="text-muted">
                    <i class="fas fa-arrow-left mr-1"></i>
                    Back to My Profile
                </a>
            </div>
        </div>
    </div>
</div>

@if($needsKycAcknowledgment)
<form id="landlordKycCheckAckForm" method="POST" action="{{ route('landlord.kyc.initialize') }}">
    @csrf
</form>

@include('partials.required-documents-modal', [
    'requiredDocuments' => $kycAckItems,
    'formId' => 'landlordKycCheckAckForm',
    'modalId' => 'landlordKycAckModal',
    'title' => 'Accept Terms & Conditions',
    'introText' => 'Please read and accept the following before you start identity verification.',
    'dismissible' => true,
    'googleStyle' => true,
])

<script>
document.addEventListener('DOMContentLoaded', function () {
    var kycAckForm = document.getElementById('landlordKycCheckAckForm');
    var kycAckAcceptBtn = document.getElementById('landlordKycAckModalAcceptBtn');

    if (kycAckAcceptBtn) {
        kycAckAcceptBtn.addEventListener('click', function () {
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
window.addEventListener('pageshow', function (e) { if (e.persisted) window.location.reload(); });
</script>
@endsection
