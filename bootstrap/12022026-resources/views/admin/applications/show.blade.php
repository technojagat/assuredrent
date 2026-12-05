@extends('layouts.admin')
@section('title','Tenant Application (Admin)')

@section('content')
<div class="container">

  <div class="card form-card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <h4 class="mb-1">
          Application <span class="badge badge-dark mr-2">
            <i class="fas fa-hashtag"></i> {{ $application->application_id }}</span>
          <span class="badge
            {{ $application->status === 'Approved' ? 'badge-success'
              : ($application->status === 'Rejected' ? 'badge-danger'
              : 'badge-warning') }}">
            {{ ucfirst($application->status) }}
          </span>
        </h4>
        <div class="text-muted small">
          <strong>Property:</strong> {{ optional($application->property)->property_title ?? '—' }} ·
          <strong>Tenant:</strong> {{ optional($application->tenant)->name ?? '—' }}
        </div>
      </div>

      {{-- Admin back --}}
      <div class="ml-auto">
        <a href="{{ route('admin.properties.applications.index', $application->property_id) }}"
           class="btn btn-sm btn-light">
          <i class="fas fa-arrow-left mr-1"></i> Back to Applications
        </a>
      </div>
    </div>
  </div>

  @php
    // Recompute here in case view used standalone
    $isRejected = isset($isRejected) ? $isRejected : (strtolower((string)$application->status) === 'rejected');
    $bothApproved = isset($bothApproved) ? $bothApproved :
        ($application->agreement_id && $application->final_move_on_date && $application->tenant_accepted_at);

    $files = [
      'ID Proof 1' => $application->id_proof_1,
      'ID Proof 2' => $application->id_proof_2,
      'OREA 410'   => $application->orea_410_form,
      'OREA 400'   => $application->orea_400_form,
      'Pay Slip 1' => $application->pay_slip_1,
      'Pay Slip 2' => $application->pay_slip_2,
      'Pay Slip 3' => $application->pay_slip_3,
      'Credit Report' => $application->credit_report,
      'Bank Statement 1' => $application->bank_statement_1,
      'Bank Statement 2' => $application->bank_statement_2,
      'Bank Statement 3' => $application->bank_statement_3,
    ];
    $provided = collect($files)->filter()->count();

    $tab = request('tab', 'documents') ?: '';
  @endphp

  {{-- Tabs (Admin read-only; keep same sections) --}}
  <ul class="nav nav-tabs mb-3" id="adminAppTabs" role="tablist">
    <!-- <li class="nav-item">
      <a class="nav-link {{ in_array($tab, ['', 'overview']) ? 'active' : '' }}" data-toggle="tab" href="#overview" role="tab">
        <i class="fas fa-info-circle mr-1"></i> Overview
      </a>
    </li> -->

    <li class="nav-item">
      <a class="nav-link {{ $tab==='documents' ? 'active' : '' }}" data-toggle="tab" href="#documents" role="tab">
        <i class="fas fa-folder-open mr-1"></i> Documents
        <!-- <span class="badge badge-light ml-1">{{ $provided }}/{{ count($files) }}</span> -->
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link {{ $tab==='communication' ? 'active' : '' }}" data-toggle="tab" href="#communication" role="tab">
        <i class="fas fa-comments mr-1"></i> Communication
        <!-- <span class="badge badge-light ml-1">{{ $tenantSent ?? 0 }} / {{ $landlordSent ?? 0 }}</span> -->
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link {{ $tab==='agreement' ? 'active' : '' }}" data-toggle="tab" href="#agreement" role="tab">
        <i class="fas fa-file-signature mr-1"></i> Agreement
      </a>
    </li>
    
    
    <li class="nav-item">
      <a class="nav-link {{ $tab==='prerequisites' ? 'active' : '' }}" data-toggle="tab" href="#prerequisites" role="tab">
        <i class="fas fa-clipboard-check mr-1"></i> Prerequisites
      </a>
    </li>
  </ul>

  <div class="tab-content" id="adminAppTabsContent">

    {{-- OVERVIEW (read-only) --}}
