@extends('layouts.admin')
@section('title','Tenant Application Details')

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
        {{-- <small class="text-muted">Last updated: <span title="{{ $exactUpdatedAt }}">{{ $humanUpdatedAt ?? '—' }}</span></small> --}}
    </div>

    <div class="btn-group">
        <a href="{{ route('admin.tenant.applications.index') }}" class="btn btn-sm btn-light">
            <i class="fas fa-arrow-left"></i> Back
        </a>

        @if($profile->status !== 'Approved')
            <form method="POST"
                  action="{{ route('admin.tenant.applications.approve',$profile) }}"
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
</div>

  @if($status === 'Rejected' && filled($profile->admin_note))
    <div class="alert alert-danger mb-0 mx-3">
      <strong>Admin Note:</strong> {{ $profile->admin_note }}
    </div>
  @endif
</div>

{{-- Tabs --}}
<ul class="nav nav-tabs mb-3" role="tablist">
  <li class="nav-item">
    <a class="nav-link active" id="profile-tab" data-toggle="tab" href="#profile" role="tab">
      <i class="fas fa-user mr-1"></i> Profile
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
</ul>

<div class="tab-content">

  {{-- PROFILE --}}
  <div class="tab-pane fade show active" id="profile" role="tabpanel" aria-labelledby="profile-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Applicant & Present Info</h5>
      </div>
      <div class="card-body">
        <div class="row">
          {{-- Applicant KV Table --}}
          <div class="col-md-6 mb-3">
            <h6 class="text-muted mb-2">Applicant</h6>
            <div class="table-responsive">
              <table class="table table-kv mb-0">
                <tbody>
                  <tr><th>Name</th><td>{{ $user->name }}</td></tr>
                  <tr><th>Tenant ID</th><td>{{ $user->tenant_id }}</td></tr>
                  <tr><th>Email</th><td>{{ $user->email }}</td></tr>
                  <tr><th>Phone</th><td>{{ $user->mobile ?? '—' }}</td></tr>
                  <tr><th>Role</th><td>{{ ucfirst($user->role ?? 'tenant') }}</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          {{-- Living Address KV --}}
          <div class="col-md-6 mb-3">
            <h6 class="text-muted mb-2">Current Living Address</h6>
            <div class="table-responsive">
              <table class="table table-kv mb-0">
                <tbody>
                  <tr><th>House/Apt</th><td>{{ $profile->living_house_no ?? '—' }}</td></tr>
                  <tr><th>Street</th><td>{{ $profile->living_street ?? '—' }}</td></tr>
                  <tr><th>Postal</th><td>{{ $profile->living_postal_code ?? '—' }}</td></tr>
                  <tr><th>Country</th><td>{{ optional($profile->livingCountry)->name ?? '—' }}</td></tr>
                  <tr><th>Province</th><td>{{ optional($profile->livingProvince)->name ?? '—' }}</td></tr>
                  <tr><th>City</th><td>{{ optional($profile->livingCity)->name ?? '—' }}</td></tr>
                  <tr><th>Living From</th><td>{{ optional($profile->living_from)->format('d M Y') ?? '—' }}</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        {{-- Landlord KV --}}
        <div class="row">
          <div class="col-md-12">
            <h6 class="text-muted mb-2">Current Landlord</h6>
          </div>
          <div class="col-md-6 mb-3">
            <div class="table-responsive">
              <table class="table table-kv mb-0">
                <tbody>
                  <tr><th>Name</th><td>{{ $profile->current_landlord_name ?? '—' }}</td></tr>
                  <tr><th>Street</th><td>{{ $profile->current_landlord_street ?? '—' }}</td></tr>
                  <tr><th>Postal</th><td>{{ $profile->current_landlord_postal_code ?? '—' }}</td></tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class="col-md-6 mb-3">
            <div class="table-responsive">
              <table class="table table-kv mb-0">
                <tbody>
                  <tr><th>Country</th><td>{{ optional($profile->currentLandlordCountry)->name ?? '—' }}</td></tr>
                  <tr><th>Province</th><td>{{ optional($profile->currentLandlordProvince)->name ?? '—' }}</td></tr>
                  <tr><th>City</th><td>{{ optional($profile->currentLandlordCity)->name ?? '—' }}</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>

  {{-- REFERENCES --}}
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
                    <td><span class="badge badge-light">{{ $ref->relation ?? $ref->relationship ?? '—' }}</span></td>
                    <td>{{ $ref->years_known ?? '—' }}</td>
                    <td>
                      @if($ref->phone) <div>{{ $ref->phone }}</div> @endif
                      @if($ref->email) <div class="text-muted small">{{ $ref->email }}</div> @endif
                    </td>
                    <td style="min-width:260px">{{ $ref->address ?? '—' }}</td>
                    <td>
                      @if(!empty($ref->reference_file))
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

  {{-- DOCUMENTS (restyled to landlord tile view with your 3 rules) --}}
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
              default           => str_replace('_',' ',$c),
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
                    $fileUrl  = $d->url ?? ($d->file_path ? asset('storage/'.$d->file_path) : null);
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
                            <span class="text-muted"></span>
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
                          <div class="text-muted">—</div>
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

</div>

{{-- Reject Modal --}}
<div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" action="{{ route('admin.tenant.applications.reject',$profile) }}" class="modal-content">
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
