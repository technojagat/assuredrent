@extends('layouts.admin')
@section('title','Your Application')

@section('content')
<div class="container">

  <div class="card form-card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <h4 class="mb-1">
          Application <span class="badge badge-dark mr-2" style="font-size: 0.9rem;">
            <i class="fas fa-hashtag"></i>{{ $application->application_id }}</span>
          <span class="badge
            {{ $application->status === 'Approved' ? 'badge-success' :
               ($application->status === 'Rejected' ? 'badge-danger' :
               ($application->status === 'Pending' ? 'badge-warning' : 'badge-secondary')) }}">
            {{ ucfirst($application->status) }}
          </span>
        </h4>
        <div class="text-muted small">
          Submitted: {{ optional($application->submitted_at)->format('d M Y') ?: '—' }}
        </div>
      </div>

      <a href="{{ route('tenant.properties.index') }}" class="btn btn-sm btn-light ml-auto">
        <i class="fas fa-arrow-left mr-1"></i> Back to Properties
      </a>
    </div>
  </div>

  @php
    $isRejected   = strcasecmp((string)$application->status, 'Rejected') === 0;
    $bothApproved = $application->agreement_id && $application->final_move_on_date;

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
    $providedCount = collect($files)->filter()->count();

    $tab = request()->query('tab', 'documents');
  @endphp

  @if($isRejected)
    <div class="alert alert-secondary">
      This application has been <strong>Rejected</strong>. 
    </div>
  @endif

  <ul class="nav nav-tabs mb-3" id="appTabs" role="tablist">
    <li class="nav-item">
      <a class="nav-link {{ $tab==='documents' ? 'active' : '' }}" id="documents-tab" data-toggle="tab" href="#documents" role="tab">
        <i class="fas fa-folder-open mr-1"></i> Documents
        @if(!$bothApproved && !$isRejected)
        <span class="badge badge-light ml-1">{{ $providedCount }}/{{ count($files) }}</span>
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
  </ul>

  <div class="tab-content" id="appTabsContent">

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
          <small class="text-muted">{{ $providedCount }}/{{ count($files) }} provided</small>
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
    @if($bothApproved)
    <div class="tab-pane fade {{ $tab==='agreement' ? 'show active' : '' }}" id="agreement" role="tabpanel" aria-labelledby="agreement-tab">
      <div class="card form-card">
        <div class="card-header"><h5 class="mb-0"><i class="fas fa-file-signature mr-2"></i> Agreement</h5></div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-kv mb-0">
              <tbody>
                <tr>
                  <th>Agreement Number</th>
                  <td>{{ $application->agreement_id ?: '—' }}</td>
                </tr>
                <tr>
                  <th>Final Move-in</th>
                  <td>{{ optional($application->final_move_on_date)->format('d M Y') ?: '—' }}</td>
                </tr>
                <tr>
                  <th>Agreement Date</th>
                  <td>{{ optional($application->agreement_date)->format('d M Y') ?: '—' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
    @endif

<div class="tab-pane fade {{ $tab==='communication' ? 'show active' : '' }}" id="communication" role="tabpanel">

@php
$communications = $application->communications()->oldest()->get();

$latestLandlordDate = $communications->where('sender_role', 'landlord')->whereNotNull('proposed_move_in')->last();
$tenantAccepted = $communications->where('sender_role', 'tenant')
    ->where('remarks', 'I have accepted the proposed move-in date.')
    ->last();

$tenantFinalRequests = $communications->where('sender_role', 'tenant')
    ->whereNotNull('proposed_move_in')
    ->count();
$tenantHasUsedFinalRequest = $tenantFinalRequests >= 2;

$agreementGenerated = $application->agreement_id && $application->final_move_on_date;
$communicationClosed = $application->status === 'Rejected' || $agreementGenerated;
@endphp

<div class="card shadow-sm">
  <div class="card-header">
    <h5 class="mb-0">
      <i class="fas fa-comments mr-2 text-primary"></i> Communication
    </h5>
  </div>

  <div class="card-body chat-body">


    @foreach($communications as $msg)
      <div class="chat-row {{ $msg->sender_role === 'tenant' ? 'chat-right' : 'chat-left' }}">
        <div class="chat-bubble">

          <div class="chat-meta">
            <strong>
             @if($msg->sender_role === 'tenant')
             You
                <!-- {{ auth()->user()->display_name ?? 'You' }}
                @if(auth()->user()->tenant_id)
                  ({{ auth()->user()->tenant_id }})
                @endif -->
              @else
                {{ $application->property->landlord->display_name ?? 'Landlord' }}
                @if($application->property->landlord->landlord_id)
                  ({{ $application->property->landlord->landlord_id }})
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
        <div class="alert alert-info">
          <p>Waiting for landlord to respond to your application.</p>
          <p class="mb-0">Your requested move-in date: 
             <strong>{{ optional($application->requested_move_in)->format('d M Y') }}</strong>
          </p>
        </div>
      @endif

      @if($latestLandlordDate && !$tenantAccepted && !$tenantHasUsedFinalRequest)
        <div class="alert alert-warning">
          <p>Landlord has proposed a new move-in date: 
             <strong>{{ optional($latestLandlordDate->proposed_move_in)->format('d M Y') }}</strong>
          </p>
        </div>
        
        <div class="mb-3">
          <h6>Your Options:</h6>
          
          <div class="mb-3">
            <form method="POST" action="{{ route('tenant.applications.accept-proposed-date', $application) }}">
              @csrf
              <button type="submit" class="btn btn-success btn-block">
                <i class="fas fa-check mr-1"></i> Accept Proposed Date
              </button>
            </form>
          </div>

          @if(!$tenantHasUsedFinalRequest)
            <div>
              <button type="button" class="btn btn-outline-primary btn-block" data-toggle="collapse" data-target="#finalRequestForm">
                <i class="fas fa-calendar-alt mr-1"></i> Request Another Move-in Date (Final)
              </button>
              <div class="collapse mt-2" id="finalRequestForm">
                <div class="card card-body">
                  <form method="POST" action="{{ route('tenant.applications.submit-final-request', $application) }}">
                    @csrf
                    <div class="form-group">
                      <label>Your Final Move-in Date Request</label>
                      <input type="date" 
                             name="proposed_move_in" 
                             class="form-control" 
                             min="{{ date('Y-m-d') }}" 
                             value="{{ date('Y-m-d') }}" 
                             required>
                      <small class="text-muted">Only current or future dates allowed</small>
                    </div>
                    <div class="form-group">
                      <label>Reason/Remarks</label>
                      <textarea name="remarks" class="form-control" rows="2" required>Requesting an alternative move-in date.</textarea>
                    </div>
                    <div class="alert alert-warning">
                      <small><i class="fas fa-exclamation-triangle mr-1"></i> This is your final request. The landlord can either accept it and generate an agreement or reject the application.</small>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit Final Request</button>
                  </form>
                </div>
              </div>
            </div>
          @endif
        </div>
      @endif

      @if($tenantHasUsedFinalRequest && !$agreementGenerated)
        <div class="alert alert-info">
          <p>You have submitted your final move-in date request.</p>
          <p class="mb-0">Waiting for landlord to either accept and generate agreement or reject the application.</p>
        </div>
      @endif

      @if($tenantAccepted && !$agreementGenerated)
        <div class="alert alert-success">
          <p>You have accepted the landlord's proposed date.</p>
          <p class="mb-0">Waiting for landlord to generate the agreement.</p>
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
@endpush