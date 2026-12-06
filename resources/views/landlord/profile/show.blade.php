{{-- resources/views/landlord/profile/show.blade.php --}}
@extends('layouts.admin')
@section('title', 'My Profile')

@push('styles')
<style>
    .badge-primary {
        background: var(--primary);
        color: #fff;
    }
    .card-header.d-flex::after {
        display: none;
    }
    .tab-pane > .card > .card-header.d-flex {
        flex-direction: row;
        align-items: center !important;
        text-align: left;
        gap: .5rem;
    }
    .table-kv th {
        width: 40%;
        background-color: #f8f9fa;
        font-weight: 600;
    }
</style>
@endpush

@section('content')
@php
    $status = $profile->status ?? 'Incomplete';
    $statusBadgeClass = [
        'Pending'    => 'badge-warning',
        'Approved'   => 'badge-success',
        'Rejected'   => 'badge-danger',
        'Incomplete' => 'badge-secondary',
    ][$status] ?? 'badge-secondary';

    $kycStatus = $kyc->status ?? null;
    $kycInfo = match (true) {
        $kycStatus === 'approved'       => ['badge-success', 'fa-check-circle', 'KYC: Verified', null],
        $kycStatus === 'pending_review' => ['badge-info', 'fa-hourglass-half', 'KYC: Under Review', ['View Status', 'btn-outline-info']],
        $kycStatus === 'pending'        => ['badge-warning', 'fa-exclamation-triangle', 'KYC: In Progress', ['Continue KYC', 'btn-warning']],
        $kycStatus === 'rejected'       => ['badge-danger', 'fa-times-circle', 'KYC: Rejected', ['Try Again', 'btn-danger']],
        $status !== 'Approved'          => ['badge-light', 'fa-lock', 'KYC: After Profile Approval', null],
        default                         => ['badge-warning', 'fa-exclamation-triangle', 'KYC: Not Verified', ['Verify Now', 'btn-warning']],
    };
@endphp

@if(session('info'))
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="fas fa-info-circle mr-2"></i>{{ session('info') }}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
@endif

{{-- Status Header --}}
<div class="card form-card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h4 class="mb-1">My Profile
                @if(auth()->user()->landlord_id)
                    <span class="badge badge-dark" style="font-size:1rem;">
                        Landlord ID: {{ auth()->user()->landlord_id }}
                    </span>
                @endif
            </h4>
        </div>

        <div class="ml-auto profile-status-group">
            <span class="badge {{ $statusBadgeClass }}" style="font-size:.95rem;">
                Status: {{ $status }}
            </span>
            <span class="badge {{ $kycInfo[0] }} kyc-status-badge" style="font-size:.95rem;"
                  @if($status !== 'Approved' && !$kycStatus) title="Identity verification (KYC) opens once your profile is approved" @endif>
                <i class="fas {{ $kycInfo[1] }} mr-1" aria-hidden="true"></i>{{ $kycInfo[2] }}
            </span>
            @if($kycInfo[3] && $status === 'Approved')
                <a href="{{ route('landlord.kyc.start') }}" class="btn btn-sm {{ $kycInfo[3][1] }} kyc-status-action">
                    <i class="fas fa-id-card mr-1" aria-hidden="true"></i>{{ $kycInfo[3][0] }}
                </a>
            @endif
        </div>
    </div>

    @if($status === 'Incomplete')
        <div class="alert alert-warning mb-3 mx-3 d-flex flex-wrap justify-content-between align-items-center">
            <span><i class="fas fa-exclamation-triangle mr-2"></i>Please upload your Government ID Proof to submit your landlord registration for admin approval.</span>
            <a href="{{ route('landlord.onboarding.documents') }}" class="btn btn-sm btn-primary mt-2 mt-sm-0">
                <i class="fas fa-upload mr-1"></i> Upload Government ID
            </a>
        </div>
    @elseif($status === 'Pending')
        <div class="alert alert-info mb-3 mx-3">
            <i class="fas fa-hourglass-half mr-2"></i>Your landlord registration is currently under admin review. Your sidebar menus will unlock once approved, followed by KYC verification to list properties.
        </div>
    @elseif($status === 'Rejected' && !empty($profile->admin_note))
        <div class="alert alert-danger mb-3 mx-3 d-flex flex-wrap justify-content-between align-items-center">
            <div><strong><i class="fas fa-times-circle mr-1"></i>Rejected:</strong> {{ $profile->admin_note }}</div>
            <a href="{{ route('landlord.onboarding.documents') }}" class="btn btn-sm btn-danger mt-2 mt-sm-0">
                <i class="fas fa-redo mr-1"></i> Update &amp; Resubmit
            </a>
        </div>
    @elseif($status === 'Approved' && $kycStatus !== 'approved')
        <div class="alert alert-warning mb-3 mx-3 d-flex flex-wrap justify-content-between align-items-center">
            <span><i class="fas fa-id-card mr-2"></i>Your landlord registration is approved! Complete mandatory identity verification (KYC) to unlock <strong>Create Property</strong>.</span>
            <a href="{{ route('landlord.kyc.start') }}" class="btn btn-sm btn-warning mt-2 mt-sm-0">
                <i class="fas fa-id-card mr-1"></i> Complete KYC Now
            </a>
        </div>
    @endif
</div>

{{-- Tabs --}}
<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" id="ll-personal-tab" data-toggle="tab" href="#ll-personal" role="tab" aria-controls="ll-personal" aria-selected="true">
            <i class="fas fa-user mr-1"></i> Personal Info
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" id="ll-documents-tab" data-toggle="tab" href="#ll-documents" role="tab" aria-controls="ll-documents" aria-selected="false">
            <i class="fas fa-file-alt mr-1"></i> Documents
        </a>
    </li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="ll-personal" role="tabpanel" aria-labelledby="ll-personal-tab">
        <div class="card form-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-user mr-2"></i>Personal Information</h5>
                <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-user-edit mr-1"></i> Edit Account
                </a>
            </div>
            <div class="card-body">
                @include('partials.landlord-profile.personal-info', [
                    'user' => $user,
                    'profile' => $profile,
                    'kyc' => $kyc,
                ])
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="ll-documents" role="tabpanel" aria-labelledby="ll-documents-tab">
        <div class="card form-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i>Government ID Documents</h5>
                @if($status !== 'Approved')
                    <a href="{{ route('landlord.onboarding.documents') }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-edit mr-1"></i> {{ $documents->isNotEmpty() ? 'Edit' : 'Upload' }}
                    </a>
                @endif
            </div>
            <div class="card-body">
                @include('partials.landlord-profile.documents', ['documents' => $documents])
            </div>
        </div>
    </div>
</div>

@include('partials.document-preview')
@endsection

@if(session('profile_submitted'))
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    Swal.fire({
        icon: 'success',
        title: 'Profile Submitted',
        text: @json(session('profile_submitted')),
        confirmButtonText: 'OK',
        allowOutsideClick: false
    });
});
</script>
@endpush
@endif
