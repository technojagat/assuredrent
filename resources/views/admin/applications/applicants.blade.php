{{-- add/update by tanmay das 19-10-26: every applicant for one property as cards -- the landlord's applicants page
     (landlord/applications/applicants) for admin, read-only: no finalize, screening, payment or contact actions.
     Same card styles (partials/applicant-card-styles). Opened from "All Applications". --}}
@extends('layouts.admin')

@section('title', 'Applicants — ' . $property->property_title)

@push('styles')
@include('partials.applicant-card-styles')
@endpush

@section('content')
@php
    // back to the All Applications list with its filters when that is where the admin came from
    $prev = url()->previous();
    $back = str_starts_with($prev, route('admin.applications.all')) ? $prev : route('admin.applications.all');
    $defaultAvatar = \App\Support\DefaultAvatar::url();
@endphp
<div class="card shadow-sm mb-3">
    <div class="card-header d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center min-w-0">
            @include('partials.property-cover-thumb', ['property' => $property])
            <div class="ml-3">
                <h4 class="mb-0"><span class="property-name">{{ $property->property_title }}</span></h4>
                <div class="small mt-1">
                    @if ($property->property_identifier)
                        <span class="badge badge-dark"><i class="fas fa-hashtag" aria-hidden="true"></i> {{ $property->property_identifier }}</span>
                    @endif
                    <span class="text-muted ml-1">Landlord: {{ optional($property->user)->name ?? '—' }}</span>
                    <span class="text-muted ml-1">&middot; {{ $applicants->total() }} applicant(s)</span>
                </div>
            </div>
        </div>
        <a href="{{ $back }}" class="btn btn-light btn-sm"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back to Property Applications</a>
    </div>
</div>

@if ($applicants->isEmpty())
    <div class="card"><div class="card-body text-center text-muted py-5">No applications for this property yet.</div></div>
