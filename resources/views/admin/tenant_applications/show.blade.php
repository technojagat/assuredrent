@extends('layouts.admin')
@section('title', 'Tenant Application Details')

@push('styles')
<style>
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
  .table-kv th {
    width: 40%;
    background-color: #f8f9fa;
    font-weight: 600;
  }
  .badge-dark {
    background-color: #343a40;
    color: #fff;
  }
  /* add/update by tanmay das 04-12-26: KYC Details tab red until KYC is approved (same as the landlord page) */
  .nav-tabs .nav-link.tab-alert,
  .nav-tabs .nav-link.tab-alert i { color: #c62828 !important; }
  body.role-admin .content-wrapper .nav-tabs .nav-link.tab-alert.active { border-color: #c62828 !important; }
</style>
@endpush

@section('content')
@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

@php
  $user   = $profile->user;
  $status = $profile->status ?? 'Pending';

  $statusBadgeClass = [
    'Pending'  => 'badge-warning',
    'Approved' => 'badge-success',
    'Rejected' => 'badge-danger',
    'Review'   => 'badge-info',
  ][$status] ?? 'badge-secondary';

  // add/update by tanmay das 04-12-26: KYC badge in the header; the KYC tab stays red until KYC is approved
  [$kycLabel, $kycBadge] = \App\Models\TenantKycVerification::statusBadge($kyc->status ?? null);
  $kycDone = $kyc && $kyc->isApproved();

  $exactUpdatedAt = optional($profile->updated_at)->format('d M Y');
  $humanUpdatedAt = optional($profile->updated_at)->diffForHumans();
@endphp

{{-- Header / Actions --}}
<div class="mb-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
      <h4 class="mb-1">
        <i class="fas fa-info-circle text-primary mr-1"></i> Application
        @if($profile->user->tenant_id)
          <span class="badge badge-dark mr-2" style="font-size: 0.9rem;">
            <i class="fas fa-hashtag"></i>{{ $profile->user->tenant_id }}
          </span>
        @endif
      </h4>
    </div>

    <div class="btn-group">
      <a href="{{ route('admin.tenant.applications.index') }}" class="btn btn-sm btn-light">
        <i class="fas fa-arrow-left"></i> Back
      </a>

      @if($profile->status !== 'Approved')
        <form method="POST"
              action="{{ route('admin.tenant.applications.approve', $profile) }}"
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
    {{-- add/update by tanmay das 04-12-26 --}}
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

{{-- Tabs --}}
<ul class="nav nav-tabs mb-3" role="tablist">
  <li class="nav-item">
    <a class="nav-link active" id="profile-tab" data-toggle="tab" href="#profile" role="tab">
      <i class="fas fa-user mr-1"></i> Personal Info
    </a>
  </li>
  {{-- add/update by tanmay das 07-10-26: "Previous Landlord" tab -- the landlord from step 1, only when the tenant answered Yes to "Do you currently live in a rented property?" --}}
  @if($profile?->rentedPropertyAnswer() === '1')
  <li class="nav-item">
    <a class="nav-link" id="previous-landlord-tab" data-toggle="tab" href="#previous-landlord" role="tab">
      <i class="fas fa-user-tie mr-1"></i> Previous Landlord
    </a>
  </li>
  @endif
  {{-- add/update by tanmay das 16-09-26 --}}
  <li class="nav-item">
    <a class="nav-link" id="screening-tab" data-toggle="tab" href="#screening" role="tab">
      <i class="fas fa-clipboard-check mr-1"></i> Screening
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" id="references-tab" data-toggle="tab" href="#references" role="tab">
      <i class="fas fa-user-friends mr-1"></i> References
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" id="documents-tab" data-toggle="tab" href="#documents" role="tab">
      <i class="fas fa-folder-open mr-1"></i> Documents
    </a>
  </li>
  {{-- add/update by tanmay das 25-09-26 --}}
  <li class="nav-item">
    <a class="nav-link" id="credit-score-tab" data-toggle="tab" href="#credit-score" role="tab">
      <i class="fas fa-tachometer-alt mr-1"></i> Credit Score
    </a>
  </li>
  {{-- add/update by tanmay das 04-12-26: KYC Details tab, same as the admin landlord profile page --}}
  <li class="nav-item">
    <a class="nav-link {{ $kycDone ? '' : 'tab-alert' }}" id="kyc-tab" data-toggle="tab" href="#kyc" role="tab">
      <i class="fas fa-id-card mr-1"></i> KYC Details
      @unless($kycDone)<span class="sr-only"> (KYC not complete)</span>@endunless
    </a>
  </li>
</ul>

<div class="tab-content">

  {{-- PROFILE TAB - add/update by tanmay das 16-09-26: shared partials, same details the tenant sees --}}
  <div class="tab-pane fade show active" id="profile" role="tabpanel" aria-labelledby="profile-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Personal Information</h5>
      </div>
      <div class="card-body">
        @include('partials.tenant-profile.personal-info', [
          'user' => $user,
          'profile' => $profile,
          'showReferenceRequest' => true,
          'trackRecord' => $trackRecord, // add/update by tanmay das 22-10-26
        ])
      </div>
    </div>
  </div>

  @if($profile?->rentedPropertyAnswer() === '1')
  <div class="tab-pane fade" id="previous-landlord" role="tabpanel" aria-labelledby="previous-landlord-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Previous Landlord</h5>
      </div>
      <div class="card-body">
        @include('partials.tenant-profile.previous-landlord', ['profile' => $profile, 'showReferenceRequest' => true, 'showReferenceAnswers' => true])
      </div>
    </div>
  </div>
  @endif

  {{-- SCREENING TAB --}}
  <div class="tab-pane fade" id="screening" role="tabpanel" aria-labelledby="screening-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Screening</h5>
      </div>
      <div class="card-body">
        @include('partials.tenant-profile.screening', ['profile' => $profile, 'vehicles' => $vehicles])
      </div>
    </div>
  </div>

  {{-- REFERENCES TAB --}}
  <div class="tab-pane fade" id="references" role="tabpanel" aria-labelledby="references-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">References</h5>
      </div>
      <div class="card-body">
        @php $refs = $user->tenantReferences ?? collect(); @endphp
        @if($refs->count())
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Relation</th>
                  <th>Years</th>
                  <th>Contact</th>
                  <th>Address</th>
                  <th>File</th>
                </tr>
              </thead>
              <tbody>
                @foreach($refs as $ref)
                  <tr>
                    <td class="font-weight-bold">{{ $ref->name }}</td>
                    <td><span class="badge badge-light">{{ $ref->relation_name ?? '—' }}</span></td>
                    <td>{{ $ref->years_known ?? '—' }}</td>
                    <td>
                      @if($ref->phone) <div>{{ $ref->phone }}</div> @endif
                      @if($ref->email) <div class="text-muted small">{{ $ref->email }}</div> @endif
                    </td>
                    <td style="min-width:260px">{{ $ref->address ?? '—' }}</td>
                    <td>
                      @if (\App\Support\StoredFile::exists($ref->reference_file))
                        <a href="{{ asset('public/'.$ref->reference_file) }}" target="_blank">View</a>
                      @else
                        <span class="text-muted">—</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <p class="text-muted mb-0">No references uploaded.</p>
        @endif
      </div>
    </div>
  </div>

  {{-- DOCUMENTS TAB --}}
  <div class="tab-pane fade" id="documents" role="tabpanel" aria-labelledby="documents-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Documents</h5>
      </div>
      <div class="card-body">
        @php
          $docs = $user->tenantDocuments ?? collect();
          $byCategory = $docs->groupBy('category');
          $label = function($c){
            return match($c){
              'ID_PROOF'        => 'ID Proofs',
              'PAY_SLIP'        => 'Pay Slips (Latest 3)',
              'CREDIT_REPORT'   => 'Latest Credit Report',
              'BANK_STATEMENT'  => 'Bank Statements (Latest 3)',
              default           => str_replace('_', ' ', $c),
            };
          };
        @endphp

        @if($byCategory->count())
          @foreach($byCategory as $cat => $rows)
            <div class="mb-3">
              <div class="d-flex mb-2">
                <h6 class="mb-0">{{ $label($cat) }}</h6>
              </div>

              <div class="row">
                @foreach($rows->sortBy('slot') as $d)
                  @php
                    $fileUrl  = $d->file_path ? asset('public/'.$d->file_path) : null;
                    $docName  = $d->doc_name ?? null;
                    $updated  = optional($d->uploaded_at)->format('d M Y') ?? '—';
                  @endphp
                  <div class="col-md-4 mb-3">
                    <div class="upload-tile">
                      <div class="upload-tile-head">
                        <span class="title">
                          @if(!empty($docName))
                            {{ $docName }}
                          @else
                            <span class="text-muted">Document {{ $d->slot ?? '' }}</span>
                          @endif
                        </span>
                        @if($fileUrl)
                          <span class="badge badge-success">Uploaded</span>
                        @else
                          <span class="badge badge-light">Not uploaded</span>
                        @endif
                      </div>

                      <div class="flex-grow-1">
                        @if($fileUrl && $d->file_exists)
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
          <p class="text-muted mb-0">No documents uploaded.</p>
        @endif
      </div>
    </div>
  </div>

  {{-- CREDIT SCORE TAB (add/update by tanmay das 25-09-26) --}}
  <div class="tab-pane fade" id="credit-score" role="tabpanel" aria-labelledby="credit-score-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Credit Score</h5>
      </div>
      <div class="card-body">
        @include('partials.tenant-profile.credit-score', ['user' => $user, 'profile' => $profile])
      </div>
    </div>
  </div>

  {{-- KYC DETAILS TAB (add/update by tanmay das 04-12-26) --}}
  <div class="tab-pane fade" id="kyc" role="tabpanel" aria-labelledby="kyc-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">KYC Details</h5>
      </div>
      <div class="card-body">
        @include('partials.landlord-profile.kyc', ['user' => $user, 'profile' => $profile, 'kyc' => $kyc, 'roleLabel' => 'tenant'])
      </div>
    </div>
  </div>

</div>

{{-- Reject Modal --}}
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" action="{{ route('admin.tenant.applications.reject', $profile) }}" class="modal-content">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title">Reject Application</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="form-group">
          <label>Reason <span class="text-danger">*</span></label>
          <textarea name="reason" class="form-control" rows="4" required></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-dismiss="modal" type="button">Cancel</button>
        <button class="btn btn-danger" type="submit">Reject</button>
      </div>
    </form>
  </div>
</div>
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
    if (typeof Swal === 'undefined') {
      if (confirm('Approve this application?')) {
        lockBtn();
        if (form.requestSubmit) form.requestSubmit(); else form.submit();
      }
      return;
    }

    Swal.fire({
      title: 'Approve application?',
      html: 'This will mark the application as <strong>Approved</strong>.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Yes, approve',
      cancelButtonText: 'Cancel',
      reverseButtons: true,
      allowOutsideClick: false,
      allowEscapeKey: true,
      willOpen: () => unlockBtn()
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