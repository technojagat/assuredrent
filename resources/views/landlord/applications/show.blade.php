@extends('layouts.admin')
@section('title', 'Tenant Application')

@push('styles')
    <style>
        /* add/update by tanmay das 19-10-26: Rate Tenant popup -- same star widget as the old rate page */
        #complaintTenantModal .cp-section-title { font-size: 1rem; font-weight: 700; margin-bottom: .5rem; }
        /* add/update by tanmay das 22-10-26: "Admin Response" block, tinted by the admin's decision */
        #complaintTenantModal .cp-admin-response { margin-top: 1rem; border: 1px solid; border-left-width: 4px; border-radius: .5rem; padding: .65rem .75rem .5rem; }
        #complaintTenantModal .cp-admin-title { font-size: 1rem; font-weight: 700; margin-bottom: .4rem; }
        /* add/update by tanmay das 22-10-26: tenant + complaint details in one 4-column table */
        .cp-one-table { table-layout: fixed; border: 1px solid #e2e8f0; }
        .cp-one-table thead th { background: #eef2f7 !important; color: #1C2E4A; font-size: 1rem; font-weight: 700;
            border-bottom: 1px solid #e2e8f0; padding: .6rem .75rem; }
        .cp-one-table tbody th { width: 18%; background: #f7f9fc; color: #475569; font-weight: 600; }
        .cp-one-table tbody td { width: 32%; color: #0f172a; font-weight: 500; overflow-wrap: anywhere; }
        .cp-one-table th, .cp-one-table td { padding: .6rem .75rem; vertical-align: middle; }
        .cp-one-table .cp-split { border-left: 2px solid #cbd5e1; }
        #complaintTenantModal .cp-admin-table { background: transparent; }
        #complaintTenantModal .cp-admin-table thead th { background: transparent !important; border-top: 0; border-bottom: 1px solid rgba(15, 23, 42, .12);
            font-size: 13px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .04em; padding: .35rem .6rem; }
        #complaintTenantModal .cp-admin-table td { border-top: 0; padding: .55rem .6rem; color: #0f172a; font-weight: 500; vertical-align: top; }
        #complaintTenantModal .cp-admin-rejected { background: #fdf2f2; border-color: #f5c2c2; border-left-color: #c62828; }
        #complaintTenantModal .cp-admin-rejected .cp-admin-title { color: #a61b1b; }
        #complaintTenantModal .cp-admin-approved { background: #eefaf3; border-color: #bfe6cf; border-left-color: #1b8a4c; }
        #complaintTenantModal .cp-admin-approved .cp-admin-title { color: #146c3b; }
        #complaintTenantModal .cp-admin-pending { background: #fff8e6; border-color: #f3dc9b; border-left-color: #b7791f; }
        #complaintTenantModal .cp-admin-pending .cp-admin-title { color: #8a5a12; }
        #complaintTenantModal .cp-admin-wait { margin-left: .5rem; font-size: 13px; color: #8a5a12; font-weight: 600; }
        #rateTenantModal .rt-section-title { font-size: 1rem; font-weight: 700; margin-bottom: .5rem; }
        #rateTenantModal .rt-static-stars .fa-star { color: #f5b301; margin-right: 2px; }
        #rateTenantModal .rt-stars { display: inline-flex; flex-direction: row-reverse; gap: .4rem; }
        #rateTenantModal .rt-stars input { position: absolute !important; opacity: 0 !important; width: 1px; height: 1px; overflow: hidden; }
        #rateTenantModal .rt-stars label { cursor: pointer; font-size: 1.9rem; line-height: 1; color: #ced4da; margin: 0;
                                           transition: transform .08s ease, color .08s ease; }
        #rateTenantModal .rt-stars label:hover,
        #rateTenantModal .rt-stars label:hover ~ label,
        #rateTenantModal .rt-stars input:checked ~ label { color: #f5b301; }
        #rateTenantModal .rt-stars label:hover { transform: scale(1.08); }
        #rateTenantModal .rt-stars input:focus-visible + label { outline: 2px solid #13806b; outline-offset: 2px; border-radius: 4px; }
        .app-details-grid {
            table-layout: fixed;
        }

        .app-details-grid th,
        .app-details-grid td {
            padding: .7rem .9rem;
            vertical-align: middle;
            word-break: break-word;
        }

        .app-details-grid th {
            width: 20%;
            background: #f7f9fc;
            color: #475569;
            font-weight: 600;
        }

        .app-details-grid td {
            width: 30%;
            color: #0f172a;
            font-weight: 500;
        }

        /* stack to label | value on phones instead of squeezing four columns */
        @media (max-width: 767.98px) {

            .app-details-grid,
            .app-details-grid tbody,
            .app-details-grid tr {
                display: block;
                width: 100%;
                min-width: 0;
            }

            .app-details-grid tr {
                display: flex;
                flex-wrap: wrap;
            }

            .app-details-grid th,
            .app-details-grid td {
                width: 50%;
            }

            .app-details-grid th:empty,
            .app-details-grid td:empty {
                display: none;
            }
        }
    </style>
@endpush

@section('content')
    <div class="container">

        {{-- Validation / runtime errors --}}
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mt-2" role="alert">
                <strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mt-2" role="alert">
                {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mt-2" role="alert">
                {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        @endif

        @php
            $isRejected = strtolower((string) $application->status) === 'rejected';
            $isApproved = strtolower((string) $application->status) === 'approved';

            $__stats = \App\Models\TenantRating::where('tenant_id', $application->tenant_id)
                ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as total')
                ->first();
            $__avg = $__stats->avg_rating ? round((float) $__stats->avg_rating, 2) : 0;
            $__count = (int) ($__stats->total ?? 0);
            $__filled = (int) floor($__avg);

            $__complaintsApproved = \App\Models\TenantComplaint::where('tenant_id', $application->tenant_id)
                ->where('status', 'approved')
                ->count();
        @endphp

        {{-- add/update by tanmay das 22-10-26: header re-laid out -- application no. + status + Back on top, then three
             panels (Tenant / Property / Application dates), then one action bar. Buttons and their rules are unchanged. --}}
        @php
            $__tenant = $application->tenant;
            $__property = $application->property;
            $__appliedOn = $application->appliedOnDate();
            $__propertyPlace = $__property
                ? trim(implode(', ', array_filter([$__property->property_city, $__property->property_state])))
                : '';
            $__statusClass = $isApproved ? 'badge-success' : ($isRejected ? 'badge-danger' : 'badge-warning');
        @endphp
        <div class="card form-card shadow-sm mb-3 app-head">
            <div class="app-head-top">
                <div class="app-head-title">
                    <span class="app-head-eyebrow">Application</span>
                    <h4 class="mb-0">
                        <span class="badge badge-dark app-head-no"><i class="fas fa-hashtag" aria-hidden="true"></i>
                            <span class="application-no">{{ $application->application_id }}</span></span>
                    </h4>
                    <span class="badge {{ $__statusClass }} app-head-status">
                        {{-- add/update by tanmay das 14-10-26: same wording as the applicants cards --}}
                        {{ $application->landlordStatusLabel() }}
                    </span>
                </div>
                <a href="{{ url()->previous() }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left mr-1"></i> Back
                </a>
            </div>

            <div class="card-body">
                <div class="row app-head-panels">
                    {{-- Tenant --}}
                    <div class="col-md-6 mb-3 mb-md-0">
                        <div class="app-head-panel">
                            <div class="app-head-label"><i class="fas fa-user mr-1" aria-hidden="true"></i> Tenant</div>
                            <div class="app-head-identity">
                                @if (optional($__tenant)->avatar_url)
                                    <img src="{{ $__tenant->avatar_url }}" alt="Profile picture of {{ $__tenant->name }}"
                                        class="app-head-avatar" onerror="this.onerror=null;this.src='{{ \App\Support\DefaultAvatar::url() }}';">
                                @else
                                    <img src="{{ \App\Support\DefaultAvatar::url() }}" alt="No profile picture for {{ optional($__tenant)->name ?? 'tenant' }}" class="app-head-avatar">
                                @endif
                                <div class="min-w-0">
                                    <div class="app-head-name">{{ optional($__tenant)->name ?? '—' }}</div>
                                    @if (optional($__tenant)->tenant_id)
                                        <span class="badge badge-light app-head-id">{{ $__tenant->tenant_id }}</span>
                                    @endif
                                </div>
                            </div>
                            <a href="{{ route('landlord.tenants.ratings.index', optional($__tenant)->id) }}"
                                class="app-head-rating text-decoration-none" title="View all ratings for this tenant">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="{{ $i <= $__filled ? 'fas' : 'far' }} fa-star text-warning" aria-hidden="true"></i>
                                @endfor
                                <strong class="ml-1">{{ $__avg }}</strong><span class="text-muted"> / 5</span>
                                <span class="text-muted ml-1">({{ $__count }} rating{{ $__count === 1 ? '' : 's' }})</span>
                            </a>
                        </div>
                    </div>

                    {{-- Property --}}
                    <div class="col-md-6">
                        <div class="app-head-panel">
                            <div class="app-head-label"><i class="fas fa-home mr-1" aria-hidden="true"></i> Property</div>
                            <div class="app-head-identity">
                                @if ($__property)
                                    @include('partials.property-cover-thumb', ['property' => $__property])
                                @endif
                                <div class="min-w-0">
                                    <div class="app-head-name"><span class="property-name">{{ optional($__property)->property_title ?? '—' }}</span></div>
                                    {{-- add/update by tanmay das 22-10-26: property ID badge, same convention as the property lists --}}
                                    @if (optional($__property)->property_identifier)
                                        <span class="badge badge-dark app-head-id"><i class="fas fa-hashtag" aria-hidden="true"></i> {{ $__property->property_identifier }}</span>
                                    @endif
                                    @if ($__propertyPlace !== '')
                                        <div class="app-head-sub"><i class="fas fa-map-marker-alt mr-1" aria-hidden="true"></i>{{ $__propertyPlace }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- add/update by tanmay das 22-10-26: Application panel removed on request -- these dates already show in
                         Application Info -> Application Details and on the Agreement tab, so the header keeps Tenant + Property only
                    <div class="col-lg-4 col-md-12">
                        <div class="app-head-panel">
                            <div class="app-head-label"><i class="far fa-calendar-alt mr-1" aria-hidden="true"></i> Application</div>
                            <dl class="app-head-facts mb-0">
                                <div><dt>Applied On</dt><dd>{{ $__appliedOn ? \Carbon\Carbon::parse($__appliedOn)->format('d M Y') : '—' }}</dd></div>
                                <div><dt>Requested Move-in</dt><dd>{{ optional($application->requested_move_in)->format('d M Y') ?? '—' }}</dd></div>
                                @if ($application->final_move_on_date)
                                    <div><dt>Final Move-in</dt><dd>{{ \Carbon\Carbon::parse($application->final_move_on_date)->format('d M Y') }}</dd></div>
                                @endif
                                @if ($application->agreement_id)
                                    <div><dt>Agreement No.</dt><dd>{{ $application->agreement_id }}</dd></div>
                                @endif
                            </dl>
                        </div>
                    </div> --}}
                </div>
            </div>

            @php
                $__showBg = $application->landlord_background_check_status !== 'checked';
                $__showReject = !$isRejected && !$isApproved;
                $__showRateNote = !$tenantRating && !$ratingOpen && $application->status === 'Approved' && $ratingOpensAt;
            @endphp
            @if ($tenantRating || $ratingOpen || $tenantComplaint || $__showBg || $__showReject || $__showRateNote)
                <div class="app-head-actions">
                    {{-- add/update by tanmay das 19-10-26: rate this tenant / file a complaint in popups. Same rules as
                         Landlord\TenantRatingController / TenantComplaintController: Approved + final move-in date + the
                         admin waiting period, one each per application. --}}
                    @if ($tenantRating)
                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#rateTenantModal">
                            <i class="fas fa-star mr-1" aria-hidden="true"></i> View Rating Details {{-- add/update by tanmay das 22-10-26: was "View Your Rating (n/5)" --}}
                        </button>
                    @elseif ($ratingOpen)
                        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#rateTenantModal">
                            <i class="fas fa-star mr-1" aria-hidden="true"></i> Rate Tenant
                        </button>
                    @endif

                    @if ($tenantComplaint)
                        @php $cpStatus = strtolower((string) ($tenantComplaint->status ?: 'pending')); @endphp
                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#complaintTenantModal">
                            <i class="fas fa-file-alt mr-1" aria-hidden="true"></i> View Complaint ({{ ucfirst($cpStatus) }})
                        </button>
                    @elseif ($ratingOpen)
                        <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#complaintTenantModal">
                            <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i> File Complaint
                        </button>
                    @endif

                    {{-- add/update by tanmay das 26-09-26: hidden once the background check is done --}}
                    @if ($__showBg)
                        <a href="{{ route('landlord.background.index', $application) }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-search mr-1"></i> Background Check
                        </a>
                    @endif

                    @if ($__showReject)
                        <button class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#rejectAppModal">
                            <i class="fas fa-times mr-1"></i> Reject Application
                        </button>
                    @endif

                    @if ($__showRateNote)
                        <span class="app-head-note"><i class="far fa-clock mr-1" aria-hidden="true"></i>
                            You can rate or file a complaint about this tenant from {{ $ratingOpensAt->format('d M Y') }}</span>
                    @endif
                </div>
            @endif
        </div>

        @push('styles')
        <style>
            .app-head { overflow: hidden; }
            .app-head-top { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .75rem;
                padding: 1rem 1.25rem; border-bottom: 1px solid #e9eef5; background: #f8fafc; }
            .app-head-title { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem .75rem; min-width: 0; }
            .app-head-eyebrow { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #475569; }
            .app-head-no { font-size: 1rem; padding: .45em .7em; }
            .app-head-status { font-size: 13px; padding: .5em .8em; white-space: normal; text-align: left; }
            .app-head-panel { height: 100%; border: 1px solid #e9eef5; border-radius: .6rem; padding: .9rem 1rem; background: #fff; }
            .app-head-label { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #475569; margin-bottom: .6rem; }
            .app-head-identity { display: flex !important; flex-direction: row !important; align-items: center !important; gap: .75rem; }
            .app-head-identity .min-w-0 { min-width: 0; }
            .app-head-avatar { width: 56px; height: 56px; border-radius: 50%; object-fit: cover; flex: 0 0 56px; border: 1px solid #e2e8f0; }
            .app-head-identity .property-thumb { flex: 0 0 60px; }
            .app-head-name { font-size: 1.05rem; font-weight: 700; color: #1C2E4A; line-height: 1.3; overflow-wrap: anywhere; }
            .app-head-id { margin-top: .25rem; font-size: 12px; }
            .app-head-sub { font-size: 13px; color: #475569; margin-top: .3rem; }
            .app-head-rating { display: inline-block; margin-top: .7rem; font-size: 13px; color: #1C2E4A; }
            .app-head-facts > div { display: flex; justify-content: space-between; gap: 1rem; padding: .3rem 0; border-bottom: 1px dashed #e2e8f0; font-size: 14px; }
            .app-head-facts > div:last-child { border-bottom: 0; }
            .app-head-facts dt { font-weight: 600; color: #475569; margin: 0; }
            .app-head-facts dd { margin: 0; font-weight: 600; color: #0f172a; text-align: right; }
            .app-head-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; padding: .85rem 1.25rem;
                border-top: 1px solid #e9eef5; background: #f8fafc; }
            .app-head-note { font-size: 13px; color: #475569; }
        </style>
        @endpush

        @php
            $bothApproved = $application->agreement_id && $application->final_move_on_date;

            // add/update by tanmay das 15-08-26: province form labels captured when this
            // application was submitted (falls back to the property's province for older
// applications). Slot mapping matches the apply form: form_1 -> orea_410_form.
$formLabels = $application->formLabels();
$form1Label = $formLabels['form_1'];
$form2Label = $formLabels['form_2'];
// $files is keyed by label -- keep the two distinct so neither document is lost
if ($form1Label === $form2Label) {
    $form1Label .= ' (1)';
    $form2Label .= ' (2)';
}

$files = [
    $form1Label => $application->orea_410_form,
    $form2Label => $application->orea_400_form,
    'Latest Pay Stub' => $application->pay_slip_1,
    'Second Most Recent Pay Stub' => $application->pay_slip_2,
    'Third Most Recent Pay Stub' => $application->pay_slip_3,
    'Credit Report' => $application->credit_report,
    "Current Month's Bank Statement" => $application->bank_statement_1,
    "Previous Month's Bank Statement" => $application->bank_statement_2,
    'Two Months Ago Bank Statement' => $application->bank_statement_3,
];
// add/update by tanmay das 17-08-26: provinces without a lease_form_2_label never
// ask for a second form, so don't list it as a missing document (formLabels()
            // keeps it enabled whenever this application actually has one on file)
            if (!$formLabels['form_2_enabled']) {
                unset($files[$form2Label]);
            }

            $provided = collect($files)->filter()->count();

            $tab = request()->query('tab', 'documents');
            // add/update by tanmay das 28-09-26: the Communication tab now lives inside Application Info
            if ($tab === 'communication') {
                $tab = 'documents';
            }

            $agreementFileSend = false;

            if ($application->agreement_file) {
                $agreementFileSend = \Storage::disk('public')->exists(
                    'tenants/' . $application->tenant_id . '/AGREEMENT/' . $application->agreement_file,
                );

                $agreementFileSend = true;
            }
        @endphp

        <ul class="nav nav-tabs mb-3" id="landlordAppTabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'documents' ? 'active' : '' }}" id="documents-tab" data-toggle="tab"
                    href="#documents" role="tab">
                    <i class="fas fa-info-circle mr-1"></i> Application Info
                    @if (!$bothApproved && !$isRejected)
                        <span class="badge badge-light ml-1">{{ $provided }}/{{ count($files) }}</span>
                    @endif
                </a>
            </li>

            {{-- add/update by tanmay das 16-09-26: the applicant's full tenant profile (shared partials) --}}
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'tenant-profile' ? 'active' : '' }}" id="tenant-profile-tab"
                    data-toggle="tab" href="#tenant-profile" role="tab">
                    <i class="fas fa-user mr-1"></i> Tenant Profile
                </a>
            </li>

            {{-- add/update by tanmay das 28-09-26: tab commented out -- its content moved into Application Info
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'communication' ? 'active' : '' }}" id="communication-tab" data-toggle="tab"
                    href="#communication" role="tab">
                    <i class="fas fa-comments mr-1"></i> Communication
                </a>
            </li>
            --}}
            @if ($agreementFileSend == true)
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'agreement' ? 'active' : '' }}" id="agreement-tab" data-toggle="tab"
                        href="#agreement" role="tab">
                        <i class="fas fa-file-signature mr-1"></i> Agreement
                    </a>
                </li>
            @endif
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'prerequisites' ? 'active' : '' }}" id="prereq-tab" data-toggle="tab"
                    href="#prerequisites" role="tab">
                    <i class="fas fa-clipboard-check mr-1"></i> Move-in Checklist
                </a>
            </li>
        </ul>

        <div class="tab-content" id="landlordAppTabsContent">

            <div class="tab-pane fade {{ $tab === 'documents' ? 'show active' : '' }}" id="documents" role="tabpanel"
                aria-labelledby="documents-tab">
                {{-- add/update by tanmay das 28-09-26: application details as a 4-column
                     (label | value | label | value) grid instead of one long 2-column list --}}
                @php
                    $appDetails = [
                        'Requested Move-in' => optional($application->requested_move_in)->format('d M Y') ?? '—',
                        'Bi-Weekly Income' =>
                            $application->bi_weekly !== null ? '$' . number_format($application->bi_weekly, 2) : '—',
                        'Total Occupants' => $application->total_occupants ?? '—',
                        'Adults' => $application->adults ?? '—',
                        'Minors' => $application->minors ?? '—',
                        'Has Pets' => $application->has_pets ? 'Yes' : 'No',
                    ];
                    if ($application->has_pets && $application->pet_types) {
                        $appDetails['Pet Details'] = $application->pet_types;
                    }
                    $appDetails['Remarks'] = $application->remarks ?: '—';
                @endphp
                <div class="card form-card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-clipboard-list mr-2"></i> Application Details</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered app-details-grid mb-0">
                                <tbody>
                                    @foreach (array_chunk($appDetails, 2, true) as $pair)
                                        <tr>
                                            @foreach ($pair as $label => $value)
                                                <th scope="row">{{ $label }}</th>
                                                <td>{{ $value }}</td>
                                            @endforeach
                                            @if (count($pair) === 1)
                                                <th scope="row"></th>
                                                <td></td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- previous 2-column list, kept for reference (add/update by tanmay das 28-09-26)
                <div class="card form-card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-kv mb-0">
                                <tbody>
                                    <tr>
                                        <th>Requested Move-in:</th>
                                        <td>{{ optional($application->requested_move_in)->format('d M Y') ?? '—' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Total Occupants:</th>
                                        <td>{{ $application->total_occupants ?? '—' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Adults:</th>
                                        <td>{{ $application->adults ?? '—' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Minors:</th>
                                        <td>{{ $application->minors ?? '—' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Has Pets:</th>
                                        <td>{{ $application->has_pets ? 'Yes' : 'No' }}</td>
                                    </tr>
                                    @if ($application->has_pets && $application->pet_types)
                                        <tr>
                                            <th>Pet Details:</th>
                                            <td>{{ $application->pet_types }}</td>
                                        </tr>
                                    @endif
                                    <tr>
                                        <th>Remarks:</th>
                                        <td>{{ $application->remarks ?: '—' }}</td>
                                    </tr>
                                    (add/update by tanmay das 11-07-26)
                                    <tr>
                                        <th>Bi-Weekly income:</th>
                                        <td>{{ $application->bi_weekly !== null ? '$' . number_format($application->bi_weekly, 2) : '—' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                --}}
                {{-- add/update by tanmay das 28-09-26: the Communication tab is commented out; its
                     move-in date history and the accept / propose / send-agreement actions live
                     here instead. NOTE: this section is disabled below, so the landlord currently has
                     no way on this page to accept/propose a move-in date or send the agreement. --}}

                {{-- add/update by tanmay das 28-09-26: "Move-in Date & Agreement" section disabled for now.
                     Wrapped in an if(false) guard instead of a Blade comment because the block already
                     contains Blade comments, and those do not nest. Change false to true to restore. --}}
                @if (false)
                    @php
                        $communications = $application->communications()->oldest()->get();
                        $isInitialApplication = $communications->isEmpty();

                        $latestTenantDate = $communications
                            ->where('sender_role', 'tenant')
                            ->whereNotNull('proposed_move_in')
                            ->last();
                        $latestLandlordDate = $communications
                            ->where('sender_role', 'landlord')
                            ->whereNotNull('proposed_move_in')
                            ->last();

                        $tenantAccepted = $communications
                            ->where('sender_role', 'tenant')
                            ->where('remarks', 'I have accepted the proposed move-in date.')
                            ->last();

                        $agreementGenerated = $application->agreement_id && $application->final_move_on_date;
                        $communicationClosed = $application->status === 'Rejected' || $agreementGenerated;

                        $tenantFinalRequests = $communications
                            ->where('sender_role', 'tenant')
                            ->whereNotNull('proposed_move_in')
                            ->count();
                        $tenantHasUsedFinalRequest = $tenantFinalRequests >= 2;
                    @endphp

                    <div class="card form-card"> {{-- add/update by tanmay das 28-09-26: was card shadow-sm --}}
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-comments mr-2 text-primary"></i> Move-in Date &amp; Agreement
                            </h5>
                        </div>

                        <div class="card-body chat-body">

                            @foreach ($communications as $msg)
                                <div class="chat-row {{ $msg->sender_role === 'landlord' ? 'chat-right' : 'chat-left' }}">
                                    <div class="chat-bubble">
                                        <div class="chat-meta">
                                            <strong>
                                                @if ($msg->sender_role === 'landlord')
                                                    You
                                                    <!--  {{ auth()->user()->display_name ?? 'Landlord' }} -->
                                                @else
                                                    {{ $application->tenant->display_name ?? 'Tenant' }}
                                                    @if ($application->tenant->tenant_id)
                                                        ({{ $application->tenant->tenant_id }})
                                                    @endif
                                                @endif
                                            </strong>
                                            <span>{{ $msg->created_at->format('d M Y') }}
                                                {{ $msg->created_at->format('h:i A') }}</span>
                                        </div>
                                        @if ($msg->proposed_move_in)
                                            {{-- add/update by tanmay das 29-08-26: see the tenant view -- text-white
                                             made this unreadable on the restyled .badge-info background --}}
                                            <div class="chat-extra badge badge-info">
                                                Proposed Move-in: {{ $msg->proposed_move_in->format('d M Y') }}
                                            </div>
                                        @endif
                                        <div class="chat-text">{{ $msg->remarks }}</div>

                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="card-footer bg-light">
                            @if (!$communicationClosed)

                                @if (!$latestLandlordDate && !$tenantAccepted && !$tenantHasUsedFinalRequest)
                                    <div class="mb-3">
                                        <h6>Landlord Options:</h6>

                                        <div class="mb-3">
                                            <button type="button" class="btn btn-outline-success btn-sm"
                                                data-toggle="collapse" data-target="#acceptDateForm">
                                                <i class="fas fa-check mr-1"></i> Accept Requested Date & Generate
                                                Agreement
                                            </button>
                                            <div class="collapse mt-2" id="acceptDateForm">
                                                <div class="card card-body">
                                                    <form method="POST"
                                                        action="{{ route('landlord.applications.generate-agreement', $application) }}">
                                                        @csrf
                                                        {{-- add/update by tanmay das 28-10-26: the landlord's time zone, so the agreement date/time is saved in it --}}
                                                        <input type="hidden" name="agreement_tz" value="">
                                                        <script>try { document.currentScript.previousElementSibling.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}</script>
                                                        <div class="form-group">
                                                            <label>Agreement Date</label>
                                                            <input type="date" name="agreement_date"
                                                                class="form-control" min="{{ date('Y-m-d') }}"
                                                                value="{{ date('Y-m-d') }}" required>
                                                            <small class="text-muted">Only current or future dates
                                                                allowed</small>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Additional Remarks</label>
                                                            <textarea name="remarks" class="form-control" rows="2" required>Agreement generated and sent. Move-in date accepted as requested.</textarea>
                                                        </div>
                                                        <input type="hidden" name="final_move_on_date"
                                                            value="{{ optional($application->requested_move_in)->format('Y-m-d') }}">
                                                        {{-- <button type="submit" class="btn btn-success">Send Agreement</button> --}}
                                                        <button type="button" class="btn btn-success"
                                                            data-toggle="modal" data-target="#sendAgreementModal">
                                                            Send Agreement
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <button type="button" class="btn btn-outline-primary btn-sm"
                                                data-toggle="collapse" data-target="#proposeDateForm">
                                                <i class="fas fa-calendar-alt mr-1"></i> Propose New Move-in Date
                                            </button>
                                            <div class="collapse mt-2" id="proposeDateForm">
                                                <div class="card card-body">
                                                    <form method="POST"
                                                        action="{{ route('landlord.applications.propose-date', $application) }}">
                                                        @csrf
                                                        <div class="form-group">
                                                            <label>Proposed Move-in Date</label>
                                                            <input type="date" name="newDate" class="form-control"
                                                                min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d') }}"
                                                                required>
                                                            <small class="text-muted">Only current or future dates
                                                                allowed</small>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Reason/Remarks</label>
                                                            <textarea name="remarks" class="form-control" rows="2" required>Proposing a new move-in date for your consideration.</textarea>
                                                        </div>
                                                        <button type="submit" class="btn btn-primary">Send
                                                            Proposal</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if ($latestLandlordDate && !$tenantAccepted && !$tenantHasUsedFinalRequest)
                                    <div class="alert alert-info">
                                        <p>Waiting for tenant to respond to your proposed date:
                                            <strong>{{ optional($latestLandlordDate->proposed_move_in)->format('d M Y') }}</strong>
                                        </p>
                                    </div>
                                @endif

                                @if ($tenantAccepted)
                                    <div class="alert alert-success">
                                        <p>Tenant has accepted your proposed date:
                                            <strong>{{ optional($latestLandlordDate->proposed_move_in)->format('d M Y') }}</strong>
                                        </p>
                                    </div>

                                    <div class="mt-3">
                                        <h6>Generate Agreement:</h6>
                                        <form method="POST"
                                            action="{{ route('landlord.applications.generate-agreement', $application) }}">
                                            @csrf
                                            {{-- add/update by tanmay das 28-10-26: the landlord's time zone, so the agreement date/time is saved in it --}}
                                            <input type="hidden" name="agreement_tz" value="">
                                            <script>try { document.currentScript.previousElementSibling.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}</script>
                                            <div class="form-group">
                                                <label>Agreement Date</label>
                                                <input type="date" name="agreement_date" class="form-control"
                                                    min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d') }}" required>
                                                <small class="text-muted">Only current or future dates allowed</small>
                                            </div>
                                            <div class="form-group">
                                                <label>Additional Remarks</label>
                                                <textarea name="remarks" class="form-control" rows="2" required>Check final Agreement copy based on accepted move-in date.</textarea>
                                            </div>
                                            <input type="hidden" name="final_move_on_date"
                                                value="{{ optional($latestLandlordDate->proposed_move_in)->format('Y-m-d') }}">
                                            {{-- <button type="submit" class="btn btn-success">Generate Agreement</button> --}}
                                            <button type="button" class="btn btn-success" data-toggle="modal"
                                                data-target="#sendAgreementModal">
                                                Send Agreement
                                            </button>
                                        </form>
                                    </div>
                                @endif

                                @if ($tenantHasUsedFinalRequest && !$agreementGenerated)
                                    @php
                                        $finalTenantDate = $communications
                                            ->where('sender_role', 'tenant')
                                            ->whereNotNull('proposed_move_in')
                                            ->last();
                                    @endphp

                                    <div class="alert alert-warning">
                                        <p>Tenant has submitted their final move-in date request:
                                            <strong>{{ optional($finalTenantDate->proposed_move_in)->format('d M Y') }}</strong>
                                        </p>
                                    </div>

                                    <div class="mt-3">
                                        <h6>Generate Agreement:</h6>
                                        <div class="row">
                                            <div class="col-md-6 mb-2">
                                                <form method="POST"
                                                    action="{{ route('landlord.applications.generate-agreement', $application) }}">
                                                    @csrf
                                                    {{-- add/update by tanmay das 28-10-26: the landlord's time zone, so the agreement date/time is saved in it --}}
                                                    <input type="hidden" name="agreement_tz" value="">
                                                    <script>try { document.currentScript.previousElementSibling.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}</script>
                                                    <input type="hidden" name="final_move_on_date"
                                                        value="{{ optional($finalTenantDate->proposed_move_in)->format('Y-m-d') }}">
                                                    <div class="form-group">
                                                        <label>Agreement Date</label>
                                                        <input type="date" name="agreement_date" class="form-control"
                                                            min="{{ date('Y-m-d') }}"
                                                            value="{{ optional($finalTenantDate->proposed_move_in)->format('Y-m-d') ?: date('Y-m-d') }}"
                                                            required>
                                                        <small class="text-muted">
                                                            @if (optional($finalTenantDate->proposed_move_in)->format('Y-m-d') >= date('Y-m-d'))
                                                                Auto-filled with tenant's requested date:
                                                                {{ optional($finalTenantDate->proposed_move_in)->format('d M Y') }}
                                                            @else
                                                                <span class="text-warning">Note: Tenant's requested date
                                                                    ({{ optional($finalTenantDate->proposed_move_in)->format('d M Y') }})
                                                                    is in the past. Please select a current or future
                                                                    date.</span>
                                                            @endif
                                                        </small>
                                                    </div>
                                                    <div class="form-group">
                                                        <label>Additional Remarks</label>
                                                        <textarea name="remarks" class="form-control" required>Agreement generated based on tenant's final request.</textarea>
                                                    </div>
                                                    <button type="button" class="btn btn-success btn-block"
                                                        data-toggle="modal" data-target="#sendAgreementModal">
                                                        Accept & Generate Agreement
                                                    </button>
                                                </form>
                                            </div>
                                            <div class="col-md-6">
                                                <button type="button" class="btn btn-danger btn-block"
                                                    data-toggle="modal" data-target="#rejectAfterFinalModal">
                                                    Reject Application
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @else
                                <div class="alert alert-secondary">
                                    Communication closed.
                                    @if ($application->status === 'Rejected')
                                        Application was rejected.
                                    @elseif($agreementGenerated)
                                        Agreement has been generated.
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endif {{-- /disabled Move-in Date & Agreement (add/update by tanmay das 28-09-26) --}}

                <div class="card form-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i> Submitted Documents</h5>
                        <span
                            class="badge {{ $provided === count($files) ? 'badge-success' : 'badge-light' }} ml-auto">{{ $provided }}/{{ count($files) }}
                            provided</span>
                    </div>
                    {{-- add/update by tanmay das 28-09-26: documents as a table (was a tile grid) --}}
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">Sl. No.</th>
                                        <th>Document</th>
                                        {{-- <th>Status</th> (removed 28-09-26, tanmay das) --}}
                                        <th class="text-center" style="width: 140px;">File</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($files as $label => $path)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $label }}</td>
                                            {{-- Status column removed 28-09-26 (tanmay das); the File cell now says
                                                 "Not provided" for a missing document instead
                                            <td>
                                                @if ($path)
                                                    <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>Provided</span>
                                                @else
                                                    <span class="badge badge-light">Not provided</span>
                                                @endif
                                            </td>
                                            --}}
                                            <td class="text-center">
                                                @if ($path && \App\Support\StoredFile::exists($path))
                                                    <a href="{{ asset('public/' . $path) }}" target="_blank"
                                                        rel="noopener" data-doc-preview="{{ asset('public/' . $path) }}"
                                                        data-doc-download="{{ asset('public/' . $path) }}"
                                                        data-doc-title="{{ $label }}"
                                                        class="btn btn-sm btn-outline-info"
                                                        aria-label="View {{ $label }}">
                                                        <i class="fas fa-eye mr-1"></i> View
                                                    </a>
                                                @elseif ($path)
                                                    <span class="text-muted small">File not available</span>
                                                @else
                                                    <span class="text-muted small">Not provided</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- previous tile grid, kept for reference (add/update by tanmay das 28-09-26)
                    <div class="card-body">
                        <div class="row">
                            @foreach ($files as $label => $path)
                                <div class="col-md-4 mb-3">
                                    <div class="upload-tile h-100 d-flex flex-column">
                                        <div class="upload-tile-head">
                                            <span class="title">{{ $label }}</span>
                                            @if ($path)
                                                <span class="badge badge-success">Provided</span>
                                            @else
                                                <span class="badge badge-light">Not provided</span>
                                            @endif
                                        </div>
                                        <div class="flex-grow-1">
                                            @if ($path)
                                                <div class="small text-muted mb-2">File is on record.</div>
                                                <a href="{{ asset('public/' . $path) }}" target="_blank"
                                                    class="btn btn-sm btn-light">
                                                    <i class="fas fa-external-link-alt mr-1"></i> View file
                                                </a>
                                            @else
                                                <div class="text-muted">—</div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    --}}
                </div>
            </div>

            {{-- add/update by tanmay das 16-09-26 --}}
            <div class="tab-pane fade {{ $tab === 'tenant-profile' ? 'show active' : '' }}" id="tenant-profile"
                role="tabpanel" aria-labelledby="tenant-profile-tab">
                @if ($application->tenant)
                    {{-- add/update by tanmay das 28-09-26: same five sections, in the same tab order, as the
                         tenant's own profile page (tenant/application/show) -- built from the same shared
                         partials, without the tenant's Edit buttons. Sub-tab ids are prefixed "tp-" so they
                         can't collide with this page's own "#documents" pane. --}}
                    @php
                        $tpTenant = $application->tenant;
                        $tpProfile = $tpTenant->tenantProfile;
                        // add/update by tanmay das 28-09-26: ?sub= opens a sub-tab directly (e.g. from the
                        // applicants page once a background check / income verification is complete)
                        $tpSub = request()->query('sub');
                        // add/update by tanmay das 07-10-26: Previous Landlord sub-tab, only when the tenant rents
                        $tpHasLandlord = $tpProfile?->rentedPropertyAnswer() === '1';
                        if (
                            !in_array(
                                $tpSub,
                                [
                                    'personal',
                                    'screening',
                                    'references',
                                    'documents',
                                    'credit',
                                    'background',
                                    'income',
                                    'previous-landlord',
                                    'complaints',
                                ],
                                true,
                            ) ||
                            ($tpSub === 'previous-landlord' && !$tpHasLandlord) ||
                            ($tpSub === 'complaints' && $tenantComplaints->isEmpty())
                        ) {
                            $tpSub = 'personal';
                        }
                    @endphp
                    <ul class="nav nav-tabs mb-3" id="tenantProfileTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link {{ $tpSub === 'personal' ? 'active' : '' }}" id="tp-personal-tab"
                                data-toggle="tab" href="#tp-personal" role="tab" aria-controls="tp-personal"
                                aria-selected="{{ $tpSub === 'personal' ? 'true' : 'false' }}">
                                <i class="fas fa-user mr-1"></i> Personal Info
                            </a>
                        </li>
                        {{-- add/update by tanmay das 07-10-26: "Previous Landlord" tab -- the landlord from step 1, only when the tenant answered Yes to "Do you currently live in a rented property?" --}}
                        @if ($tpHasLandlord)
                            <li class="nav-item">
                                <a class="nav-link {{ $tpSub === 'previous-landlord' ? 'active' : '' }}"
                                    id="tp-previous-landlord-tab" data-toggle="tab" href="#tp-previous-landlord"
                                    role="tab" aria-controls="tp-previous-landlord"
                                    aria-selected="{{ $tpSub === 'previous-landlord' ? 'true' : 'false' }}">
                                    <i class="fas fa-user-tie mr-1"></i> Previous Landlord
                                </a>
                            </li>
                        @endif
                        <li class="nav-item">
                            <a class="nav-link {{ $tpSub === 'screening' ? 'active' : '' }}" id="tp-screening-tab"
                                data-toggle="tab" href="#tp-screening" role="tab" aria-controls="tp-screening"
                                aria-selected="{{ $tpSub === 'screening' ? 'true' : 'false' }}">
                                <i class="fas fa-clipboard-check mr-1"></i> Screening
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $tpSub === 'references' ? 'active' : '' }}" id="tp-references-tab"
                                data-toggle="tab" href="#tp-references" role="tab" aria-controls="tp-references"
                                aria-selected="{{ $tpSub === 'references' ? 'true' : 'false' }}">
                                <i class="fas fa-users mr-1"></i> Reference Check
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $tpSub === 'documents' ? 'active' : '' }}" id="tp-documents-tab"
                                data-toggle="tab" href="#tp-documents" role="tab" aria-controls="tp-documents"
                                aria-selected="{{ $tpSub === 'documents' ? 'true' : 'false' }}">
                                <i class="fas fa-file-alt mr-1"></i> Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $tpSub === 'credit' ? 'active' : '' }}" id="tp-credit-tab"
                                data-toggle="tab" href="#tp-credit" role="tab" aria-controls="tp-credit"
                                aria-selected="{{ $tpSub === 'credit' ? 'true' : 'false' }}">
                                <i class="fas fa-tachometer-alt mr-1"></i> Credit Score
                            </a>
                        </li>
                        {{-- add/update by tanmay das 24-10-26: Complaints tab -- only when there is a complaint this landlord may see --}}
                        @if ($tenantComplaints->isNotEmpty())
                            <li class="nav-item">
                                <a class="nav-link {{ $tpSub === 'complaints' ? 'active' : '' }}" id="tp-complaints-tab"
                                    data-toggle="tab" href="#tp-complaints" role="tab" aria-controls="tp-complaints"
                                    aria-selected="{{ $tpSub === 'complaints' ? 'true' : 'false' }}">
                                    <i class="fas fa-exclamation-triangle mr-1"></i> Complaints
                                    <span class="badge badge-danger ml-1">{{ $tenantComplaints->count() }}</span>
                                </a>
                            </li>
                        @endif
                        {{-- add/update by tanmay das 28-09-26 --}}
                        <li class="nav-item">
                            <a class="nav-link {{ $tpSub === 'background' ? 'active' : '' }}" id="tp-background-tab"
                                data-toggle="tab" href="#tp-background" role="tab" aria-controls="tp-background"
                                aria-selected="{{ $tpSub === 'background' ? 'true' : 'false' }}">
                                <i class="fas fa-user-shield mr-1"></i> Background Check
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ $tpSub === 'income' ? 'active' : '' }}" id="tp-income-tab"
                                data-toggle="tab" href="#tp-income" role="tab" aria-controls="tp-income"
                                aria-selected="{{ $tpSub === 'income' ? 'true' : 'false' }}">
                                <i class="fas fa-money-bill-wave mr-1"></i> Income Verification
                            </a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade {{ $tpSub === 'personal' ? 'show active' : '' }}" id="tp-personal"
                            role="tabpanel" aria-labelledby="tp-personal-tab">
                            <div class="card form-card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-user mr-2"></i>Personal Information</h5>
                                </div>
                                <div class="card-body">
                                    @include('partials.tenant-profile.personal-info', [
                                        'user' => $tpTenant,
                                        'profile' => $tpProfile,
                                        // add/update by tanmay das 29-09-26: tenant email / mobile only after "Request for Contact info"
                                        // 'showContact' => (bool) $application->contact_info_requested_at,
                                        // add/update by tanmay das 06-10-26: Email / Mobile No. rows kept hidden on this tab --
                                        // the landlord sees the tenant's contact on the applicants card after the request
                                        'showContact' => false,
                                        // add/update by tanmay das 22-10-26: photo, name and Tenant ID are in the page header now
                                        'showIdentity' => false,
                                        'trackRecord' => $trackRecord, // add/update by tanmay das 22-10-26
                                    ])
                                </div>
                            </div>
                        </div>

                        @if ($tpHasLandlord)
                            <div class="tab-pane fade {{ $tpSub === 'previous-landlord' ? 'show active' : '' }}"
                                id="tp-previous-landlord" role="tabpanel" aria-labelledby="tp-previous-landlord-tab">
                                <div class="card form-card">
                                    <div class="card-header">
                                        <h5 class="mb-0"><i class="fas fa-user-tie mr-2"></i>Previous Landlord</h5>
                                    </div>
                                    <div class="card-body">
                                        {{-- add/update by tanmay das 07-10-26: the previous landlord's reference reply (0-10 answers) shown to the landlord too --}}
                                        @include('partials.tenant-profile.previous-landlord', [
                                            'profile' => $tpProfile,
                                            'showReferenceAnswers' => true,
                                        ])
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="tab-pane fade {{ $tpSub === 'screening' ? 'show active' : '' }}" id="tp-screening"
                            role="tabpanel" aria-labelledby="tp-screening-tab">
                            <div class="card form-card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-clipboard-check mr-2"></i>Screening</h5>
                                </div>
                                <div class="card-body">
                                    @include('partials.tenant-profile.screening', [
                                        'profile' => $tpProfile,
                                        'vehicles' => $tpTenant->tenantVehicles,
                                    ])
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade {{ $tpSub === 'references' ? 'show active' : '' }}" id="tp-references"
                            role="tabpanel" aria-labelledby="tp-references-tab">
                            <div class="card form-card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-user-friends mr-2"></i>References</h5>
                                </div>
                                <div class="card-body">
                                    @include('partials.tenant-profile.references', [
                                        'references' => $tpTenant->tenantReferences,
                                    ])
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade {{ $tpSub === 'documents' ? 'show active' : '' }}" id="tp-documents"
                            role="tabpanel" aria-labelledby="tp-documents-tab">
                            <div class="card form-card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i>Basic Documents</h5>
                                </div>
                                <div class="card-body">
                                    @include('partials.tenant-profile.documents', [
                                        'documents' => $tpTenant->tenantDocuments()->get(),
                                    ])
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade {{ $tpSub === 'credit' ? 'show active' : '' }}" id="tp-credit"
                            role="tabpanel" aria-labelledby="tp-credit-tab">
                            <div class="card form-card">
                                <div class="card-header">
                                    <h5 class="mb-0"><i class="fas fa-tachometer-alt mr-2"></i>Credit Score</h5>
                                </div>
                                <div class="card-body">
                                    @include('partials.tenant-profile.credit-score', [
                                        'user' => $tpTenant,
                                        'profile' => $tpProfile,
                                    ])
                                </div>
                            </div>
                        </div>

                        {{-- add/update by tanmay das 28-09-26: Background Check + Income Verification summaries.
                             $backgroundCheck / $incomeVerification come from the controller, which only fills
                             in results once this landlord has paid -- same paywall as the full report pages. --}}
                        <div class="tab-pane fade {{ $tpSub === 'background' ? 'show active' : '' }}" id="tp-background"
                            role="tabpanel" aria-labelledby="tp-background-tab">
                            @php
                                $bg = $backgroundCheck;
                                [$bgBadge, $bgText] = [
                                    'checked' => ['success', 'Completed'],
                                    'pending' => ['warning', 'In progress'],
                                ][$bg['status']] ?? ['light', 'Not requested'];
                                $bgPay = $bg['paidPayment'] ?? $bg['latestPayment'];
                            @endphp
                            <div class="card form-card">
                                <div class="card-header d-flex align-items-center">
                                    <h5 class="mb-0"><i class="fas fa-user-shield mr-2"></i>Background Check</h5>
                                    {{-- add/update by tanmay das 28-09-26: once the check is completed there is nothing
                                         left to do on the background-check page, so the header offers the paid invoice instead --}}
                                    @if ($bg['status'] === 'checked' && $bg['paidPayment'])
                                        <a href="{{ route('landlord.payments.invoice.show', $bg['paidPayment']) }}"
                                            class="btn btn-sm btn-outline-info ml-auto" target="_blank" rel="noopener"
                                            title="Opens in a new tab">
                                            <i class="fas fa-file-invoice mr-1"></i> View Payment Invoice
                                        </a>
                                        {{-- add/update by tanmay das 07-10-26: not requested yet -> request it from here --}}
                                    @elseif (!in_array($bg['status'], ['checked', 'pending'], true))
                                        @if ($bgNeedsAck)
                                            <button type="button" class="btn btn-sm btn-primary ml-auto"
                                                data-toggle="modal" data-target="#bgCheckReqAckModal">
                                                <i class="fas fa-user-shield mr-1"></i> Request Background Check
                                            </button>
                                        @else
                                            <a href="{{ route('landlord.background.index', $application) }}"
                                                class="btn btn-sm btn-primary ml-auto">
                                                <i class="fas fa-user-shield mr-1"></i> Request Background Check
                                            </a>
                                        @endif
                                    @else
                                        <a href="{{ route('landlord.background.index', $application) }}"
                                            class="btn btn-sm btn-outline-info ml-auto">
                                            <i class="fas fa-external-link-alt mr-1"></i> Open Background Check
                                        </a>
                                    @endif
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-kv mb-3">
                                            <tbody>
                                                <tr>
                                                    <th>Status</th>
                                                    <td><span
                                                            class="badge badge-{{ $bgBadge }}">{{ $bgText }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Payment</th>
                                                    <td>
                                                        @if ($bgPay)
                                                            <span
                                                                class="badge badge-{{ $bgPay->status === 'succeeded' ? 'success' : 'light' }}">{{ ucfirst($bgPay->status) }}</span>
                                                            @if ($bgPay->status === 'succeeded')
                                                                <span
                                                                    class="text-muted small ml-1">{{ optional($bgPay->paid_at)->format('d M Y') }}</span>
                                                                {{-- the header already carries the invoice button once completed --}}
                                                                @unless ($bg['status'] === 'checked')
                                                                    <a href="{{ route('landlord.payments.invoice.show', $bgPay) }}"
                                                                        class="ml-2 small" target="_blank" rel="noopener"
                                                                        title="Opens in a new tab">View Invoice</a>
                                                                @endunless
                                                            @endif
                                                        @else
                                                            <span class="text-muted">Not paid</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @if ($bg['status'] === 'checked' && $bg['paidPayment'])
                                                    <tr>
                                                        <th>Result Note</th>
                                                        <td style="white-space: pre-line;">{{ $bg['note'] ?: '—' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Report Link</th>
                                                        <td>
                                                            @if ($bg['url'])
                                                                <a href="{{ $bg['url'] }}" target="_blank"
                                                                    rel="noopener noreferrer">
                                                                    Open report <i
                                                                        class="fas fa-external-link-alt small"></i>
                                                                </a>
                                                            @else
                                                                <span class="text-muted">—</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>

                                    @if ($bg['status'] === 'checked' && $bg['paidPayment'])
                                        <h6 class="mb-2">Report Documents</h6>
                                        @if ($bg['documents']->isNotEmpty())
                                            <div class="table-responsive">
                                                <table class="table table-striped table-hover align-middle mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th style="width: 80px;">Sl. No.</th>
                                                            <th>Document</th>
                                                            <th class="text-center" style="width: 140px;">File</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($bg['documents'] as $doc)
                                                            <tr>
                                                                <td>{{ $loop->iteration }}</td>
                                                                <td>
                                                                    <i
                                                                        class="fas {{ $doc->file_type === 'pdf' ? 'fa-file-pdf text-danger' : 'fa-file-image text-info' }} mr-1"></i>
                                                                    {{ $doc->original_name }}
                                                                </td>
                                                                <td class="text-center">
                                                                    @if ($doc->file_exists)
                                                                    <a href="{{ $doc->url }}" target="_blank"
                                                                        rel="noopener noreferrer"
                                                                        class="btn btn-sm btn-outline-info"
                                                                        aria-label="View {{ $doc->original_name }} (opens in a new tab)">
                                                                        <i class="fas fa-eye mr-1"></i> View
                                                                    </a>
                                                                    @else
                                                                        <span class="text-muted small">File not available</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <p class="text-muted mb-0">No report documents were attached.</p>
                                        @endif
                                    @elseif ($bg['status'] === 'checked')
                                        <p class="text-muted mb-0">The background check is complete. Use <strong>Open
                                                Background Check</strong> to view it.</p>
                                    @elseif ($bg['status'] === 'pending')
                                        <p class="text-muted mb-0">Payment received — the background check is being carried
                                            out. Results will appear here once it is completed.</p>
                                    @else
                                        {{-- add/update by tanmay das 07-10-26 --}}
                                        <p class="text-muted mb-0">No background check has been requested for this tenant
                                            yet. Click <strong>Request Background Check</strong> to request
                                            one{{ $bgNeedsAck ? ' — you will be asked to accept the terms first, then taken to payment' : ' — you will be taken to payment' }}.
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- add/update by tanmay das 24-10-26: complaints against this tenant (shared partial), each opens in a popup --}}
                        @if ($tenantComplaints->isNotEmpty())
                            <div class="tab-pane fade {{ $tpSub === 'complaints' ? 'show active' : '' }}" id="tp-complaints"
                                role="tabpanel" aria-labelledby="tp-complaints-tab">
                                @include('partials.tenant-profile.complaints', ['tenantComplaints' => $tenantComplaints])
                            </div>
                        @endif

                        <div class="tab-pane fade {{ $tpSub === 'income' ? 'show active' : '' }}" id="tp-income"
                            role="tabpanel" aria-labelledby="tp-income-tab">
                            @php
                                $iv = $incomeVerification;
                                [$ivBadge, $ivText] = [
                                    'verified' => ['success', 'Verified'],
                                    'email_sent' => ['warning', 'Request sent to tenant'],
                                    'in_progress' => ['warning', 'In progress'],
                                    'pending' => ['light', 'Pending'],
                                    'failed' => ['danger', 'Failed'],
                                    'expired' => ['secondary', 'Expired'],
                                    'cancelled' => ['secondary', 'Cancelled'],
                                ][$iv['status']] ?? ['light', 'Not requested'];
                                $ivReport = $iv['report'];
                            @endphp
                            <div class="card form-card">
                                <div class="card-header d-flex align-items-center">
                                    <h5 class="mb-0"><i class="fas fa-money-bill-wave mr-2"></i>Income Verification</h5>
                                    {{-- add/update by tanmay das 28-09-26: verified + paid -> invoice button beside the report --}}
                                    @if ($ivReport)
                                        <a href="{{ route('landlord.financial.payments.invoice.show', $iv['paidPayment']) }}"
                                            class="btn btn-sm btn-outline-info ml-auto mr-2" target="_blank"
                                            rel="noopener" title="Opens in a new tab">
                                            <i class="fas fa-file-invoice mr-1"></i> View Payment Invoice
                                        </a>
                                    @endif
                                    {{-- add/update by tanmay das 24-10-26: nothing requested yet (or the last request failed /
                                         expired / was cancelled) -> the landlord first sends the request to the tenant from here,
                                         the same action as the applicants page; once it is out, Open Full Report as before --}}
                                    @php
                                        $ivCanRequest = !$isRejected
                                            && !in_array($iv['status'], ['email_sent', 'in_progress', 'verified'], true);
                                    @endphp
                                    @if ($ivCanRequest)
                                        @if ($ivNeedsAck)
                                            <button type="button" class="btn btn-sm btn-primary {{ $ivReport ? '' : 'ml-auto' }}"
                                                data-toggle="modal" data-target="#ivReqAckModal">
                                                <i class="fas fa-paper-plane mr-1"></i> Request Income Verification
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('landlord.income-verification.send', $application->id) }}"
                                                class="{{ $ivReport ? '' : 'ml-auto' }} mb-0 js-iv-request-form">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-paper-plane mr-1"></i> Request Income Verification
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                    <a href="{{ route('landlord.financial.index', $application) }}"
                                        class="btn btn-sm btn-outline-info {{ $ivReport ? '' : 'ml-auto' }}">
                                        <i class="fas fa-external-link-alt mr-1"></i> Open Full Report
                                    </a>
                                    @endif
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-kv mb-3">
                                            <tbody>
                                                <tr>
                                                    <th>Status</th>
                                                    <td>
                                                        <span
                                                            class="badge badge-{{ $ivBadge }}">{{ $ivText }}</span>
                                                        @if ($iv['latest']?->verified_at)
                                                            <span
                                                                class="text-muted small ml-1">{{ $iv['latest']->verified_at->format('d M Y') }}</span>
                                                        @elseif ($iv['latest']?->email_sent_at)
                                                            <span class="text-muted small ml-1">sent
                                                                {{ $iv['latest']->email_sent_at->format('d M Y') }}</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th>Payment</th>
                                                    <td>
                                                        @if ($iv['paidPayment'])
                                                            <span class="badge badge-success">Succeeded</span>
                                                            <span
                                                                class="text-muted small ml-1">{{ optional($iv['paidPayment']->paid_at)->format('d M Y') }}</span>
                                                            {{-- the header carries the invoice button once verified + paid --}}
                                                            @unless ($ivReport)
                                                                <a href="{{ route('landlord.financial.payments.invoice.show', $iv['paidPayment']) }}"
                                                                    class="ml-2 small" target="_blank" rel="noopener"
                                                                    title="Opens in a new tab">View Invoice</a>
                                                            @endunless
                                                        @else
                                                            <span class="text-muted">Not paid</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @if ($ivReport)
                                                    <tr>
                                                        <th>Account Holder</th>
                                                        <td>{{ $ivReport['account_holder'] ?: '—' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Account Type</th>
                                                        <td>{{ $ivReport['account_type'] ?: '—' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Verified Monthly Income</th>
                                                        <td><strong>${{ number_format($ivReport['monthly_income'], 2) }}</strong>
                                                            @if ($ivReport['gross_income'] > 0)
                                                                <span class="text-muted small ml-1">(est. gross
                                                                    ${{ number_format($ivReport['gross_income'], 2) }})</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th>Declared Bi-Weekly Income</th>
                                                        <td>{{ $application->bi_weekly !== null ? '$' . number_format($application->bi_weekly, 2) : '—' }}
                                                            <span class="text-muted small ml-1">(from the
                                                                application)</span>
                                                        </td>
                                                    </tr>
                                                @endif
                                            </tbody>
                                        </table>
                                    </div>

                                    @if ($ivReport)
                                        <h6 class="mb-2">Income Sources</h6>
                                        @if (!empty($ivReport['schedules']))
                                            <div class="table-responsive">
                                                <table class="table table-striped table-hover align-middle mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th style="width: 80px;">Sl. No.</th>
                                                            <th>Source</th>
                                                            <th>Type</th>
                                                            <th>Frequency</th>
                                                            <th class="text-right">Monthly</th>
                                                            <th class="text-center">Score</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($ivReport['schedules'] as $s)
                                                            <tr>
                                                                <td>{{ $loop->iteration }}</td>
                                                                <td>{{ $s['source'] ?: '—' }}</td>
                                                                <td>{{ $s['type'] ?: '—' }}</td>
                                                                <td>{{ $s['frequency'] ?: '—' }}</td>
                                                                <td class="text-right">
                                                                    {{ $s['monthly'] !== null ? '$' . number_format($s['monthly'], 2) : '—' }}
                                                                </td>
                                                                <td class="text-center">{{ $s['score'] ?? '—' }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <p class="text-muted mb-0">No recurring income was detected in the verified
                                                account.</p>
                                        @endif
                                    @elseif ($iv['status'] === 'verified')
                                        <p class="text-muted mb-0">The tenant has completed verification. Pay for the
                                            report on <strong>Open Full Report</strong> to see the income details here.</p>
                                    @elseif ($iv['status'])
                                        <p class="text-muted mb-0">Income details will appear here once the tenant
                                            completes verification and the report is paid for.</p>
                                    @else
                                        <p class="text-muted mb-0">No income verification has been requested for this
                                            tenant yet.@if ($ivCanRequest) Click <strong>Request Income Verification</strong> to email
                                            the tenant a secure bank-verification link{{ $ivNeedsAck ? ' — you will be asked to accept the terms first' : '' }}.@endif</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="card form-card">
                        <div class="card-body text-muted">This tenant's account is no longer available.</div>
                    </div>
                @endif
            </div>

            @if ($agreementFileSend == true)
                <div class="tab-pane fade {{ $tab === 'agreement' ? 'show active' : '' }}" id="agreement"
                    role="tabpanel" aria-labelledby="agreement-tab">
                    <div class="card form-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-file-contract mr-2"></i> Agreement</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-kv mb-0">
                                    <tbody>
                                        <tr>
                                            <th>Agreement Number</th>
                                            <td>
                                                @if ($application->agreement_id)
                                                    {{ $application->agreement_id }}
                                                @else
                                                    <span class="text-muted mr-2">— not generated —</span>
                                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                                        data-toggle="modal" data-target="#generateAgreementIdModal">
                                                        <i class="fas fa-key mr-1"></i> Generate Agreement ID
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                        {{-- add/update by tanmay das 22-12-26: final rent terms, set with the agreement number (read-only) --}}
                                        @if ($application->agreement_id)
                                        <tr>
                                            <th>Rent Terms</th>
                                            <td>{{ \App\Models\TenantApplication::rentTermsText($application->final_rent_amount, $application->rent_due_day) ?? '— not set —' }}</td>
                                        </tr>
                                        @endif
                                        <tr>
                                            <th>Agreement File Send</th>
                                            <td>
                                                @if (\App\Support\StoredFile::exists($application->agreement_file))
                                                    {{-- add/update by tanmay das 29-08-26: the agreement is uploaded once.
                                                         Once it exists the landlord sees the file itself and can resend it
                                                         to the tenant -- there is no second upload. --}}
                                                    <div class="d-flex flex-wrap align-items-center">
                                                        {{-- add/update by tanmay das 06-10-26: View opens it on the page (no download) --}}
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-info mr-2 mb-1"
                                                            data-doc-preview="{{ route('landlord.applications.download-agreement', ['application' => $application, 'inline' => 1]) }}"
                                                            data-doc-download="{{ route('landlord.applications.download-agreement', ['application' => $application]) }}"
                                                            data-doc-title="Agreement"
                                                            data-doc-ext="{{ strtolower(pathinfo((string) $application->agreement_file, PATHINFO_EXTENSION)) }}">
                                                            <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                                        </button>
                                                        <a href="{{ route('landlord.applications.download-agreement', $application) }}"
                                                            class="btn btn-sm btn-outline-primary mr-2 mb-1">
                                                            <i class="fas fa-download mr-1"></i> Download Agreement
                                                        </a>
                                                        {{-- add/update by tanmay das 29-08-26: Resend to Tenant hidden on request.
                                                        <form method="POST"
                                                            action="{{ route('landlord.applications.resend-agreement', $application) }}"
                                                            class="d-inline mb-1"
                                                            onsubmit="return confirm('Resend the agreement email, with the agreement file attached, to {{ addslashes(optional($application->tenant)->email ?: 'the tenant') }}?');">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                                <i class="fas fa-paper-plane mr-1"></i> Resend to Tenant
                                                            </button>
                                                        </form>
                                                        --}}
                                                    </div>
                                                    @if ($application->agreement_original_name)
                                                        <small class="text-muted d-block mt-1">
                                                            <i
                                                                class="fas fa-file-pdf mr-1"></i>{{ $application->agreement_original_name }}
                                                        </small>
                                                    @endif
                                                @elseif ($application->agreement_file)
                                                    <span class="text-muted">— file not available —</span>
                                                @else
                                                    <span class="text-muted">— not uploaded —</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Signed Agreement File Received</th>
                                            <td>
                                                @if (\App\Support\StoredFile::exists($application->signed_agreement_file))
                                                    <div class="d-flex flex-wrap align-items-center">
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-success mr-2 mb-1"
                                                            data-doc-preview="{{ route('landlord.applications.download-agreement', ['application' => $application, 'type' => 'signed', 'inline' => 1]) }}"
                                                            data-doc-download="{{ route('landlord.applications.download-agreement', ['application' => $application, 'type' => 'signed']) }}"
                                                            data-doc-title="Signed Agreement"
                                                            data-doc-ext="{{ strtolower(pathinfo((string) $application->signed_agreement_file, PATHINFO_EXTENSION)) }}">
                                                            <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                                        </button>
                                                        <a href="{{ route('landlord.applications.download-agreement', $application) }}?type=signed"
                                                            class="btn btn-sm btn-outline-success mb-1">
                                                            <i class="fas fa-download mr-1"></i> Download Signed Agreement
                                                        </a>
                                                    </div>
                                                @elseif ($application->signed_agreement_file)
                                                    <span class="text-muted">— file not available —</span>
                                                @else
                                                    <span class="text-muted">— not uploaded —</span>
                                                @endif
                                            </td>
                                        </tr>
                                        {{-- add/update by tanmay das 06-10-26: the tenant's filled-in move-in inspection report --}}
                                        <tr>
                                            <th>Move-in Inspection Report</th>
                                            <td>
                                                @if (\App\Support\StoredFile::exists($application->inspection_report_file))
                                                    <div class="d-flex flex-wrap align-items-center">
                                                        <button type="button"
                                                            class="btn btn-sm btn-outline-success mr-2 mb-1"
                                                            data-doc-preview="{{ route('landlord.applications.download-agreement', ['application' => $application, 'type' => 'inspection', 'inline' => 1]) }}"
                                                            data-doc-download="{{ route('landlord.applications.download-agreement', ['application' => $application, 'type' => 'inspection']) }}"
                                                            data-doc-title="Move-in Inspection Report"
                                                            data-doc-ext="{{ strtolower(pathinfo((string) $application->inspection_report_file, PATHINFO_EXTENSION)) }}">
                                                            <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                                        </button>
                                                        <a href="{{ route('landlord.applications.download-agreement', ['application' => $application, 'type' => 'inspection']) }}"
                                                            class="btn btn-sm btn-outline-success mb-1">
                                                            <i class="fas fa-download mr-1"></i> Download Inspection Report
                                                        </a>
                                                    </div>
                                                @elseif ($application->inspection_report_file)
                                                    <span class="text-muted">— file not available —</span>
                                                @else
                                                    <span class="text-muted">— not uploaded —</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Final Move-in</th>
                                            <td>{{ optional($application->final_move_on_date)->format('d M Y') ?? '—' }}
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Agreement Date</th>
                                            <td>{{ $application->agreement_date_display ?? '—' }}</td>{{-- add/update by tanmay das 28-10-26: date + time + zone --}}
                                        </tr>
                                        <tr>
                                            <th>Landlord Verified</th>
                                            <td>{{ optional($application->landlord_verified_at)->format('d M Y') ?? '—' }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @php
                $ckSigned = (bool) $application->signed_agreement_file;
                $ckNumber = (bool) $application->agreement_id;
                $ckInspect = (bool) $application->inspection_report_file;
                $ckInsure = (bool) $application->tenant_insurance_file;
                $ckDone = (int) $ckSigned + (int) $ckNumber + (int) $ckInspect + (int) $ckInsure;
                $ckExt = fn($p) => strtolower(pathinfo((string) $p, PATHINFO_EXTENSION));
            @endphp
            <div class="tab-pane fade {{ $tab === 'prerequisites' ? 'show active' : '' }}" id="prerequisites"
                role="tabpanel" aria-labelledby="prereq-tab">
                <div class="card h-100 movein-checklist">
                    <div class="card-header d-flex align-items-center flex-wrap">
                        <h5 class="mb-0"><i class="fas fa-clipboard-check mr-2" aria-hidden="true"></i> Move-in
                            Checklist</h5>
                        {{-- add/update by tanmay das 14-10-26: "View Inspection Form" moved to the sidebar (Helpful menu) --}}
                        <span class="ml-auto movein-progress-text">{{ $ckDone }} of 4 complete</span>
                    </div>
                    <div class="card-body">
                        <div class="progress mb-3" style="height: 8px;" role="progressbar"
                            aria-label="Move-in checklist progress" aria-valuenow="{{ $ckDone }}"
                            aria-valuemin="0" aria-valuemax="4">
                            <div class="progress-bar" style="width: {{ $ckDone * 25 }}%; background: #1b8a4c;"></div>
                        </div>

                        <div class="table-responsive">
                            <table class="table mb-0 movein-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Item</th>
                                        <th scope="col">Provided by</th>
                                        <th scope="col">Status</th>
                                        <th scope="col" class="text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong>Signed Agreement</strong></td>
                                        <td>Tenant</td>
                                        <td>
                                            @if ($ckSigned)
                                                <span class="badge badge-success"><i class="fas fa-check mr-1"
                                                        aria-hidden="true"></i>Uploaded</span>
                                            @elseif ($application->agreement_file)
                                                <span class="badge badge-warning">Awaiting tenant</span>
                                                @if ($application->agreement_sign_by)
                                                    <small class="d-block mt-1">due
                                                        {{ $application->agreement_sign_by->format('d M Y') }}</small>
                                                @endif
                                            @else
                                                <span class="badge badge-light">Agreement not sent yet</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            @if ($ckSigned)
                                                @if (\App\Support\StoredFile::exists($application->signed_agreement_file))
                                                <button type="button" class="btn btn-sm btn-outline-info"
                                                    data-doc-preview="{{ route('landlord.applications.download-agreement', ['application' => $application, 'type' => 'signed', 'inline' => 1]) }}"
                                                    data-doc-download="{{ route('landlord.applications.download-agreement', ['application' => $application, 'type' => 'signed']) }}"
                                                    data-doc-title="Signed Agreement"
                                                    data-doc-ext="{{ $ckExt($application->signed_agreement_file) }}">
                                                    <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                                </button>
                                                @else
                                                    <span class="text-muted small">File not available</span>
                                                @endif
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Agreement Number</strong></td>
                                        <td>You</td>
                                        <td>
                                            @if ($ckNumber)
                                                <span class="badge badge-success"><i class="fas fa-check mr-1"
                                                        aria-hidden="true"></i>Issued</span>
                                                <small class="d-block mt-1">{{ $application->agreement_id }}</small>
                                            @elseif ($ckSigned)
                                                <span class="badge badge-info">Ready to generate</span>
                                            @else
                                                <span class="badge badge-light">After the signed copy</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            @if (!$ckNumber && $ckSigned)
                                                <a href="{{ route('landlord.applications.show', ['application' => $application, 'tab' => 'agreement']) }}"
                                                    class="btn btn-sm btn-primary">
                                                    <i class="fas fa-key mr-1" aria-hidden="true"></i> Generate
                                                </a>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Move-in Inspection Report</strong></td>
                                        <td>Tenant</td>
                                        <td>
                                            @if ($ckInspect)
                                                <span class="badge badge-success"><i class="fas fa-check mr-1"
                                                        aria-hidden="true"></i>Uploaded</span>
                                                {{-- add/update by tanmay das 06-10-26: the consent the tenant accepted with the upload --}}
                                                @php $ckConsent = $application->latestInspectionConsent(); @endphp
                                                @if ($ckConsent->isNotEmpty())
                                                    <small class="d-block mt-1"
                                                        title="{{ $ckConsent->pluck('label')->implode(' | ') }}">
                                                        <i class="fas fa-check-circle text-success mr-1"
                                                            aria-hidden="true"></i>Tenant accepted the inspection
                                                        confirmation on
                                                        {{ \Carbon\Carbon::parse($ckConsent->first()->acknowledged_at)->format('d M Y, g:i A') }}
                                                    </small>
                                                @endif
                                            @else
                                                <span class="badge badge-light">Not uploaded yet</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            @if ($ckInspect)
                                                @if (\App\Support\StoredFile::exists($application->inspection_report_file))
                                                <button type="button" class="btn btn-sm btn-outline-info mb-1"
                                                    data-doc-preview="{{ route('landlord.applications.download-agreement', ['application' => $application, 'type' => 'inspection', 'inline' => 1]) }}"
                                                    data-doc-download="{{ route('landlord.applications.download-agreement', ['application' => $application, 'type' => 'inspection']) }}"
                                                    data-doc-title="Move-in Inspection Report"
                                                    data-doc-ext="{{ $ckExt($application->inspection_report_file) }}">
                                                    <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                                </button>
                                                @else
                                                    <span class="text-muted small">File not available</span>
                                                @endif
                                            @endif
                                            @if (!$ckInspect)
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr class="movein-row-you">
                                        <td><strong>Tenant Insurance</strong></td>
                                        <td>You</td>
                                        {{-- add/update by tanmay das 14-10-26: upload sits in the row itself (was a separate form under
                                             the table); once uploaded the row shows View / Replace / Remove like the other rows --}}
                                        <td>
                                            @if ($ckInsure)
                                                <span class="badge badge-success"><i class="fas fa-check mr-1"
                                                        aria-hidden="true"></i>Uploaded</span>
                                            @else
                                                <div class="insurance-inline">
                                                    <span class="badge badge-warning">Upload required</span>
                                                    @if (!$isRejected)
                                                        <form method="POST"
                                                            action="{{ route('landlord.applications.upload-prereqs', $application) }}"
                                                            enctype="multipart/form-data" class="insurance-inline-form">
                                                            @csrf
                                                            <div class="custom-file custom-file-sm">
                                                                <input type="file" class="custom-file-input"
                                                                    id="tenantInsuranceFile" name="tenant_insurance_file"
                                                                    accept=".pdf,.jpg,.jpeg,.png" required
                                                                    aria-label="Tenant insurance document (PDF or photo, up to 5 MB)">
                                                                <label class="custom-file-label"
                                                                    for="tenantInsuranceFile">Choose file…</label>
                                                            </div>
                                                            <button type="submit" class="btn btn-sm btn-primary">
                                                                <i class="fas fa-upload mr-1" aria-hidden="true"></i>
                                                                Upload
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                                <small class="d-block text-muted mt-1">PDF or photo (JPG/PNG), up to 5 MB.
                                                    The tenant can view it on their application.</small>
                                            @endif
                                        </td>
                                        <td class="text-right text-nowrap">
                                            @if ($ckInsure)
                                                @if (!$isRejected)
                                                    {{-- Replace: pick a file and it uploads straight away --}}
                                                    <form method="POST"
                                                        action="{{ route('landlord.applications.upload-prereqs', $application) }}"
                                                        enctype="multipart/form-data" class="d-inline">
                                                        @csrf
                                                        <input type="file" class="d-none js-insurance-replace"
                                                            id="tenantInsuranceReplace" name="tenant_insurance_file"
                                                            accept=".pdf,.jpg,.jpeg,.png">
                                                        <label for="tenantInsuranceReplace"
                                                            class="btn btn-sm btn-outline-primary mb-0" role="button"
                                                            tabindex="0"
                                                            title="Re-upload the tenant insurance document (PDF or photo, up to 5 MB)">
                                                            <i class="fas fa-upload mr-1" aria-hidden="true"></i>
                                                            Re-upload
                                                        </label>
                                                    </form>
                                                @endif
                                                @if (\App\Support\StoredFile::exists($application->tenant_insurance_file))
                                                <button type="button" class="btn btn-sm btn-outline-info"
                                                    data-doc-preview="{{ asset('public/' . $application->tenant_insurance_file) }}"
                                                    data-doc-download="{{ asset('public/' . $application->tenant_insurance_file) }}"
                                                    data-doc-title="Tenant Insurance">
                                                    <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                                </button>
                                                @else
                                                    <span class="text-muted small">File not available</span>
                                                @endif

                                                {{-- add/update by tanmay das 14-10-26: Remove (delete) commented out at the user's request -- Replace
                                                     still swaps the file; the landlord.applications.remove-insurance route is left in place
                                                @if (!$isRejected)
                                                    <form method="POST" action="{{ route('landlord.applications.remove-insurance', $application) }}" class="d-inline"
                                                        onsubmit="return confirm('Remove the tenant insurance document?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Remove the tenant insurance document">
                                                            <i class="fas fa-trash-alt" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                                --}}
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                    @if ($application->legal_agreement_file)
                                        <tr class="movein-row-legacy">
                                            <td><strong>Legal Agreement</strong> <small class="d-block">uploaded
                                                    earlier</small></td>
                                            <td>You</td>
                                            <td><span class="badge badge-light">On file</span></td>
                                            <td class="text-right">
                                                @if (\App\Support\StoredFile::exists($application->legal_agreement_file))
                                                <button type="button" class="btn btn-sm btn-outline-info"
                                                    data-doc-preview="{{ asset('public/' . $application->legal_agreement_file) }}"
                                                    data-doc-download="{{ asset('public/' . $application->legal_agreement_file) }}"
                                                    data-doc-title="Legal Agreement">
                                                    <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                                </button>
                                                @else
                                                    <span class="text-muted small">File not available</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        {{-- add/update by tanmay das 14-10-26: insurance upload moved into its row above --}}
                    </div>
                </div>
            </div>

        </div>

    </div>

    @if (!$isRejected)
        <div class="modal fade" id="rejectAppModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('landlord.applications.reject', $application) }}"
                    class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Reject Application</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label>Reason (optional)</label>
                            <textarea name="reason" class="form-control" rows="4"
                                placeholder="Add a reason to include in the communication log (optional)"></textarea>
                            <small class="text-muted d-block mt-1">If provided, this reason will be concatenated to the
                                communication remarks.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                        <button class="btn btn-danger" type="submit">
                            <i class="fas fa-times mr-1"></i> Reject
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="modal fade" id="rejectAfterFinalModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('landlord.applications.reject', $application) }}"
                class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Reject Application After Final Request</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <p>This will reject the application even though the tenant has submitted their final move-in date
                            request.</p>
                    </div>
                    <div class="form-group">
                        <label>Reason (optional)</label>
                        <textarea name="reason" class="form-control" rows="4" placeholder="Add a reason..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                    <button class="btn btn-danger" type="submit">Reject Application</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="sendAgreementModal" tabindex="-1" aria-labelledby="sendAgreementModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"> <!-- Added 'modal-dialog-centered' to vertically center it -->
            <div class="modal-content">

                {{-- add/update by tanmay das 29-08-26: the agreement is uploaded once. If one is
                     already on file this modal shows it and offers a resend instead of a second
                     upload -- generateAgreement() enforces the same rule server-side. --}}
                <!-- Modal Header -->
                <div class="modal-header">
                    <h5 class="modal-title" id="sendAgreementModalLabel">
                        {{ $application->agreement_file ? 'Agreement File' : 'Upload Agreement File' }}
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="modal-body">
                    @if ($application->agreement_file)
                        <p class="mb-2">This agreement has already been sent to the tenant. It cannot be
                            replaced &mdash; you can download it or send it again.</p>
                        <div class="d-flex align-items-center p-2 mb-3 bg-light rounded">
                            <i class="fas fa-file-pdf fa-2x text-danger mr-3" aria-hidden="true"></i>
                            <div>
                                <strong>{{ $application->agreement_original_name ?: 'Agreement document' }}</strong>
                                <small class="d-block text-muted">
                                    Sent {{ optional($application->landlord_verified_at)->format('d M Y') ?: '—' }}
                                </small>
                            </div>
                        </div>
                        @if (\App\Support\StoredFile::exists($application->agreement_file))
                        <a href="{{ route('landlord.applications.download-agreement', $application) }}"
                            class="btn btn-outline-primary btn-block">
                            <i class="fas fa-download mr-1"></i> Download Agreement
                        </a>
                        @else
                            <p class="text-muted small mb-0">The agreement file is not available on the server.</p>
                        @endif
                    @else
                        <form id="uploadAgreementForm" method="POST"
                            action="{{ route('landlord.applications.generate-agreement', $application) }}"
                            enctype="multipart/form-data">
                            @csrf
                            {{-- add/update by tanmay das 28-10-26: the landlord's time zone, so the agreement date/time is saved in it --}}
                            <input type="hidden" name="agreement_tz" value="">
                            <script>try { document.currentScript.previousElementSibling.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}</script>
                            <input type="hidden" name="final_move_on_date" id="modal_final_move_on_date">
                            <input type="hidden" name="agreement_date" id="modal_agreement_date">
                            <input type="hidden" name="remarks" id="modal_remarks">

                            <div class="form-group">
                                <label for="agreementFile" class="font-weight-bold">Select Agreement Document</label>
                                <div class="custom-file">
                                    <input type="file" class="custom-file-input" id="agreementFile"
                                        name="agreement_file" accept=".pdf" required>
                                    <label class="custom-file-label" for="agreementFile">Choose file...</label>
                                    <small class="form-text text-muted">Accepted formats: PDF (Max 5MB).</small>
                                </div>
                            </div>
                            {{-- add/update by tanmay das 22-12-26: this submit issues the agreement number, so the final rent
                                 terms are entered here too (only while no number exists yet) --}}
                            @if (!$application->agreement_id)
                                @include('landlord.applications.partials._rent_terms_fields', ['rtPrefix' => 'uploadAgr', 'rtAmount' => $application->property?->property_price])
                            @endif
                        </form>
                    @endif
                </div>

                <!-- Modal Footer -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        {{ $application->agreement_file ? 'Close' : 'Cancel' }}
                    </button>
                    @if ($application->agreement_file)
                        {{-- add/update by tanmay das 29-08-26: Resend to Tenant hidden on request.
                        <form method="POST"
                            action="{{ route('landlord.applications.resend-agreement', $application) }}"
                            class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-paper-plane mr-1"></i> Resend to Tenant
                            </button>
                        </form>
                        --}}
                    @else
                        <button type="submit" form="uploadAgreementForm" class="btn btn-success">Upload &amp;
                            Submit</button>
                    @endif
                </div>

            </div>
        </div>
    </div>

    {{-- Generate Agreement ID Modal --}}
    @if (!$application->agreement_id)
        <div class="modal fade" id="generateAgreementIdModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-key mr-2"></i> Generate Agreement ID</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <form method="POST"
                        action="{{ route('landlord.applications.generate-agreement-id', $application) }}">
                        @csrf
                        {{-- add/update by tanmay das 28-10-26: the landlord's time zone, so the agreement date/time is saved in it --}}
                        <input type="hidden" name="agreement_tz" value="">
                        <script>try { document.currentScript.previousElementSibling.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}</script>
                        <div class="modal-body">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="acceptedSignedCopy"
                                    name="accepted_signed_copy" value="1" required>
                                <label class="custom-control-label" for="acceptedSignedCopy">
                                    I have accepted the signed agreement copy
                                </label>
                            </div>
                            {{-- add/update by tanmay das 22-12-26: final rent terms are entered together with the agreement number --}}
                            <div class="mt-3">
                                @include('landlord.applications.partials._rent_terms_fields', ['rtPrefix' => 'genAgrId', 'rtAmount' => $application->property?->property_price])
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-key mr-1"></i> Generate
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- add/update by tanmay das 06-10-26: Move-in Checklist tab --}}
    <style>
        .movein-checklist .movein-progress-text {
            font-size: 14px;
            font-weight: 600;
            color: #1C2E4A;
        }

        .movein-table th {
            font-size: 14px;
            color: #475569;
            font-weight: 700;
            border-top: 0;
            white-space: nowrap;
        }

        .movein-table td {
            font-size: 14px;
            color: #1C2E4A;
            vertical-align: middle;
        }

        .movein-table small {
            font-size: 13px;
            color: #475569;
        }

        .movein-table .badge {
            font-size: 13px;
            font-weight: 600;
            padding: .3em .6em;
        }

        .movein-table .badge-success {
            background: #e3f6ec;
            color: #14532d;
        }

        .movein-table .badge-warning {
            background: #fff4d6;
            color: #6b4a00;
        }

        .movein-table .badge-info {
            background: #e3f0fb;
            color: #0b4a7a;
        }

        .movein-table .badge-light {
            background: #eef1f5;
            color: #334155;
        }

        .movein-table .movein-row-you td {
            background: #fbfdff;
        }

        .movein-table .movein-row-legacy td {
            background: #fafafa;
        }

        .movein-upload label {
            font-size: 14px;
            font-weight: 700;
            color: #1C2E4A;
        }

        .movein-upload .form-text {
            font-size: 13px;
            color: #475569;
        }

        .movein-upload-row {
            display: flex;
            flex-direction: row;
            gap: .5rem;
            align-items: center;
            max-width: 640px;
        }

        .movein-upload-row .custom-file {
            flex: 1 1 auto;
            min-width: 0;
        }

        .movein-upload-row .btn {
            flex: 0 0 auto;
            display: inline-flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            height: calc(1.5em + .75rem + 2px);
            padding-top: 0;
            padding-bottom: 0;
        }

        @media (max-width: 575.98px) {
            .movein-upload-row {
                flex-direction: column;
            }
        }

        /* add/update by tanmay das 14-10-26: insurance upload inside the checklist row */
        .insurance-inline {
            display: flex;
            flex-direction: row;
            flex-wrap: wrap;
            align-items: center;
            gap: .5rem;
        }

        .insurance-inline-form {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: .5rem;
            margin: 0;
        }

        .insurance-inline-form .custom-file {
            width: 240px;
            height: calc(1.5em + .5rem + 2px);
        }

        .insurance-inline-form .custom-file-input {
            height: calc(1.5em + .5rem + 2px);
        }

        .insurance-inline-form .custom-file-label {
            height: calc(1.5em + .5rem + 2px);
            padding: .25rem .5rem;
            font-size: 14px;
            line-height: 1.5;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
            padding-right: 5.5rem;
        }

        .insurance-inline-form .custom-file-label::after {
            height: calc(1.5em + .5rem);
            padding: .25rem .5rem;
            line-height: 1.5;
        }

        @media (max-width: 575.98px) {
            .insurance-inline-form {
                flex-wrap: wrap;
            }

            .insurance-inline-form .custom-file {
                width: 100%;
            }
        }
    </style>
    <script>
        document.addEventListener('change', function(e) {
            if (e.target && e.target.id === 'tenantInsuranceFile') {
                var f = e.target.files && e.target.files.length ? e.target.files[0].name : 'Choose file…';
                e.target.nextElementSibling.textContent = f;
            }
            // add/update by tanmay das 14-10-26: Replace uploads as soon as a file is picked
            if (e.target && e.target.id === 'tenantInsuranceReplace' && e.target.files && e.target.files.length) {
                e.target.form.submit();
            }
        });
    </script>
    @include('partials.document-preview') {{-- add/update by tanmay das 06-10-26 --}}
    {{-- add/update by tanmay das 19-10-26: "Rate Tenant" popup -- the old rate page (landlord/tenants/rate) and
         rating page (landlord/tenants/rate-show) in one modal. Posts to the existing landlord.tenants.rate.store with
         from=application, which returns to this page; validation errors come back in the "rateTenant" bag and
         reopen the popup. Documents and the tenant's contact details are not repeated here: this page already
         lists the documents, and hides the tenant's email/mobile until "Request for Contact info". --}}
    @if ($application->tenant && ($tenantRating || $ratingOpen))
        @php
            $rtErrors = $errors->getBag('rateTenant');
            $rtLabels = [1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very Good', 5 => 'Excellent'];
            $rtOld = (int) old('rating', 5);
            $rtOld = ($rtOld >= 1 && $rtOld <= 5) ? $rtOld : 5;
        @endphp
        <div class="modal fade" id="rateTenantModal" tabindex="-1" role="dialog" aria-labelledby="rateTenantModalTitle"
             aria-hidden="true" data-reopen="{{ $rtErrors->any() ? '1' : '0' }}">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="rateTenantModalTitle">
                            <i class="fas fa-star text-warning mr-1" aria-hidden="true"></i>
                            {{ $tenantRating ? 'Tenant Rating' : 'Rate Tenant' }}
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>

                    @php
                        $rtSummary = [
                            'Tenant'        => e($application->tenant->name ?? '—'),
                            'Application #' => '<span class="application-no">' . e($application->application_id ?? '—') . '</span>',
                            // add/update by tanmay das 22-10-26: property name removed from this popup on request
                            // 'Property'      => '<span class="property-name">' . e(optional($application->property)->property_title ?? '—') . '</span>',
                            'Final Move-in' => e(optional($application->final_move_on_date)->format('d M Y') ?? '—'),
                        ];
                    @endphp

                    @if ($tenantRating)
                        <div class="modal-body">
                            {{-- add/update by tanmay das 22-10-26: Tenant Details and Rating Details in ONE table, like the complaint
                                 popup -- a header row names the two halves, then tenant label | value | rating label | value.
                                 Right-hand order kept: Rating, Rated By, Rated Date, Comment (only when given). --}}
                            @php
                                $rtDate = $tenantRating->rated_at ?? $tenantRating->created_at; // rated_at has no date cast, so it may be a string
                                $rtRight = [
                                    'Rating' => '<span class="rt-static-stars" role="img" aria-label="' . (int) $tenantRating->rating . ' out of 5 stars">'
                                        . implode('', array_map(fn ($i) => '<i class="' . ($i <= (int) $tenantRating->rating ? 'fas' : 'far') . ' fa-star" aria-hidden="true"></i>', range(1, 5)))
                                        . '</span> <strong class="ml-1">' . (int) $tenantRating->rating . '/5</strong>'
                                        . '<small class="text-muted d-block">' . e($rtLabels[(int) $tenantRating->rating] ?? '') . '</small>',
                                    'Rated By' => e(optional($tenantRating->landlord)->name ?? '—') . ' <span class="text-success">(you)</span>',
                                    'Rated Date' => $rtDate ? \Illuminate\Support\Carbon::parse($rtDate)->format('d M Y') : '—',
                                ];
                                if (trim((string) $tenantRating->comment) !== '') {
                                    $rtRight['Comment'] = '<span style="white-space: pre-line;">' . e($tenantRating->comment) . '</span>';
                                }
                                $rtRows = max(count($rtSummary), count($rtRight));
                                $rtL = array_pad(array_map(null, array_keys($rtSummary), array_values($rtSummary)), $rtRows, [null, null]);
                                $rtR = array_pad(array_map(null, array_keys($rtRight), array_values($rtRight)), $rtRows, [null, null]);
                            @endphp
                            <div class="table-responsive">
                                <table class="table table-sm cp-one-table mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="colgroup" colspan="2"><i class="fas fa-user mr-1" aria-hidden="true"></i> Tenant Details</th>
                                            <th scope="colgroup" colspan="2" class="cp-split"><i class="fas fa-star-half-alt mr-1" aria-hidden="true"></i> Rating Details</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @for ($r = 0; $r < $rtRows; $r++)
                                            <tr>
                                                @if ($rtL[$r][0] !== null)
                                                    <th scope="row">{{ $rtL[$r][0] }}</th><td>{!! $rtL[$r][1] !!}</td>
                                                @else
                                                    <th></th><td></td>
                                                @endif
                                                @if ($rtR[$r][0] !== null)
                                                    <th scope="row" class="cp-split">{{ $rtR[$r][0] }}</th><td>{!! $rtR[$r][1] !!}</td>
                                                @else
                                                    <th class="cp-split"></th><td></td>
                                                @endif
                                            </tr>
                                        @endfor
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
                        </div>
                    @else
                        <form action="{{ route('landlord.tenants.rate.store', $application) }}" method="POST" id="rateTenantForm">
                            @csrf
                            <input type="hidden" name="from" value="application">
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-5 mb-3 mb-md-0">
                                        <h6 class="rt-section-title"><i class="fas fa-user mr-1" aria-hidden="true"></i> Tenant Details</h6>
                                        <table class="table table-sm table-kv mb-0">
                                            <tbody>
                                                @foreach ($rtSummary as $k => $v)
                                                    <tr><th style="width:45%">{{ $k }}</th><td>{!! $v !!}</td></tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="col-md-7">
                                        <fieldset class="form-group">
                                            <legend class="rt-section-title">Rating <span class="text-danger">*</span></legend>
                                            <div class="rt-stars" role="radiogroup" aria-label="Rate this tenant">
                                                @for ($i = 5; $i >= 1; $i--)
                                                    <input type="radio" id="rt-star{{ $i }}" name="rating" value="{{ $i }}" {{ $rtOld === $i ? 'checked' : '' }}>
                                                    <label for="rt-star{{ $i }}" aria-label="{{ $i }} star{{ $i > 1 ? 's' : '' }} - {{ $rtLabels[$i] }}"><i class="fas fa-star" aria-hidden="true"></i></label>
                                                @endfor
                                            </div>
                                            <small id="rt-rating-help" class="text-muted d-block mt-1" aria-live="polite">{{ $rtLabels[$rtOld] }} &mdash; {{ $rtOld }} star{{ $rtOld > 1 ? 's' : '' }} selected</small>
                                            @if ($rtErrors->has('rating'))<small class="text-danger d-block">{{ $rtErrors->first('rating') }}</small>@endif
                                        </fieldset>

                                        <div class="form-group mb-0">
                                            <label for="rt-comment" class="font-weight-bold">Comment <span class="text-muted font-weight-normal">(optional)</span></label>
                                            <textarea id="rt-comment" name="comment" rows="4" maxlength="2000" placeholder="Write your feedback..."
                                                      class="form-control {{ $rtErrors->has('comment') ? 'is-invalid' : '' }}">{{ old('comment') }}</textarea>
                                            <small class="text-muted">Up to 2000 characters. The tenant is emailed when you submit, and a rating can't be changed afterwards.</small>
                                            @if ($rtErrors->has('comment'))<div class="invalid-feedback d-block">{{ $rtErrors->first('comment') }}</div>@endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary" id="rateTenantSubmit"><i class="fas fa-save mr-1" aria-hidden="true"></i> Submit Rating</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif
        {{-- add/update by tanmay das 24-10-26: details popup per complaint in the Complaints sub-tab (shared partial) --}}
        @include('partials.tenant-profile.complaint-modals', ['tenantComplaints' => $tenantComplaints])

    {{-- add/update by tanmay das 19-10-26: "File Complaint" popup -- the old complaint pages
         (landlord/tenants/complaints/create + show) in one modal. Posts to the existing landlord.tenants.complaints.store
         with from=application, which returns to this page; validation errors come back in the "complaintTenant" bag and
         reopen the popup. Read-only once a complaint exists (status, admin's reject reason, document, remark).
         Documents and the tenant's contact details are not repeated: this page already lists the documents, and hides
         the tenant's email/mobile until "Request for Contact info". --}}
    @if ($application->tenant && ($tenantComplaint || $ratingOpen))
        @php
            $cpErrors = $errors->getBag('complaintTenant');
            $cpSummary = [
                'Tenant'        => e($application->tenant->name ?? '—'),
                'Application #' => '<span class="application-no">' . e($application->application_id ?? '—') . '</span>',
                // add/update by tanmay das 22-10-26: property name removed from this popup on request
                // 'Property'      => '<span class="property-name">' . e(optional($application->property)->property_title ?? '—') . '</span>',
                'Final Move-in' => e(optional($application->final_move_on_date)->format('d M Y') ?? '—'),
            ];
        @endphp

        <div class="modal fade" id="complaintTenantModal" tabindex="-1" role="dialog" aria-labelledby="complaintTenantModalTitle"
             aria-hidden="true" data-reopen="{{ $cpErrors->any() ? '1' : '0' }}">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="complaintTenantModalTitle">
                            <i class="fas fa-exclamation-triangle text-danger mr-1" aria-hidden="true"></i>
                            {{ $tenantComplaint ? 'Your Complaint' : 'File a Complaint' }}
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>

                    @if ($tenantComplaint)
                        @php
                            $cpStatus = strtolower((string) ($tenantComplaint->status ?: 'pending'));
                            $cpBadge = $cpStatus === 'approved' ? 'success' : ($cpStatus === 'rejected' ? 'danger' : 'warning');
                            $cpNote = [
                                'pending'  => 'An admin is reviewing this complaint. You will be emailed when it is approved or rejected.',
                                'approved' => 'Approved by an admin.',
                                'rejected' => 'Rejected by an admin.',
                            ][$cpStatus] ?? '';
                            $cpDate = $tenantComplaint->complaint_date ?: $tenantComplaint->created_at;
                        @endphp
                        <div class="modal-body">
                            {{-- add/update by tanmay das 22-10-26: Tenant Details and Your Complaint Details in ONE table -- a header
                                 row names the two halves, then each row is tenant label | value | complaint label | value.
                                 Right-hand order kept: Complaint ID, Document, Your Remark (only when given), Filed On.
                                 There is no decision-date column, so the admin decision date is updated_at -- a filed
                                 complaint is only ever updated by the admin's approve/reject. --}}
                            @php
                                $cpDecidedOn = $cpStatus !== 'pending' ? $tenantComplaint->updated_at : null;
                                $cpRight = ['Complaint ID' => e($tenantComplaint->complaint_id ?: '—')];
                                $cpRight['Document'] = \App\Support\StoredFile::exists($tenantComplaint->document_path)
                                    // new tab, not data-doc-preview: that viewer is itself a modal, and Bootstrap 4 can't stack two
                                    ? '<a href="' . e(asset('public/' . $tenantComplaint->document_path)) . '" target="_blank" rel="noopener"'
                                      . ' class="btn btn-sm btn-outline-info" aria-label="View complaint document (opens in a new tab)">'
                                      . '<i class="fas fa-eye mr-1" aria-hidden="true"></i> View</a>'
                                    : ($tenantComplaint->document_path ? '<span class="text-muted">File not available</span>' : '—');
                                if (trim((string) $tenantComplaint->remark) !== '') {
                                    $cpRight['Your Remark'] = '<span style="white-space: pre-line;">' . e($tenantComplaint->remark) . '</span>';
                                }
                                $cpRight['Filed On'] = $cpDate ? \Illuminate\Support\Carbon::parse($cpDate)->format('d M Y') : '—';
                                $cpRows = max(count($cpSummary), count($cpRight));
                                $cpL = array_pad(array_map(null, array_keys($cpSummary), array_values($cpSummary)), $cpRows, [null, null]);
                                $cpR = array_pad(array_map(null, array_keys($cpRight), array_values($cpRight)), $cpRows, [null, null]);
                            @endphp
                            <div class="table-responsive">
                                <table class="table table-sm cp-one-table mb-0">
                                    <thead>
                                        <tr>
                                            <th scope="colgroup" colspan="2"><i class="fas fa-user mr-1" aria-hidden="true"></i> Tenant Details</th>
                                            <th scope="colgroup" colspan="2" class="cp-split"><i class="fas fa-file-alt mr-1" aria-hidden="true"></i> Your Complaint Details</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @for ($r = 0; $r < $cpRows; $r++)
                                            <tr>
                                                @if ($cpL[$r][0] !== null)
                                                    <th scope="row">{{ $cpL[$r][0] }}</th><td>{!! $cpL[$r][1] !!}</td>
                                                @else
                                                    <th></th><td></td>
                                                @endif
                                                @if ($cpR[$r][0] !== null)
                                                    <th scope="row" class="cp-split">{{ $cpR[$r][0] }}</th><td>{!! $cpR[$r][1] !!}</td>
                                                @else
                                                    <th class="cp-split"></th><td></td>
                                                @endif
                                            </tr>
                                        @endfor
                                    </tbody>
                                </table>
                            </div>
                            {{-- add/update by tanmay das 22-10-26: the admin's decision in its own full-width "Admin Response"
                                 table under both columns (labels across the top, values below), tinted by outcome
                                 (red rejected / green approved / amber awaiting review) --}}
                            <section class="cp-admin-response cp-admin-{{ $cpStatus }}" aria-labelledby="cpAdminResponseTitle">
                                <h6 class="cp-admin-title" id="cpAdminResponseTitle">
                                    <i class="fas fa-user-shield mr-1" aria-hidden="true"></i> Admin Response
                                </h6>
                                <div class="table-responsive">
                                    <table class="table table-sm cp-admin-table mb-0">
                                        <thead>
                                            <tr>
                                                <th scope="col" style="width:22%">Status</th>
                                                @if ($cpStatus === 'rejected')
                                                    <th scope="col">Reject Reason</th>
                                                @endif
                                                @if ($cpDecidedOn)
                                                    <th scope="col" style="width:22%">{{ $cpStatus === 'rejected' ? 'Rejected On' : 'Approved On' }}</th>
                                                @endif
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>
                                                    <span class="badge badge-{{ $cpBadge }}">{{ ucfirst($cpStatus) }}</span>
                                                    @if ($cpStatus === 'pending')<span class="cp-admin-wait">Awaiting admin review</span>@endif
                                                </td>
                                                @if ($cpStatus === 'rejected')
                                                    <td style="white-space: pre-line;">{{ $tenantComplaint->reject_reason ?: '—' }}</td>
                                                @endif
                                                @if ($cpDecidedOn)
                                                    <td>{{ \Illuminate\Support\Carbon::parse($cpDecidedOn)->format('d M Y') }}</td>
                                                @endif
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
                        </div>
                    @else
                        <form action="{{ route('landlord.tenants.complaints.store', $application) }}" method="POST"
                              enctype="multipart/form-data" id="complaintTenantForm">
                            @csrf
                            <input type="hidden" name="from" value="application">
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-5 mb-3 mb-md-0">
                                        <h6 class="cp-section-title"><i class="fas fa-user mr-1" aria-hidden="true"></i> Tenant Details</h6>
                                        <table class="table table-sm table-kv mb-0">
                                            <tbody>
                                                @foreach ($cpSummary as $k => $v)
                                                    <tr><th style="width:45%">{{ $k }}</th><td>{!! $v !!}</td></tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="col-md-7">
                                        <div class="form-group">
                                            <label for="cp-document" class="font-weight-bold">Supporting Document <span class="text-danger">*</span></label>
                                            <div class="custom-file">
                                                <input type="file" class="custom-file-input {{ $cpErrors->has('document') ? 'is-invalid' : '' }}"
                                                       id="cp-document" name="document" accept=".pdf,application/pdf" required aria-describedby="cp-document-help">
                                                <label class="custom-file-label" for="cp-document" id="cp-document-name">Choose a PDF…</label>
                                            </div>
                                            <small id="cp-document-help" class="text-muted d-block mt-1">PDF only, up to 10 MB. Attach the evidence for your complaint (e.g. notices, receipts, photos saved as PDF).</small>
                                            @if ($cpErrors->has('document'))<div class="invalid-feedback d-block">{{ $cpErrors->first('document') }}</div>@endif
                                        </div>

                                        <div class="form-group mb-0">
                                            <label for="cp-remark" class="font-weight-bold">Remark <span class="text-muted font-weight-normal">(optional)</span></label>
                                            <textarea id="cp-remark" name="remark" rows="5" placeholder="Describe your complaint (max 2000 words)"
                                                      class="form-control {{ $cpErrors->has('remark') ? 'is-invalid' : '' }}">{{ old('remark') }}</textarea>
                                            @if ($cpErrors->has('remark'))<div class="invalid-feedback d-block">{{ $cpErrors->first('remark') }}</div>@endif
                                        </div>
                                        <p class="small text-muted mt-2 mb-0">
                                            <i class="fas fa-info-circle mr-1" aria-hidden="true"></i>
                                            Your complaint stays <strong>Pending</strong> until an admin reviews it. Landlords reviewing this tenant can see it, with its review status. You can file one complaint per application.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger" id="complaintTenantSubmit"><i class="fas fa-paper-plane mr-1" aria-hidden="true"></i> Submit Complaint</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <!-- 1. jQuery (Slim version is sufficient for modals) -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.slim.min.js"></script>

    <!-- 2. Popper.js (Required for tooltips/popovers/modals placement) -->
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>

    <!-- 3. Bootstrap 4 Compiled JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.min.js"></script>

    <script>
        $(document).ready(function() {
            // Populate hidden fields from the triggering inline form before the modal opens
            $('#sendAgreementModal').on('show.bs.modal', function(event) {
                // Reset first so hidden fields start clean
                document.getElementById('uploadAgreementForm').reset();
                $('.custom-file-label[for="agreementFile"]').text('Choose file...');

                // Then populate hidden fields from the triggering inline form
                var parentForm = $(event.relatedTarget).closest('form');
                $('#modal_final_move_on_date').val(parentForm.find('[name="final_move_on_date"]').val());
                $('#modal_agreement_date').val(parentForm.find('[name="agreement_date"]').val());
                $('#modal_remarks').val(parentForm.find('[name="remarks"]').val());
            });

            // Update the custom file label when a file is selected
            $('#agreementFile').on('change', function() {
                var name = this.files.length ? this.files[0].name : 'Choose file...';
                $(this).next('.custom-file-label').text(name);
            });
        });
    </script>

    <script>
        (function() {
            const hash = window.location.hash.replace('#', '');
            if (hash) {
                const trigger = document.querySelector(`a[data-toggle="tab"][href="#${hash}"]`);
                if (trigger) $(trigger).tab('show');
            }
            $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
                const id = e.target.getAttribute('href');
                if (id) history.replaceState(null, '', id);
            });
        })();
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>

    {{-- add/update by tanmay das 07-10-26: background-check terms popup for "Request Background Check" (same partial and
         acknowledge route as the applicants page; the server re-validates the ticks) --}}
    @if ($bgNeedsAck)
        <form id="bgCheckReqAckForm" method="POST"
            action="{{ route('landlord.applications.background.acknowledge', $application) }}">
            @csrf
        </form>
        @include('partials.required-documents-modal', [
            'requiredDocuments' => $bgAckItems,
            'formId' => 'bgCheckReqAckForm',
            'modalId' => 'bgCheckReqAckModal',
            'title' => 'Accept Terms & Conditions',
            'introText' =>
                'Please read and accept the following before you can proceed with the tenant background check for this application.',
            'dismissible' => true,
            'googleStyle' => true,
        ])
        <script>
            (function() {
                var btn = document.getElementById('bgCheckReqAckModalAcceptBtn');
                var form = document.getElementById('bgCheckReqAckForm');
                if (btn && form) btn.addEventListener('click', function() {
                    form.submit();
                });
            })();
        </script>
    @endif
    {{-- add/update by tanmay das 24-10-26: income-verification terms popup for "Request Income Verification" (same partial
         as the applicants page; landlord.income-verification.send re-validates the ticks and then emails the tenant) --}}
    @if ($ivNeedsAck)
        <form id="ivReqAckForm" method="POST"
            action="{{ route('landlord.income-verification.send', $application->id) }}">
            @csrf
        </form>
        @include('partials.required-documents-modal', [
            'requiredDocuments' => $ivAckItems,
            'formId' => 'ivReqAckForm',
            'modalId' => 'ivReqAckModal',
            'title' => 'Accept Terms & Conditions',
            'introText' =>
                'Please read and accept the following before you can request tenant income verification for this application.',
            'dismissible' => true,
            'googleStyle' => true,
        ])
        <script>
            (function() {
                var btn = document.getElementById('ivReqAckModalAcceptBtn');
                var form = document.getElementById('ivReqAckForm');
                if (btn && form) btn.addEventListener('click', function() {
                    btn.disabled = true;
                    form.submit();
                });
            })();
        </script>
    @endif
    {{-- no double submit on the direct "Request Income Verification" button --}}
    <script>
        document.querySelectorAll('.js-iv-request-form').forEach(function(form) {
            form.addEventListener('submit', function() {
                var b = form.querySelector('button[type="submit"]');
                if (b) { b.disabled = true; b.innerHTML = '<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Sending...'; }
            });
        });
    </script>
    {{-- add/update by tanmay das 19-10-26: Rate Tenant popup -- label under the stars, reopen on a validation
         error, no double submit --}}
    <script>
        (function() {
            var modal = document.getElementById('rateTenantModal');
            if (!modal) return;
            var labels = {1: 'Poor', 2: 'Fair', 3: 'Good', 4: 'Very Good', 5: 'Excellent'};
            var help = document.getElementById('rt-rating-help');
            modal.addEventListener('change', function(e) {
                if (e.target && e.target.name === 'rating' && help) {
                    var v = parseInt(e.target.value || '0', 10);
                    help.textContent = (labels[v] || '') + ' — ' + v + ' star' + (v > 1 ? 's' : '') + ' selected';
                }
            });
            var form = document.getElementById('rateTenantForm');
            var submit = document.getElementById('rateTenantSubmit');
            if (form && submit) form.addEventListener('submit', function() {
                submit.disabled = true;
                submit.innerHTML = '<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Submitting...';
            });
            if (modal.getAttribute('data-reopen') === '1' && window.jQuery && jQuery.fn.modal) {
                jQuery(modal).modal('show');
            }
        })();
    </script>
    {{-- add/update by tanmay das 19-10-26: File Complaint popup -- chosen file name, reopen on a validation
         error, no double submit --}}
    <script>
        (function() {
            var modal = document.getElementById('complaintTenantModal');
            if (!modal) return;
            var input = document.getElementById('cp-document');
            var name = document.getElementById('cp-document-name');
            if (input && name) input.addEventListener('change', function() {
                var f = input.files && input.files[0];
                name.textContent = f ? f.name + ' (' + Math.max(1, Math.round(f.size / 1024)) + ' KB)' : 'Choose a PDF\u2026';
            });
            var form = document.getElementById('complaintTenantForm');
            var submit = document.getElementById('complaintTenantSubmit');
            if (form && submit) form.addEventListener('submit', function() {
                submit.disabled = true;
                submit.innerHTML = '<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Submitting...';
            });
            if (modal.getAttribute('data-reopen') === '1' && window.jQuery && jQuery.fn.modal) {
                jQuery(modal).modal('show');
            }
        })();
    </script>
@endpush