<!--     <div class="tab-pane fade {{ in_array($tab, ['', 'overview']) ? 'show active' : '' }}" id="overview" role="tabpanel">
      <div class="row">
        <div class="col-md-6 mb-3">
          <div class="card h-100">
            <div class="card-header d-flex align-items-center">
              <i class="fas fa-file-signature mr-2"></i> Agreement Details
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-kv mb-0">
                  <tbody>
                    <tr><th>Agreement #</th><td>{{ $application->agreement_id ?? '— not generated —' }}</td></tr>
                    <tr><th>Final Move-in</th><td>{{ optional($application->final_move_on_date)->format('d M Y') ?? '—' }}</td></tr>
                    <tr><th>Agreement Date</th><td>{{ optional($application->agreement_date)->format('d M Y') ?? '—' }}</td></tr>
                    <tr><th>Landlord Verified</th><td>{{ optional($application->landlord_verified_at)->format('d M Y') ?? '—' }}</td></tr>
                    <tr>
                      <th>Tenant Accepted</th>
                      <td>
                        @if($application->tenant_accepted_at)
                          <span class="badge badge-success">Yes ({{ \Carbon\Carbon::parse($application->tenant_accepted_at)->format('d M Y') }})</span>
                        @else
                          <span class="badge badge-warning">Pending</span>
                        @endif
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div class="my-3 small text-muted">
                <strong>Requested Move-in:</strong> {{ optional($application->requested_move_in)->format('d M Y') ?? '—' }}<br>
                <strong>Remarks:</strong> {{ $application->remarks ?: '—' }}
              </div>

              {{-- No admin action buttons here --}}
            </div>
          </div>
        </div>

        <div class="col-md-6 mb-3">
          <div class="card h-100">
            <div class="card-header d-flex align-items-center">
              <i class="fas fa-envelope-open-text mr-2"></i> Status
            </div>
            <div class="card-body">
              @if($isRejected)
                <div class="alert alert-secondary mb-0">
                  This application has been <strong>Rejected</strong>.
                </div>
              @elseif($bothApproved)
                <div class="alert alert-info mb-0">
                  Tenant accepted on {{ optional($application->tenant_accepted_at)->format('d M Y') }}.
                </div>
              @else
                <div class="alert alert-light border mb-0">
                  Awaiting finalization between landlord and tenant.
                </div>
              @endif
            </div>
          </div>
        </div>
      </div>
    </div> -->

    {{-- DOCUMENTS --}}
    <div class="tab-pane fade {{ $tab==='documents' ? 'show active' : '' }}" id="documents" role="tabpanel">
      @php
        $files = [
          'ID Proof 1' => $application->id_proof_1,
          'ID Proof 2' => $application->id_proof_2,
          'OREA 410'   => $application->orea_410_form,
          'OREA 400'   => $application->orea_400_form,
          'Pay Slip 1' => $application->pay_slip_1,
          'Pay Slip 2' => $application->pay_slip_2,
          'Pay Slip 3' => $application->pay_slip_3,
          'Credit Report' => $application->credit_report,
          'Bank Statement 1' => $application->bank_statement_1,
          'Bank Statement 2' => $application->bank_statement_2,
          'Bank Statement 3' => $application->bank_statement_3,
        ];
      @endphp

      <div class="card form-card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i> Submitted Documents</h5>
          <small class="text-muted">{{ collect($files)->filter()->count() }}/{{ count($files) }} provided</small>
        </div>
        <div class="card-body">
          <div class="row">
            @foreach($files as $label => $path)
              <div class="col-md-4 mb-3">
                <div class="upload-tile h-100 d-flex flex-column">
                  <div class="upload-tile-head">
                    <span class="title">{{ $label }}</span>
                    @if($path)
                      <span class="badge badge-success">Provided</span>
                    @else
                      <span class="badge badge-light">Not provided</span>
                    @endif
                  </div>
                  <div class="flex-grow-1">
                    @if($path)
                      <div class="small text-muted mb-2">File is on record.</div>
                      <a href="{{ asset('public/'.$path) }}" target="_blank" class="btn btn-sm btn-light">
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
      </div>
    </div>

    {{-- COMMUNICATION (read-only timeline) --}}
    <div class="tab-pane fade {{ $tab==='communication' ? 'show active' : '' }}" id="communication" role="tabpanel">
      <div class="card form-card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="fas fa-comments mr-2"></i> Communication Log</h5>
          <small class="text-muted">Tenant sent: {{ $tenantSent }} · Landlord sent: {{ $landlordSent }}</small>
        </div>
        <div class="card-body">
          <div class="timeline">
            @forelse($application->communications as $msg)
              <div class="timeline-item">
                <div class="timeline-dot {{ $msg->sender_role === 'landlord' ? 'bg-success' : 'bg-primary' }}"></div>
                <div class="timeline-content">
                  <div class="d-flex justify-content-between align-items-center">
                    <div class="font-weight-bold text-capitalize">{{ $msg->sender_role }}</div>
                    <div class="small text-muted">{{ optional($msg->created_at)->format('d M Y') }}</div>
                  </div>
                  <div class="mt-1">{{ $msg->remarks }}</div>
                  @if($msg->final_move_on_date || $msg->agreement_date || $msg->proposed_move_in)
                    <ul class="mb-0 small mt-2 text-muted">
                      @if($msg->final_move_on_date)
                        <li><strong>Final Move-in:</strong> {{ \Carbon\Carbon::parse($msg->final_move_on_date)->format('d M Y') }}</li>
                      @endif
                      @if($msg->agreement_date)
                        <li><strong>Agreement Date:</strong> {{ \Carbon\Carbon::parse($msg->agreement_date)->format('d M Y') }}</li>
                      @endif
                      @if($msg->proposed_move_in)
                        <li><strong>Requested Different Move-in:</strong> {{ \Carbon\Carbon::parse($msg->proposed_move_in)->format('d M Y') }}</li>
                      @endif
                    </ul>
                  @endif
                </div>
              </div>
            @empty
              <div class="text-muted">No messages yet.</div>
            @endforelse
          </div>
          {{-- No composer in Admin read-only view --}}
        </div>
      </div>
    </div>

    {{-- AGREEMENT --}}
    <div class="tab-pane fade {{ $tab==='agreement' ? 'show active' : '' }}" id="agreement" role="tabpanel">
      <div class="card form-card">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-file-contract mr-2"></i> Agreement</h5></div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-kv mb-0">
              <tbody>
                <tr><th>Agreement #</th><td>{{ $application->agreement_id ?? '— not generated —' }}</td></tr>
                <tr><th>Final Move-in</th><td>{{ optional($application->final_move_on_date)->format('d M Y') ?? '—' }}</td></tr>
                <tr><th>Agreement Date</th><td>{{ optional($application->agreement_date)->format('d M Y') ?? '—' }}</td></tr>
                <tr><th>Landlord Verified</th><td>{{ optional($application->landlord_verified_at)->format('d M Y') ?? '—' }}</td></tr>
                <tr>
                  <th>Tenant Accepted</th>
                  <td>
                    @if($application->tenant_accepted_at)
                      <span class="badge badge-success">Yes ({{ \Carbon\Carbon::parse($application->tenant_accepted_at)->format('d M Y') }})</span>
                    @else
                      <span class="badge badge-warning">Pending</span>
                    @endif
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          @if($application->agreement_id && !$application->tenant_accepted_at && !$isRejected)
            <hr>
            <div class="alert alert-light border mb-0">
              Waiting for tenant to accept the agreement.
            </div>
          @elseif($bothApproved)
            <hr>
            <div class="alert alert-success mb-0">
              <i class="fas fa-check-circle mr-1"></i> Agreement accepted.
            </div>
          @elseif($isRejected)
            <hr>
            <div class="alert alert-secondary mb-0">
              Application rejected.
            </div>
          @endif
        </div>
      </div>
    </div>
    

    {{-- PREREQUISITES (read-only) --}}
    <div class="tab-pane fade {{ $tab==='prerequisites' ? 'show active' : '' }}" id="prerequisites" role="tabpanel">
      <div class="card h-100">
        <div class="card-header d-flex align-items-center">
          <i class="fas fa-clipboard-check mr-2"></i> Prerequisites (before move-in)
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-kv mb-0">
              <tbody>
                <tr>
                  <th>Legal Agreement</th>
                  <td>
                    @if($application->legal_agreement_file)
                      <a href="{{ asset('public/'.$application->legal_agreement_file) }}" target="_blank">View</a>
                    @else
                      <span class="text-muted">Not uploaded</span>
                    @endif
                  </td>
                </tr>
                <tr>
                  <th>Tenant Insurance</th>
                  <td>
                    @if($application->tenant_insurance_file)
                      <a href="{{ asset('public/'.$application->tenant_insurance_file) }}" target="_blank">View</a>
                    @else
                      <span class="text-muted">Not uploaded</span>
                    @endif
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          {{-- No upload form in Admin read-only --}}
        </div>
      </div>
    </div>

  </div>

</div>

@push('scripts')
<script>
  (function() {
    const hash = window.location.hash.replace('#','');
    if (hash) {
      const trigger = document.querySelector(`a[data-toggle="tab"][href="#${hash}"]`);
      if (trigger) $(trigger).tab('show');
    }
    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
      const id = e.target.getAttribute('href');
      if (id) history.replaceState(null, '', id);
    });
  })();
</script>
@endpush
@endsection
