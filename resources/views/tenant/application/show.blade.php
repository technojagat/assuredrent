{{-- resources/views/tenant/application/show.blade.php --}}
@extends('layouts.admin')
@section('title','My Application')

@push('styles')
  <style>
    .badge-primary {
      background: var(--primary);
      color: #fff;
    }
    /* Tile styling to match landlord look */
    .upload-tile {
      border: 1px solid #e9ecef;
      border-radius: .5rem;
      padding: .75rem;
      background: #fff;
      height: 100%;
      display: flex;
      flex-direction: column;
    }
    .upload-tile-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: .5rem;
    }
    .upload-tile .title {
      font-weight: 600;
    }
    /* add/update by tanmay das 16-09-26: AdminLTE's .card-header::after clearfix becomes a third flex item and pulled
       the Edit buttons towards the middle; a clearfix does nothing in a flex container, so drop it here */
    .card-header.d-flex::after {
      display: none;
    }
    /* custom-style.css stacks flex card headers into a column below 768px (".card-header.d-flex", and
       ".d-flex.align-items-center" with align-items: flex-start !important); these headers are just a title + a small
       Edit button, which fit on one row even at 375px, so keep the button at the right end, vertically centred */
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
  $status = $profile->status ?? 'Draft';
  $statusBadgeClass = [
    'Pending'  => 'badge-warning',
    'Approved' => 'badge-success',
    'Rejected' => 'badge-danger',
    'Review'   => 'badge-info',
  ][$status] ?? 'badge-secondary';
@endphp

{{-- Status Header --}}
<div class="card form-card shadow-sm mb-3">
  <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
    <div>
      <h4 class="mb-1">My Profile
        <span class="badge badge-dark" style="font-size:1rem;">
          Tenant ID: {{ auth()->user()->tenant_id }}
        </span>
      </h4>
    </div>
    {{-- add/update by tanmay das 07-10-26: KYC status beside the profile status (same source as the navbar icon:
         the latest tenant_kyc_verifications row). KYC opens once the profile is approved; tenant.kyc.start sends
         every unfinished state (in progress / under review / rejected) to its own page. --}}
    @php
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
    <div class="ml-auto profile-status-group">
      <span class="badge {{ $statusBadgeClass }}" style="font-size:.95rem;">
        Status: {{ $status }}
      </span>
      <span class="badge {{ $kycInfo[0] }} kyc-status-badge" style="font-size:.95rem;"
            @if($status !== 'Approved' && !$kycStatus) title="Identity verification (KYC) opens once your profile is approved" @endif>
        <i class="fas {{ $kycInfo[1] }} mr-1" aria-hidden="true"></i>{{ $kycInfo[2] }}
      </span>
      @if($kycInfo[3])
        <a href="{{ route('tenant.kyc.start') }}" class="btn btn-sm {{ $kycInfo[3][1] }} kyc-status-action">
          <i class="fas fa-id-card mr-1" aria-hidden="true"></i>{{ $kycInfo[3][0] }}
        </a>
      @endif
    </div>
  </div>
  @if($status === 'Rejected' && !empty($profile->admin_note))
    <div class="alert alert-danger mb-0 mx-3">
      {{ $profile->admin_note }}
    </div>
  @endif
</div>

{{-- Tabs --}}
{{-- add/update by tanmay das 16-09-26: Personal Info (personal details + addresses + rental status) and Screening use
     the shared partials/tenant-profile views, so admin and landlord see the same details --}}
<ul class="nav nav-tabs mb-3" role="tablist">
  <li class="nav-item">
    <a class="nav-link active" id="present-tab" data-toggle="tab" href="#present" role="tab" aria-controls="present" aria-selected="true">
      <i class="fas fa-user mr-1"></i> Personal Info
    </a>
  </li>
  {{-- add/update by tanmay das 07-10-26: "Previous Landlord" tab -- the landlord from step 1, only when the tenant answered Yes to "Do you currently live in a rented property?" --}}
  @if($profile?->rentedPropertyAnswer() === '1')
  <li class="nav-item">
    <a class="nav-link" id="previous-landlord-tab" data-toggle="tab" href="#previous-landlord" role="tab" aria-controls="previous-landlord" aria-selected="false">
      <i class="fas fa-user-tie mr-1"></i> Previous Landlord
    </a>
  </li>
  @endif
  <li class="nav-item">
    <a class="nav-link" id="screening-tab" data-toggle="tab" href="#screening" role="tab" aria-controls="screening" aria-selected="false">
      <i class="fas fa-clipboard-check mr-1"></i> Screening
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" id="references-tab" data-toggle="tab" href="#references" role="tab" aria-controls="references" aria-selected="false">
      <i class="fas fa-users mr-1"></i> Reference Check
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" id="documents-tab" data-toggle="tab" href="#documents" role="tab" aria-controls="documents" aria-selected="false">
      <i class="fas fa-file-alt mr-1"></i> Documents
    </a>
  </li>
  {{-- add/update by tanmay das 25-09-26: wizard step 4 --}}
  <li class="nav-item">
    <a class="nav-link" id="credit-score-tab" data-toggle="tab" href="#credit-score" role="tab" aria-controls="credit-score" aria-selected="false">
      <i class="fas fa-tachometer-alt mr-1"></i> Credit Score
    </a>
  </li>
  {{-- add/update by tanmay das 04-12-26: the tenant's own income verification (+ landlords' requests) --}}
  <li class="nav-item">
    <a class="nav-link" id="income-tab" data-toggle="tab" href="#income" role="tab" aria-controls="income" aria-selected="false">
      <i class="fas fa-money-bill-wave mr-1"></i> Income Verification
    </a>
  </li>
