@extends('layouts.admin')
@section('title', 'Landlord Profile Details')

@push('styles')
<style>
    .table-kv th {
        width: 40%;
        background-color: #f8f9fa;
        font-weight: 600;
    }
    .badge-dark {
        background-color: #343a40;
        color: #fff;
    }
    .nav-tabs .nav-link.tab-alert,
    .nav-tabs .nav-link.tab-alert i { color: #c62828 !important; }
    body.role-admin .content-wrapper .nav-tabs .nav-link.tab-alert { border-color: #c62828 !important; }
</style>
@endpush

@section('content')
@php
    $status = $profile->status ?? 'Pending';
    $statusBadgeClass = [
        'Pending'    => 'badge-warning',
        'Approved'   => 'badge-success',
        'Rejected'   => 'badge-danger',
        'Incomplete' => 'badge-secondary',
    ][$status] ?? 'badge-secondary';
    // add/update by tanmay das 02-12-26 - KYC badge in the header; the KYC tab stays red until KYC is approved
    [$kycLabel, $kycBadge] = \App\Models\TenantKycVerification::statusBadge($kyc->status ?? null);
    $kycDone = $kyc && $kyc->isApproved();
@endphp

<div class="mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h4 class="mb-1">
                <i class="fas fa-user-tie text-primary mr-1"></i> Landlord Profile
                @if($user->landlord_id)
                    <span class="badge badge-dark mr-2" style="font-size: 0.9rem;">
                        <i class="fas fa-hashtag"></i>{{ $user->landlord_id }}
                    </span>
                @endif
            </h4>
        </div>

        <div class="btn-group">
            <a href="{{ route('admin.landlord.profiles.index') }}" class="btn btn-sm btn-light">
                <i class="fas fa-arrow-left"></i> Back
            </a>

            @if($profile->status !== 'Approved')
                <form method="POST"
                      action="{{ route('admin.landlord.profiles.approve', $profile) }}"
                      class="d-inline"
                      id="approveForm">
                    @csrf
                    <button type="submit" class="btn btn-success btn-sm" style="border-radius: 0; padding-bottom: 10px;" id="approveBtn">
                        <i class="fas fa-check-circle"></i> Approve
                    </button>
                </form>
            @endif

            @if($profile->status !== 'Rejected')
                <button class="btn btn-danger btn-sm" data-toggle="modal" data-target="#rejectModal">
                    <i class="fas fa-times-circle"></i> Reject
                </button>
            @endif
        </div>
    </div>

    <div>
        <span class="badge {{ $statusBadgeClass }} align-self-center mx-2" style="font-size:.95rem;">
            Status: {{ $status }}
        </span>
        <span class="badge {{ $kycBadge }} align-self-center" style="font-size:.95rem;">
            KYC: {{ $kycLabel }}
        </span>
    </div>

    @if($status === 'Rejected' && filled($profile->admin_note))
        <div class="alert alert-danger mb-0 mt-2">
            <strong>Admin Note:</strong> {{ $profile->admin_note }}
        </div>
    @endif
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" id="ll-profile-tab" data-toggle="tab" href="#ll-profile" role="tab">
            <i class="fas fa-user mr-1"></i> Personal Info
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" id="ll-docs-tab" data-toggle="tab" href="#ll-docs" role="tab">
            <i class="fas fa-folder-open mr-1"></i> Documents
        </a>
    </li>
    {{-- add/update by tanmay das 02-12-26 --}}
    <li class="nav-item">
        <a class="nav-link {{ $kycDone ? '' : 'tab-alert' }}" id="ll-kyc-tab" data-toggle="tab" href="#ll-kyc" role="tab">
            <i class="fas fa-id-card mr-1"></i> KYC Details
            @unless($kycDone)<span class="sr-only"> (KYC not complete)</span>@endunless
        </a>
    </li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="ll-profile" role="tabpanel" aria-labelledby="ll-profile-tab">
        <div class="card form-card">
            <div class="card-header">
                <h5 class="mb-0">Personal Information</h5>
            </div>
            <div class="card-body">
                @include('partials.landlord-profile.personal-info', [
                    'user'          => $user,
                    'profile'       => $profile,
                    'kyc'           => $kyc,
                    'showAdminMeta' => true,
                ])
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="ll-docs" role="tabpanel" aria-labelledby="ll-docs-tab">
        <div class="card form-card">
            <div class="card-header">
                <h5 class="mb-0">Government ID Documents</h5>
            </div>
            <div class="card-body">
                @include('partials.landlord-profile.documents', ['documents' => $documents])
            </div>
        </div>
    </div>

    <div class="tab-pane fade" id="ll-kyc" role="tabpanel" aria-labelledby="ll-kyc-tab">
        <div class="card form-card">
            <div class="card-header">
                <h5 class="mb-0">KYC Details</h5>
            </div>
            <div class="card-body">
                @include('partials.landlord-profile.kyc', ['user' => $user, 'profile' => $profile, 'kyc' => $kyc])
            </div>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form method="POST" action="{{ route('admin.landlord.profiles.reject', $profile) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title">Reject Landlord Profile</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Reason <span class="text-danger">*</span></label>
                    <textarea name="reason" class="form-control" rows="4" required placeholder="Explain why this landlord registration was rejected..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-dismiss="modal" type="button">Cancel</button>
                <button class="btn btn-danger" type="submit">Reject</button>
            </div>
        </form>
    </div>
</div>

@include('partials.document-preview')
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('approveForm');
    const btn  = document.getElementById('approveBtn');
    if (!form || !btn) return;

    const originalHTML = btn.innerHTML;

    function lockBtn() {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>Approving...';
    }
    function unlockBtn() {
        btn.disabled = false;
        btn.innerHTML = originalHTML;
    }

    function confirmApprove() {
        Swal.fire({
            title: 'Approve landlord profile?',
            html: 'This will mark the landlord profile as <strong>Approved</strong> and allow them to proceed to KYC verification.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, approve',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            allowOutsideClick: false
        }).then((res) => {
            if (res.isConfirmed) {
                form.dataset.confirmed = '1';
                lockBtn();
                if (form.requestSubmit) form.requestSubmit(); else form.submit();
            } else {
                unlockBtn();
            }
        });
    }

    form.addEventListener('submit', function (e) {
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();
        e.stopImmediatePropagation();
        confirmApprove();
    }, true);

    btn.addEventListener('click', function (e) {
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();
        e.stopImmediatePropagation();
        confirmApprove();
    });
});
</script>
@endpush