@else
<div class="row">
    @foreach ($applicants as $i => $row)
        @php
            $bgStatus = $row->landlord_background_check_status ?? '';
            [$bgBadge, $bgText] = $bgStatus === 'checked' ? ['success', 'Completed'] : ($bgStatus === 'pending' ? ['warning', 'Initiated'] : ['light', 'Not requested']);
            $ivStatus = $row->income_verification_status ?? '';
            [$ivBadge, $ivText] = [
                'verified' => ['success', 'Verified'], 'email_sent' => ['warning', 'Initiated'], 'in_progress' => ['warning', 'In progress'],
                'failed' => ['danger', 'Failed'], 'expired' => ['secondary', 'Expired'], 'cancelled' => ['secondary', 'Cancelled'],
            ][$ivStatus] ?? ['light', 'Not requested'];
            $creditBand = null;
            if (!is_null($row->credit_score) && $row->credit_score_max) {
                $creditBand = collect(\App\Models\TenantProfile::creditScoreBands((int) $row->credit_score_max)['bands'])
                    ->last(fn ($band) => $row->credit_score >= $band['from']);
            }
            $consentCount = (int) ($consentCounts[$row->app_id] ?? 0);
            $lastSend = $lastSends->get($row->app_id);
            $showAgreement = $lastSend || $row->agreement_id;
        @endphp
        <div class="col-12 col-lg-6 mb-3">
            {{-- no "finalized" outline here: finalizing a tenant is the landlord's feature, admin only views --}}
            <div class="card applicant-card h-100 mb-0">
                <div class="applicant-head">
                    <img src="{{ $row->tenant_avatar_url ?: $defaultAvatar }}"
                         alt="{{ $row->tenant_avatar_url ? 'Profile picture of ' . $row->tenant_name : 'No profile picture for ' . $row->tenant_name }}"
                         class="rounded-circle tenant-avatar" onerror="this.onerror=null;this.src='{{ $defaultAvatar }}';">
                    <div class="min-w-0 flex-grow-1">
                        <div class="applicant-name">{{ $row->tenant_name }}</div>
                        <div class="applicant-badges">
                            @if ($row->tenant_code)<span class="badge badge-dark">{{ $row->tenant_code }}</span>@endif
                            @if ($row->kyc_status === 'approved')
                                <span class="kyc-tick" tabindex="0" data-toggle="tooltip" data-placement="top" title="KYC Verified">
                                    <i class="fas fa-check" aria-hidden="true"></i><span class="sr-only">KYC Verified</span></span>
                            @elseif ($row->kyc_status === 'pending_review')
                                <span class="badge badge-info">KYC Under Review</span>
                            @else
                                <span class="badge badge-secondary">KYC Not Verified</span>
                            @endif
                        </div>
                        <div class="applicant-appno">
                            <a href="{{ route('admin.applications.show', $row->app_id) }}" title="View Application"><span class="application-no">{{ $row->application_id ?? '—' }}</span></a>
                            <span class="badge badge-{{ ['Approved' => 'success', 'Rejected' => 'danger'][$row->status] ?? 'warning' }}">{{ \App\Models\TenantApplication::landlordStatusLabelFor($row->status, (bool) $row->inspection_report_file) }}</span>
                        </div>
                    </div>
                    <span class="badge badge-light applicant-slno" title="Sl. No.">#{{ $applicants->firstItem() + $i }}</span>
                </div>

                <div class="applicant-body">
                    <div class="applicant-section-title">Screening</div>
                    <div class="screen-grid">
                        <div class="screen-tile">
                            <div class="screen-tile-label">Background Check</div>
                            <div class="screen-tile-value"><span class="badge badge-{{ $bgBadge }}">{{ $bgText }}</span></div>
                        </div>
                        <div class="screen-tile">
                            <div class="screen-tile-label">Income Verification</div>
                            <div class="screen-tile-value"><span class="badge badge-{{ $ivBadge }}">{{ $ivText }}</span></div>
                        </div>
                        {{-- add/update by tanmay das 11-12-26: Canadian Criminal Record Check, read-only --}}
                        @php
                            $crcCheck = $crcChecks->get($row->app_id);
                            [$crcBadge, $crcText] = \App\Models\CriminalRecordCheck::badgeFor($crcCheck);
                        @endphp
                        <div class="screen-tile">
                            <div class="screen-tile-label" title="Canadian Criminal Record Check">Criminal Record Check</div>
                            <div class="screen-tile-value">
                                <span class="badge badge-{{ $crcBadge }}">{{ $crcText }}</span>
                                @if($crcCheck && $crcCheck->isPaid() && \App\Support\AdminAccess::can('admin.criminal_record_checks.show'))
                                    <a href="{{ route('admin.criminal_record_checks.show', $crcCheck) }}" class="btn btn-sm btn-outline-secondary btn-compact" title="View criminal record check" aria-label="View criminal record check">
                                        <i class="far fa-eye" aria-hidden="true"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                        <div class="screen-tile">
                            <div class="screen-tile-label">Credit Score</div>
                            <div class="screen-tile-value">
                                @if (!is_null($row->credit_score))
                                    <span class="text-nowrap"><strong>{{ $row->credit_score }}</strong><span class="text-muted"> / {{ $row->credit_score_max }}</span></span>
                                    @if ($creditBand)
                                        @php
                                            [$bandClass, $bandIcon] = [
                                                'Poor' => ['credit-band-poor', 'fa-exclamation-circle'], 'Fair' => ['credit-band-fair', 'fa-minus-circle'],
                                                'Good' => ['credit-band-good', 'fa-check-circle'], 'Very Good' => ['credit-band-very-good', 'fa-thumbs-up'],
                                                'Excellent' => ['credit-band-excellent', 'fa-star'],
                                            ][$creditBand['label']] ?? ['badge-light', 'fa-circle'];
                                        @endphp
                                        <span class="badge credit-band-badge {{ $bandClass }}"><i class="fas {{ $bandIcon }} mr-1"></i>{{ $creditBand['label'] }}</span>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </div>
                        </div>
                        <div class="screen-tile">
                            <div class="screen-tile-label">Contact Consent</div>
                            <div class="screen-tile-value">
                                @if ($consentCount)
                                    <span class="badge badge-success">Saved &middot; {{ $consentCount }} point{{ $consentCount > 1 ? 's' : '' }}</span>
                                @elseif ($row->contact_info_requested_at)
                                    <span class="badge badge-warning">Not recorded</span>
                                @else
                                    <span class="badge badge-light">Not given yet</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($showAgreement)
                        @php
                            $sentState = $lastSend ? (['sent' => 'done', 'failed' => 'error'][$lastSend->status] ?? 'wait') : ($row->agreement_id ? 'done' : 'idle');
                            $signedState = $row->signed_agreement_file ? 'done' : ($lastSend ? 'wait' : 'idle');
                            $agrState = $row->agreement_id ? 'done' : 'idle';
                            $inspState = $row->inspection_report_file ? 'done' : ($row->agreement_id ? 'wait' : 'idle');
                            $stepIcon = ['done' => 'fa-check', 'wait' => 'fa-clock', 'error' => 'fa-times', 'idle' => 'fa-minus'];
                            $stepText = ['done' => 'done', 'wait' => 'waiting', 'error' => 'failed', 'idle' => 'not started'];
                        @endphp
                        <div class="applicant-section-title">Agreement</div>
                        <ol class="agr-steps" aria-label="Agreement progress for {{ $row->tenant_name }}">
                            <li class="agr-step is-{{ $sentState }}">
                                <span class="agr-step-dot"><i class="fas {{ $stepIcon[$sentState] }}" aria-hidden="true"></i></span>
                                <span class="agr-step-label">Sent<span class="sr-only">: {{ $stepText[$sentState] }}</span></span>
                                <span class="agr-step-sub">{{ $lastSend && $lastSend->sent_at ? $lastSend->sent_at->format('d M') : ($lastSend ? ucfirst($lastSend->status) : '—') }}</span>
                            </li>
                            <li class="agr-step is-{{ $signedState }}">
                                <span class="agr-step-dot"><i class="fas {{ $stepIcon[$signedState] }}" aria-hidden="true"></i></span>
                                <span class="agr-step-label">Signed<span class="sr-only">: {{ $stepText[$signedState] }}</span></span>
                                <span class="agr-step-sub">
                                    @if (\App\Support\StoredFile::exists($row->signed_agreement_file))
                                        <a href="{{ route('admin.applications.document', [$row->app_id, 'type' => 'signed']) }}" target="_blank" rel="noopener" class="agr-step-link"
                                           aria-label="View the signed agreement from {{ $row->tenant_name }} (opens in a new tab)">View <i class="fas fa-eye ml-1" aria-hidden="true"></i></a>
                                    @elseif ($row->signed_agreement_file)
                                        <span class="text-muted" title="The uploaded file is not available on the server">file missing</span>
                                    @elseif ($row->agreement_sign_by && $lastSend)
                                        due {{ \Carbon\Carbon::parse($row->agreement_sign_by)->format('d M') }}
                                    @else — @endif
                                </span>
                            </li>
                            <li class="agr-step is-{{ $agrState }}">
                                <span class="agr-step-dot"><i class="fas {{ $stepIcon[$agrState] }}" aria-hidden="true"></i></span>
                                <span class="agr-step-label">Agreement<span class="sr-only">: {{ $stepText[$agrState] }}</span></span>
                                <span class="agr-step-sub">
                                    @if ($row->agreement_id)<span class="text-success font-weight-bold">Issued</span>@else — @endif
                                </span>
                            </li>
                            <li class="agr-step is-{{ $inspState }}">
                                <span class="agr-step-dot"><i class="fas {{ $stepIcon[$inspState] }}" aria-hidden="true"></i></span>
                                <span class="agr-step-label">Inspection<span class="sr-only">: {{ $stepText[$inspState] }}</span></span>
                                <span class="agr-step-sub">
                                    @if (\App\Support\StoredFile::exists($row->inspection_report_file))
                                        <a href="{{ route('admin.applications.document', [$row->app_id, 'type' => 'inspection']) }}" target="_blank" rel="noopener" class="agr-step-link"
                                           aria-label="View the move-in inspection report from {{ $row->tenant_name }} (opens in a new tab)">View <i class="fas fa-eye ml-1" aria-hidden="true"></i></a>
                                    @elseif ($row->inspection_report_file)
                                        <span class="text-muted" title="The uploaded file is not available on the server">file missing</span>
                                    @else {{ $row->agreement_id ? 'pending' : '—' }} @endif
                                </span>
                            </li>
                        </ol>
                        <div class="agr-meta">
                            @if ($row->agreement_id)<span><i class="fas fa-file-contract" aria-hidden="true"></i> <span class="application-no">{{ $row->agreement_id }}</span></span>@endif
                            @if ($row->final_move_on_date)<span><i class="fas fa-truck-moving" aria-hidden="true"></i> Move-in <strong>{{ \Carbon\Carbon::parse($row->final_move_on_date)->format('d M Y') }}</strong></span>@endif
                        </div>
                    @endif

                    <div class="applicant-applied">
                        <span class="applicant-applied-label">Applied On</span>
                        <span>{{ $row->applied_on_short ?? '—' }}</span>
                    </div>
                </div>

                <div class="card-footer">
                    <div class="applicant-actions">
                        {{-- add/update by tanmay das 19-10-26: one "View Details" button (was View Application + Tenant Profile).
                             It opens the admin application page, which has the landlord's tabs: Application Info, Tenant
                             Profile (all eight sub-tabs), Agreement and Move-in Checklist. --}}
                        <a href="{{ route('admin.applications.show', $row->app_id) }}" class="btn btn-primary applicant-profile-btn"
                           aria-label="View details of {{ $row->tenant_name }}'s application {{ $row->application_id }}">
                            <i class="fas fa-eye mr-1" aria-hidden="true"></i> View Details
                        </a>
                    </div>
                    {{-- add/update by tanmay das 19-10-26: admin sees the tenant's contact details directly -- the landlord's
                         "Request for Contact info" step doesn't apply to admin. Same strip the landlord gets after a request. --}}
                    <div class="applicant-contact">
                        <span class="applicant-contact-row">
                            <i class="fas fa-phone-alt" aria-hidden="true"></i>
                            @if ($row->tenant_mobile)
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', $row->tenant_mobile) }}" aria-label="Call {{ $row->tenant_name }}">{{ $row->tenant_mobile }}</a>
                            @else
                                <span class="text-muted">No mobile</span>
                            @endif
                        </span>
                        <span class="applicant-contact-row">
                            <i class="fas fa-envelope" aria-hidden="true"></i>
                            @if ($row->tenant_email)
                                <a href="mailto:{{ $row->tenant_email }}" aria-label="Email {{ $row->tenant_name }}">{{ $row->tenant_email }}</a>
                            @else
                                <span class="text-muted">No email</span>
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@if ($applicants->hasPages())
    <div class="d-flex justify-content-center">{{ $applicants->links('pagination::bootstrap-4') }}</div>
@endif
@endif
@endsection