</ul>

<div class="tab-content">

  {{-- TAB 1: PERSONAL INFO --}}
  <div class="tab-pane fade show active" id="present" role="tabpanel" aria-labelledby="present-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-user mr-2"></i>Personal Information</h5>
        @if($status !== "Approved")
          <a href="{{ route('tenant.app.step1') }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i> Edit</a>
        @endif
      </div>
      <div class="card-body">
        @include('partials.tenant-profile.personal-info', [
          'user' => $user,
          'profile' => $profile,
          'showReferenceRequest' => true,
          'personalEditUrl' => route('profile.edit'),
        ])
      </div>
    </div>
  </div>

  @if($profile?->rentedPropertyAnswer() === '1')
  <div class="tab-pane fade" id="previous-landlord" role="tabpanel" aria-labelledby="previous-landlord-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-user-tie mr-2"></i>Previous Landlord</h5>
        @if($status !== "Approved")
          <a href="{{ route('tenant.app.step1') }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i> Edit</a>
        @endif
      </div>
      <div class="card-body">
        @include('partials.tenant-profile.previous-landlord', ['profile' => $profile, 'showReferenceRequest' => true])
      </div>
    </div>
  </div>
  @endif

  {{-- TAB: SCREENING (step 1, second tab) --}}
  <div class="tab-pane fade" id="screening" role="tabpanel" aria-labelledby="screening-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-clipboard-check mr-2"></i>Screening</h5>
        @if($status !== "Approved")
          <a href="{{ route('tenant.app.step1') }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i> Edit</a>
        @endif
      </div>
      <div class="card-body">
        @include('partials.tenant-profile.screening', ['profile' => $profile, 'vehicles' => $vehicles])
      </div>
    </div>
  </div>

  {{-- TAB 2: REFERENCES --}}
  <div class="tab-pane fade" id="references" role="tabpanel" aria-labelledby="references-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-user-friends mr-2"></i>References</h5>
        @if($status !== "Approved")
          <a href="{{ route('tenant.app.step2') }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i> Edit</a>
        @endif
      </div>
      <div class="card-body">
        {{-- add/update by tanmay das 28-09-26: moved to a shared partial so the landlord sees the same table --}}
        @include('partials.tenant-profile.references', ['references' => $references])
      </div>
    </div>
  </div>

  {{-- TAB 3: DOCUMENTS --}}
  <div class="tab-pane fade" id="documents" role="tabpanel" aria-labelledby="documents-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i>Basic Documents</h5>
        @if($status !== "Approved")
          <a href="{{ route('tenant.app.step3') }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i> Edit</a>
        @endif
      </div>
      <div class="card-body">
        @php
          $grouped = isset($documents) ? $documents->groupBy('category') : collect();
          $catLabel = function($c){
            return match($c) {
              'ID_PROOF'       => 'ID Proofs',
              'PAY_SLIP'       => 'Pay Slips (Latest 3)',
              'CREDIT_REPORT'  => 'Latest Credit Report',
              'BANK_STATEMENT' => 'Bank Statements (Latest 3)',
              default          => $c,
            };
          };
        @endphp

        {{-- add/update by tanmay das 17-08-26: was a grid of upload tiles; now a table matching
             the Reference Check tab above (same table-responsive + table-striped table-hover
             align-middle classes and the same "Sl. No." / plain "View" link conventions).
             Categories stay grouped in their existing order and are named in their own column
             instead of a heading above each grid.

             Previous tile-grid markup, kept for reference:

        @if(($grouped->count() ?? 0) > 0)
          @foreach($grouped as $cat => $rows)
            <div class="mb-3">
              <div class="d-flex align-items-center mb-2">
                <h6 class="mb-0">{{ $catLabel($cat) }}</h6>
              </div>

              <div class="row">
                @foreach($rows->sortBy('slot') as $d)
                  @php
                    $docName   = $d->doc_name ?? null;
                    $filePath  = $d->file_path ?? null;
                    $fileUrl   = $filePath ? asset('public/'.$filePath) : null;
                    $updated   = optional($d->uploaded_at)->format('d M Y') ?: '—';
                  @endphp
                  <div class="col-md-4 mb-3">
                    <div class="upload-tile">
                      <div class="upload-tile-head">
                        <span class="title">
                          @if(!empty($docName))
                            {{ $docName }}
                          @else
                            <span class="text-muted">Document {{ $d->slot }}</span>
                          @endif
                        </span>
                        @if($fileUrl)
                          <span class="badge badge-success">Uploaded</span>
                        @else
                          <span class="badge badge-light">Not uploaded</span>
                        @endif
                      </div>
                      <div class="flex-grow-1">
                        @if($fileUrl)
                          <div class="small text-muted mb-2">File is on record.</div>
                          <a href="{{ $fileUrl }}" target="_blank" class="btn btn-sm btn-light">
                            <i class="fas fa-external-link-alt mr-1"></i> View File
                          </a>
                        @else
                          <div class="text-muted">No file uploaded</div>
                        @endif
                      </div>
                      <div class="small text-muted mt-2">Last Updated: {{ $updated }}</div>
                    </div>
                  </div>
                @endforeach
              </div>
            </div>
          @endforeach
        @else
          <p class="text-muted mb-0">No documents uploaded yet.</p>
        @endif
        --}}
        {{-- add/update by tanmay das 28-09-26: moved to a shared partial so the landlord sees the same table --}}
        @include('partials.tenant-profile.documents', ['documents' => $documents])
      </div>
    </div>
  </div>

  {{-- TAB 4: CREDIT SCORE (add/update by tanmay das 25-09-26) --}}
  <div class="tab-pane fade" id="credit-score" role="tabpanel" aria-labelledby="credit-score-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-tachometer-alt mr-2"></i>Credit Score</h5>
        @if($status !== "Approved")
          <a href="{{ route('tenant.app.step4') }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i> Edit</a>
        @endif
      </div>
      <div class="card-body">
        @include('partials.tenant-profile.credit-score', ['user' => $user, 'profile' => $profile])
      </div>
    </div>
  </div>

  {{-- TAB: INCOME VERIFICATION (add/update by tanmay das 04-12-26) --}}
  @php
    $ivTz = $user->display_timezone ?: config('app.timezone');
    $ivTime = fn ($at) => $at ? $at->copy()->setTimezone($ivTz)->format('d M Y, g:i A T') : '—';
    $ivStatus = fn ($st) => match ($st) {
      'email_sent'  => ['Link sent', 'badge-warning'],
      'in_progress' => ['In progress', 'badge-info'],
      'verified'    => ['Verified', 'badge-success'],
      'failed'      => ['Not completed', 'badge-danger'],
      'expired'     => ['Expired', 'badge-secondary'],
      'cancelled'   => ['Cancelled', 'badge-secondary'],
      default       => ['Pending', 'badge-secondary'],
    };
    $ivNeedsConsent = $ivAckItems->isNotEmpty();
  @endphp
  <div class="tab-pane fade" id="income" role="tabpanel" aria-labelledby="income-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-money-bill-wave mr-2"></i>Income Verification</h5>
        @unless($ivOpenSelf)
          @if($ivNeedsConsent)
            <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#tenantIvAckModal">
              <i class="fas fa-university mr-1" aria-hidden="true"></i> {{ $ivLatestSelf && $ivLatestSelf->status === 'verified' ? 'Verify Again' : 'Verify My Income' }}
            </button>
          @else
            <button type="submit" form="tenantIvForm" class="btn btn-sm btn-primary js-tenant-iv-submit">
              <i class="fas fa-university mr-1" aria-hidden="true"></i> {{ $ivLatestSelf && $ivLatestSelf->status === 'verified' ? 'Verify Again' : 'Verify My Income' }}
            </button>
          @endif
        @endunless
      </div>
      <div class="card-body">
        <p class="text-muted mb-3">
          Verify your income securely through our banking partner <strong>Inverite</strong>. You sign in to your bank on
          Inverite's own page &mdash; {{ config('app.name') }} never sees your bank password. The secure link is emailed to
          you and is valid for 7 days, and the result is saved on your profile.
        </p>

        @if($ivOpenSelf)
          <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between mb-3" role="status">
            <div class="mr-3 mb-2 mb-md-0">
              <strong>Your income verification is {{ $ivOpenSelf->status === 'in_progress' ? 'in progress' : 'waiting for you' }}.</strong><br>
              <small>Started {{ $ivTime($ivOpenSelf->email_sent_at ?: $ivOpenSelf->created_at) }} &middot; link valid until {{ $ivTime($ivOpenSelf->expires_at) }}.
                The same link was emailed to {{ $user->email }}.</small>
            </div>
            <a href="{{ $ivOpenSelf->tenantStartUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success">
              <i class="fas fa-external-link-alt mr-1" aria-hidden="true"></i> {{ $ivOpenSelf->status === 'in_progress' ? 'Continue Verification' : 'Verify My Income Now' }}
            </a>
          </div>
        @elseif($ivLatestSelf && $ivLatestSelf->status === 'verified')
          <div class="alert alert-success mb-3" role="status">
            <i class="fas fa-check-circle mr-1" aria-hidden="true"></i>
            <strong>Your income is verified.</strong> Verified on {{ $ivTime($ivLatestSelf->verified_at) }}.
          </div>
        @elseif($ivLatestSelf)
          <div class="alert alert-secondary mb-3" role="status">
            Your last income verification was <strong>{{ strtolower($ivStatus($ivLatestSelf->status)[0]) }}</strong>
            ({{ $ivTime($ivLatestSelf->updated_at) }}). You can start a new one with the button above.
          </div>
        @else
          <p class="mb-3">You have not verified your income yet. Click <strong>Verify My Income</strong> to start.</p>
        @endif

        @if($ivRequests->isNotEmpty())
          <h6 class="font-weight-bold mt-2">All income verification requests</h6>
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th>Sl. No.</th>
                  <th>Requested By</th>
                  <th>For</th>
                  <th>Sent On</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @foreach($ivRequests as $req)
                  @php [$stLabel, $stBadge] = $ivStatus($req->status); @endphp
                  <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $req->isSelfRequested() ? 'You' : (optional($req->landlord)->name ?: 'Landlord') }}</td>
                    <td>
                      @if($req->isSelfRequested())
                        Your profile<br><small class="text-muted">{{ $req->reference_id }}</small>
                      @else
                        <span class="property-name">{{ optional($req->property)->property_title ?: 'Property' }}</span>
                        @if(optional($req->application)->application_id)
                          <br><small class="application-no">{{ $req->application->application_id }}</small>
                        @endif
                      @endif
                    </td>
                    <td class="text-nowrap">{{ $ivTime($req->email_sent_at ?: $req->created_at) }}</td>
                    <td>
                      <span class="badge {{ $stBadge }}">{{ $stLabel }}</span>
                      @if($req->status === 'verified' && $req->verified_at)
                        <br><small class="text-muted">{{ $ivTime($req->verified_at) }}</small>
                      @endif
                    </td>
                    <td>
                      @if($req->isOpenForTenant())
                        <a href="{{ $req->tenantStartUrl() }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success">
                          <i class="fas fa-external-link-alt mr-1" aria-hidden="true"></i> Open
                        </a>
                      @else
                        &mdash;
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>
  </div>

