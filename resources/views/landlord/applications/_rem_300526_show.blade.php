@extends('layouts.admin')
@section('title','Tenant Application')

@section('content')
<div class="container">

  @php
    $isRejected = strtolower((string)$application->status) === 'rejected';
    $isApproved = strtolower((string)$application->status) === 'approved';

    $__stats = \App\Models\TenantRating::where('tenant_id', $application->tenant_id)
        ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as total')
        ->first();
    $__avg     = $__stats->avg_rating ? round((float)$__stats->avg_rating, 2) : 0;
    $__count   = (int) ($__stats->total ?? 0);
    $__filled  = (int) floor($__avg);

    $__complaintsApproved = \App\Models\TenantComplaint::where('tenant_id', $application->tenant_id)
        ->where('status','approved')
        ->count();
  @endphp

  <div class="card form-card shadow-sm mb-3">
    <div class="card-body">

      <div class="d-flex flex-wrap align-items-start justify-content-between">

        <div class="mb-3 mr-3" style="min-width:260px;">
          <div class="d-flex align-items-center">
            <i class="fas fa-user mr-2 text-muted"></i>
            <h5 class="mb-0">
              Tenant: <strong>{{ optional($application->tenant)->name ?? '—' }}</strong>
            </h5>
          </div>

          <div class="mt-2 small">
            <a href="{{ route('landlord.tenants.ratings.index', optional($application->tenant)->id) }}"
               class="text-decoration-none">
              <span class="mr-3 align-middle text-dark">
                @for($i=1;$i<=5;$i++)
                  <i class="{{ $i <= $__filled ? 'fas' : 'far' }} fa-star text-warning"></i>
                @endfor
                <strong class="ml-1 text-dark">{{ $__avg }}</strong><span class="text-muted"> / 5</span>
                <span class="text-muted ml-2">({{ $__count }} rating{{ $__count===1?'':'s' }})</span>
              </span>
            </a><br/>

          <!--   <a href="{{ route('landlord.tenants.complaints.index', optional($application->tenant)->id) }}"
               class="text-decoration-none" data-bs-toggle="tooltip" 
                   data-bs-placement="top" 
                   title="View Complaints">
              <span class="align-middle text-dark">
                
                <strong class="text-dark">{{ $__complaintsApproved }}  Complaints <i class="fas fa-exclamation-circle text-danger ml-2 mr-1"></i></strong>
              </span>
            </a> -->
          </div>
        </div>

        <div class="mb-3 mr-3" style="min-width:260px;">
          <div class="d-flex align-items-center">
            <i class="fas fa-home mr-2 text-muted"></i>
            <h5 class="mb-0">
              Property: <strong>{{ optional($application->property)->property_title ?? '—' }}</strong>
            </h5>
          </div>
        </div>

        <div class="mb-3 ml-auto" style="min-width:260px;">
          <div class="d-flex align-items-center">
            <i class="fas fa-hashtag mr-2 text-muted"></i>
            <h5 class="mb-0">
              Application ID:
              <span class="badge badge-dark ml-1" style="font-size:.95rem;">
                {{ $application->application_id }}
              </span>
            </h5>
          </div>
          <div class="mt-2">
            <span class="small text-muted mr-2">Status:</span>
            <span class="badge
              {{ $application->status === 'Approved' ? 'badge-success'
                : ($application->status === 'Rejected' ? 'badge-danger'
                : 'badge-warning') }}">
              {{ ucfirst($application->status) }}
            </span>
          </div>
        </div>
      </div>

      <hr class="my-3">

      <div class="d-flex flex-wrap align-items-center">
          <a href="{{ route('landlord.background.index', $application) }}"
             class="btn btn-sm btn-outline-primary mr-2 mb-2">
            <i class="fas fa-search mr-1"></i> Background Check
          </a>
  
        @if(!$isRejected && !$isApproved)
          <button class="btn btn-sm btn-outline-danger mr-2 mb-2" data-toggle="modal" data-target="#rejectAppModal">
            <i class="fas fa-times mr-1"></i> Reject Application
          </button>
        @endif

        <a href="{{ url()->previous() }}" class="btn btn-sm btn-light mb-2 ml-auto">
          <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
      </div>

    </div>
  </div>

  @php
    $bothApproved = $application->agreement_id && $application->final_move_on_date;

    $files = [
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

    $tab = request()->query('tab', 'documents');
  @endphp

  <ul class="nav nav-tabs mb-3" id="landlordAppTabs" role="tablist">
    <li class="nav-item">
      <a class="nav-link {{ $tab==='documents' ? 'active' : '' }}" id="documents-tab" data-toggle="tab" href="#documents" role="tab">
        <i class="fas fa-info-circle mr-1"></i> Application Info
        @if(!$bothApproved && !$isRejected)
          <span class="badge badge-light ml-1">{{ $provided }}/{{ count($files) }}</span>
        @endif
      </a>
    </li>

    <li class="nav-item">
      <a class="nav-link {{ $tab==='communication' ? 'active' : '' }}" id="communication-tab" data-toggle="tab" href="#communication" role="tab">
        <i class="fas fa-comments mr-1"></i> Communication
      </a>
    </li>
    @if($bothApproved)
    <li class="nav-item">
      <a class="nav-link {{ $tab==='agreement' ? 'active' : '' }}" id="agreement-tab" data-toggle="tab" href="#agreement" role="tab">
        <i class="fas fa-file-signature mr-1"></i> Agreement
      </a>
    </li>
    @endif  
    <li class="nav-item">
      <a class="nav-link {{ $tab==='prerequisites' ? 'active' : '' }}" id="prereq-tab" data-toggle="tab" href="#prerequisites" role="tab">
        <i class="fas fa-clipboard-check mr-1"></i> Prerequisites
      </a>
    </li>
  </ul>

  <div class="tab-content" id="landlordAppTabsContent">

    <div class="tab-pane fade {{ $tab==='documents' ? 'show active' : '' }}" id="documents" role="tabpanel" aria-labelledby="documents-tab">
      <div class="card form-card">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-kv mb-0">
              <tbody>
                <tr><th>Requested Move-in:</th><td>{{ optional($application->requested_move_in)->format('d M Y') ?? '—' }}</td></tr>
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
                @if($application->has_pets && $application->pet_types)
                <tr>
                    <th>Pet Details:</th>
                    <td>{{ $application->pet_types }}</td>
                </tr>
                @endif
                <tr><th>Remarks:</th><td>{{ $application->remarks ?: '—' }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="card form-card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i> Submitted Documents</h5>
          <small class="text-muted">{{ $provided }}/{{ count($files) }} provided</small>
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

    <div class="tab-pane fade {{ $tab==='communication' ? 'show active' : '' }}" id="communication" role="tabpanel">

@php
$communications = $application->communications()->oldest()->get();
$isInitialApplication = $communications->isEmpty();

$latestTenantDate = $communications->where('sender_role', 'tenant')->whereNotNull('proposed_move_in')->last();
$latestLandlordDate = $communications->where('sender_role', 'landlord')->whereNotNull('proposed_move_in')->last();

$tenantAccepted = $communications->where('sender_role', 'tenant')
    ->where('remarks', 'I have accepted the proposed move-in date.')
    ->last();

$agreementGenerated = $application->agreement_id && $application->final_move_on_date;
$communicationClosed = $application->status === 'Rejected' || $agreementGenerated;

$tenantFinalRequests = $communications->where('sender_role', 'tenant')
    ->whereNotNull('proposed_move_in')
    ->count();
$tenantHasUsedFinalRequest = $tenantFinalRequests >= 2;
@endphp

<div class="card shadow-sm">
  <div class="card-header">
    <h5 class="mb-0">
      <i class="fas fa-comments mr-2 text-primary"></i> Communication
    </h5>
  </div>

  <div class="card-body chat-body">


    @foreach($communications as $msg)
      <div class="chat-row {{ $msg->sender_role === 'landlord' ? 'chat-right' : 'chat-left' }}">
        <div class="chat-bubble">
          <div class="chat-meta">
            <strong>
            @if($msg->sender_role === 'landlord')
            You
             <!--  {{ auth()->user()->display_name ?? 'Landlord' }} -->
            @else
              {{ $application->tenant->display_name ?? 'Tenant' }}
              @if($application->tenant->tenant_id)
                ({{ $application->tenant->tenant_id }})
              @endif
            @endif
            </strong>
            <span>{{ $msg->created_at->format('d M Y') }} {{ $msg->created_at->format('h:i A') }}</span>
          </div>
          @if($msg->proposed_move_in)
            <div class="chat-extra badge
            badge-info text-white">
              Proposed Move-in: {{ $msg->proposed_move_in->format('d M Y') }}
            </div>
          @endif
          <div class="chat-text">{{ $msg->remarks }}</div>
          
        </div>
      </div>
    @endforeach
  </div>

  <div class="card-footer bg-light">
    @if(!$communicationClosed)

  @if(!$latestLandlordDate && !$tenantAccepted && !$tenantHasUsedFinalRequest)
    <div class="mb-3">
      <h6>Landlord Options:</h6>
      
      <div class="mb-3">
        <button type="button" class="btn btn-outline-success btn-sm" data-toggle="collapse" data-target="#acceptDateForm">
          <i class="fas fa-check mr-1"></i> Accept Requested Date & Generate Agreement
        </button>
        <div class="collapse mt-2" id="acceptDateForm">
          <div class="card card-body">
            <form method="POST" action="{{ route('landlord.applications.generate-agreement', $application) }}">
              @csrf
              <div class="form-group">
                <label>Agreement Date</label>
                <input type="date" name="agreement_date" class="form-control" 
                       min="{{ date('Y-m-d') }}" 
                       value="{{ date('Y-m-d') }}" 
                       required>
                <small class="text-muted">Only current or future dates allowed</small>
              </div>
              <div class="form-group">
                <label>Additional Remarks</label>
                <textarea name="remarks" class="form-control" rows="2" required>Agreement generated and sent. Move-in date accepted as requested.</textarea>
              </div>
              <input type="hidden" name="final_move_on_date" value="{{ optional($application->requested_move_in)->format('Y-m-d') }}">
              <button type="submit" class="btn btn-success">Generate Agreement</button>
            </form>
          </div>
        </div>
      </div>

      <div class="mb-3">
        <button type="button" class="btn btn-outline-primary btn-sm" data-toggle="collapse" data-target="#proposeDateForm">
          <i class="fas fa-calendar-alt mr-1"></i> Propose New Move-in Date
        </button>
        <div class="collapse mt-2" id="proposeDateForm">
          <div class="card card-body">
            <form method="POST" action="{{ route('landlord.applications.propose-date', $application) }}">
              @csrf
              <div class="form-group">
                <label>Proposed Move-in Date</label>
                <input type="date" name="newDate" class="form-control" 
                       min="{{ date('Y-m-d') }}" 
                       value="{{ date('Y-m-d') }}" 
                       required>
                <small class="text-muted">Only current or future dates allowed</small>
              </div>
              <div class="form-group">
                <label>Reason/Remarks</label>
                <textarea name="remarks" class="form-control" rows="2" required>Proposing a new move-in date for your consideration.</textarea>
              </div>
              <button type="submit" class="btn btn-primary">Send Proposal</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  @endif

  @if($latestLandlordDate && !$tenantAccepted && !$tenantHasUsedFinalRequest)
    <div class="alert alert-info">
      <p>Waiting for tenant to respond to your proposed date: 
         <strong>{{ optional($latestLandlordDate->proposed_move_in)->format('d M Y') }}</strong>
      </p>
    </div>
  @endif

  @if($tenantAccepted)
    <div class="alert alert-success">
      <p>Tenant has accepted your proposed date: 
         <strong>{{ optional($latestLandlordDate->proposed_move_in)->format('d M Y') }}</strong>
      </p>
    </div>
    
    <div class="mt-3">
      <h6>Generate Agreement:</h6>
      <form method="POST" action="{{ route('landlord.applications.generate-agreement', $application) }}">
        @csrf
        <div class="form-group">
          <label>Agreement Date</label>
          <input type="date" name="agreement_date" class="form-control" 
                 min="{{ date('Y-m-d') }}" 
                 value="{{ date('Y-m-d') }}" 
                 required>
          <small class="text-muted">Only current or future dates allowed</small>
        </div>
        <div class="form-group">
          <label>Additional Remarks</label>
          <textarea name="remarks" class="form-control" rows="2" required>Agreement generated based on accepted move-in date.</textarea>
        </div>
        <input type="hidden" name="final_move_on_date" value="{{ optional($latestLandlordDate->proposed_move_in)->format('Y-m-d') }}">
        <button type="submit" class="btn btn-success">Generate Agreement</button>
      </form>
    </div>
  @endif

@if($tenantHasUsedFinalRequest && !$agreementGenerated)
    @php
    $finalTenantDate = $communications->where('sender_role', 'tenant')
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
                <form method="POST" action="{{ route('landlord.applications.generate-agreement', $application) }}">
                    @csrf
                    <input type="hidden" name="final_move_on_date" value="{{ optional($finalTenantDate->proposed_move_in)->format('Y-m-d') }}">
                    <div class="form-group">
                        <label>Agreement Date</label>
                        <input type="date" 
                               name="agreement_date" 
                               class="form-control" 
                               min="{{ date('Y-m-d') }}" 
                               value="{{ optional($finalTenantDate->proposed_move_in)->format('Y-m-d') ?: date('Y-m-d') }}" 
                               required>
                        <small class="text-muted">
                            @if(optional($finalTenantDate->proposed_move_in)->format('Y-m-d') >= date('Y-m-d'))
                                Auto-filled with tenant's requested date: {{ optional($finalTenantDate->proposed_move_in)->format('d M Y') }}
                            @else
                                <span class="text-warning">Note: Tenant's requested date ({{ optional($finalTenantDate->proposed_move_in)->format('d M Y') }}) is in the past. Please select a current or future date.</span>
                            @endif
                        </small>
                    </div>
                    <div class="form-group">
                        <label>Additional Remarks</label>
                        <textarea name="remarks" class="form-control" required>Agreement generated based on tenant's final request.</textarea>
                    </div>
                    <button type="submit" class="btn btn-success btn-block">Accept & Generate Agreement</button>
                </form>
            </div>
            <div class="col-md-6">
                <button type="button" class="btn btn-danger btn-block" data-toggle="modal" data-target="#rejectAfterFinalModal">
                    Reject Application
                </button>
            </div>
        </div>
    </div>
@endif

@else
  <div class="alert alert-secondary">
    Communication closed. 
    @if($application->status === 'Rejected')
      Application was rejected.
    @elseif($agreementGenerated)
      Agreement has been generated.
    @endif
  </div>
@endif
  </div>
</div>
</div>
@if($bothApproved)
    <div class="tab-pane fade {{ $tab==='agreement' ? 'show active' : '' }}" id="agreement" role="tabpanel" aria-labelledby="agreement-tab">
      <div class="card form-card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="fas fa-file-contract mr-2"></i> Agreement</h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-kv mb-0">
              <tbody>
                <tr><th>Agreement Number</th><td>{{ $application->agreement_id ?? '— not generated —' }}</td></tr>
                <tr><th>Final Move-in</th><td>{{ optional($application->final_move_on_date)->format('d M Y') ?? '—' }}</td></tr>
                <tr><th>Agreement Date</th><td>{{ optional($application->agreement_date)->format('d M Y') ?? '—' }}</td></tr>
                <tr><th>Landlord Verified</th><td>{{ optional($application->landlord_verified_at)->format('d M Y') ?? '—' }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
@endif
    <div class="tab-pane fade {{ $tab==='prerequisites' ? 'show active' : '' }}" id="prerequisites" role="tabpanel" aria-labelledby="prereq-tab">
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

          @if(!$isRejected)
            <hr>
            <form method="POST" action="{{ route('landlord.applications.upload-prereqs', $application) }}" enctype="multipart/form-data">
              @csrf
              <div class="form-row">
                <div class="form-group col-md-6">
                  <label class="form-label">Legal Agreement (PDF)</label>
                  <input type="file" accept=".pdf" name="legal_agreement_file" class="form-control">
                  @if($application->legal_agreement_file)
                    <small><a href="{{ asset('public/'.$application->legal_agreement_file) }}" target="_blank">Current file</a></small>
                  @endif
                </div>
                <div class="form-group col-md-6">
                  <label class="form-label">Tenant Insurance (PDF)</label>
                  <input type="file" name="tenant_insurance_file" class="form-control" accept=".pdf">
                  @if($application->tenant_insurance_file)
                    <small><a href="{{ asset('public/'.$application->tenant_insurance_file) }}" target="_blank">Current file</a></small>
                  @endif
                </div>
              </div>
              <button class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Save 
              </button>
            </form>
          @endif
        </div>
      </div>
    </div>

  </div>

</div>

@if(!$isRejected)
  <div class="modal fade" id="rejectAppModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <form method="POST" action="{{ route('landlord.applications.reject', $application) }}" class="modal-content">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Reject Application</h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Reason (optional)</label>
            <textarea name="reason" class="form-control" rows="4" placeholder="Add a reason to include in the communication log (optional)"></textarea>
            <small class="text-muted d-block mt-1">If provided, this reason will be concatenated to the communication remarks.</small>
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
    <form method="POST" action="{{ route('landlord.applications.reject', $application) }}" class="modal-content">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title">Reject Application After Final Request</h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-warning">
          <p>This will reject the application even though the tenant has submitted their final move-in date request.</p>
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

@endsection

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
<script>
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>
@endpush