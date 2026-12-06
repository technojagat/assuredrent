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
    <div class="ml-auto">
      <span class="badge {{ $statusBadgeClass }}" style="font-size:.95rem;">
        Status: {{ $status }}
      </span>
    </div>
  </div>
  @if($status === 'Rejected' && !empty($profile->admin_note))
    <div class="alert alert-danger mb-0 mx-3">
      {{ $profile->admin_note }}
    </div>
  @endif
</div>

{{-- Tabs --}}
<ul class="nav nav-tabs mb-3" role="tablist">
  <li class="nav-item">
    <a class="nav-link active" id="present-tab" data-toggle="tab" href="#present" role="tab">
      <i class="fas fa-user mr-1"></i> Present Info
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" id="references-tab" data-toggle="tab" href="#references" role="tab">
      <i class="fas fa-users mr-1"></i> References
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link" id="documents-tab" data-toggle="tab" href="#documents" role="tab">
      <i class="fas fa-file-alt mr-1"></i> Documents
    </a>
  </li>
</ul>

<div class="tab-content">

  {{-- TAB 1: PRESENT INFO (unchanged) --}}
  <div class="tab-pane fade show active" id="present" role="tabpanel" aria-labelledby="present-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-home mr-2"></i>Present Information</h5>
        @if($status !== "Approved")
          <a href="{{ route('tenant.app.step1') }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i> Edit</a>
        @endif
      </div>
      <div class="card-body">
        @if($profile)
          <div class="row">
            <div class="col-md-6 mb-3">
              <h6 class="text-muted mb-2">Living Address</h6>
              <div class="table-responsive">
                <table class="table table-kv mb-0">
                  <tbody>
                    <tr><th>House/Apt</th><td>{{ $profile->living_house_no ?: '—' }}</td></tr>
                    <tr><th>Street</th><td>{{ $profile->living_street ?: '—' }}</td></tr>
                    <tr><th>Postal</th><td>{{ $profile->living_postal_code ?: '—' }}</td></tr>
                    <tr><th>Country</th><td>{{ $profile->livingCountry->name ?? '—' }}</td></tr>
                    <tr><th>Province</th><td>{{ $profile->livingProvince->name ?? '—' }}</td></tr>
                    <tr><th>City</th><td>{{ $profile->livingCity->name ?? '—' }}</td></tr>
                    <tr><th>Living From</th><td>{{ optional($profile->living_from)->format('d M Y') ?: '—' }}</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div class="col-md-6 mb-3">
              <h6 class="text-muted mb-2">Current Landlord</h6>
              <div class="table-responsive">
                <table class="table table-kv mb-0">
                  <tbody>
                    <tr><th>Name</th><td>{{ $profile->current_landlord_name ?: '—' }}</td></tr>
                    <tr><th>House/Apt</th><td>{{ $profile->current_landlord_house_no ?: '—' }}</td></tr>
                    <tr><th>Street</th><td>{{ $profile->current_landlord_street ?: '—' }}</td></tr>
                    <tr><th>Postal</th><td>{{ $profile->current_landlord_postal_code ?: '—' }}</td></tr>
                    <tr><th>Country</th><td>{{ $profile->currentLandlordCountry->name ?? '—' }}</td></tr>
                    <tr><th>Province</th><td>{{ $profile->currentLandlordProvince->name ?? '—' }}</td></tr>
                    <tr><th>City</th><td>{{ $profile->currentLandlordCity->name ?? '—' }}</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        @else
          <p class="text-muted mb-0">No present information provided yet.</p>
        @endif
      </div>
    </div>
  </div>

  {{-- TAB 2: REFERENCES (unchanged) --}}
  <div class="tab-pane fade" id="references" role="tabpanel" aria-labelledby="references-tab">
    <div class="card form-card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-user-friends mr-2"></i>References</h5>
        @if($status !== "Approved")
          <a href="{{ route('tenant.app.step2') }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i> Edit</a>
        @endif
      </div>
      <div class="card-body">
        @if($references->count())
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
              <thead>
                <tr>
                  <th>Sl. No.</th>
                  <th>Name</th>
                  <th>Relation</th>
                  <th>Years</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Address</th>
                  <th>File</th>
                </tr>
              </thead>
              <tbody>
                @foreach($references as $index => $ref)
                  <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="font-weight-bold">{{ $ref->name }}</td>
                    <td><span class="badge badge-light">{{ $ref->relation }}</span></td>
                    <td>{{ $ref->years_known }}</td>
                    <td>{{ $ref->email ?: '—' }}</td>
                    <td>{{ $ref->phone ?: '—' }}</td>
                    <td style="min-width:260px">{{ $ref->address ?: '—' }}</td>
                    <td>
                      @if($ref->reference_file)
                        <a href="{{ Storage::disk('public')->url($ref->reference_file) }}" target="_blank">View</a>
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
          <p class="text-muted mb-0">No references added yet.</p>
        @endif
      </div>
    </div>
  </div>

  {{-- TAB 3: DOCUMENTS (updated to landlord tile style) --}}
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
                    $url       = $d->url ?? null;
                    $updated   = optional($d->uploaded_at)->format('d M Y') ?: '—';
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
                        @if($url)
                          <span class="badge badge-success">Uploaded</span>
                        @else
                          <span class="badge badge-light">Not uploaded</span>
                        @endif
                      </div>
                      <div class="flex-grow-1">
                        @if($url)
                          <div class="small text-muted mb-2">File is on record.</div>
                          <a href="{{ $url }}" target="_blank" class="btn btn-sm btn-light">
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
          <p class="text-muted mb-0">No documents uploaded yet.</p>
        @endif
      </div>
    </div>
  </div>

</div>
@endsection