</div>

{{-- add/update by tanmay das 04-12-26: Income Verification tab -- start form + consent popup (same partial as the
     landlord's request; tenant.income-verification.store re-validates the ticks) --}}
@unless($ivOpenSelf)
  <form id="tenantIvForm" method="POST" action="{{ route('tenant.income-verification.store') }}" class="d-none">
    @csrf
  </form>
  @if($ivNeedsConsent)
    @include('partials.required-documents-modal', [
      'requiredDocuments' => $ivAckItems,
      'formId' => 'tenantIvForm',
      'modalId' => 'tenantIvAckModal',
      'title' => 'Accept Terms & Conditions',
      'introText' => 'Please read and accept the following before you start your income verification.',
      'dismissible' => true,
      'googleStyle' => true,
    ])
  @endif
  <script>
    (function () {
      var form = document.getElementById('tenantIvForm');
      var accept = document.getElementById('tenantIvAckModalAcceptBtn');
      if (accept && form) accept.addEventListener('click', function () { accept.disabled = true; form.submit(); });
      document.querySelectorAll('.js-tenant-iv-submit').forEach(function (b) {
        b.addEventListener('click', function () { setTimeout(function () { b.disabled = true; }, 0); });
      });
    })();
  </script>
@endunless
{{-- add/update by tanmay das 24-10-26: in-page viewer for the Documents / Reference Check View buttons --}}
@include('partials.document-preview')
@endsection

{{-- add/update by tanmay das 09-10-26: confirmation popup after the profile is submitted (step 4) --}}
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
