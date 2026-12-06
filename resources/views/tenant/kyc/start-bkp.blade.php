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

            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-shield-alt mr-2"></i>
                        Identity Verification Required
                    </h5>
                </div>
                
                <div class="card-body text-center py-5">
                    <div class="mb-4">
                        <i class="fas fa-id-card fa-5x text-primary opacity-50"></i>
                    </div>
                    
                    <h3 class="mb-3">Verify Your Identity to Continue</h3>
                    
                    <p class="text-muted mb-4">
                        To ensure a safe and secure community, we need to verify your identity<br>
                        before you can view or apply for properties.
                    </p>
                    
                    @if(isset($pendingVerification) && $pendingVerification)
                        <div class="alert alert-info">
                            <i class="fas fa-hourglass-half mr-2"></i>
                            You have a pending verification. 
                            <a href="{{ route('tenant.kyc.pending') }}" class="alert-link">Check status</a>
                        </div>
                    @elseif(isset($rejectedVerification) && $rejectedVerification)
                        <div class="alert alert-danger">
                            <i class="fas fa-times-circle mr-2"></i>
                            Your previous verification was rejected. Please try again with valid documents.
                        </div>
                        <form method="POST" action="{{ route('tenant.kyc.initialize') }}" class="mt-3">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-lg px-5">
                                <i class="fas fa-redo mr-2"></i>
                                Try Again
                            </button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('tenant.kyc.initialize') }}">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-lg px-5">
                                <i class="fas fa-play mr-2"></i>
                                Start Verification
                            </button>
                        </form>
                        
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
@endsection