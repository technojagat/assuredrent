{{-- add/update by tanmay das 07-07-26 --}}
@extends('layouts.admin')
@section('title','Income Verification Details')

@section('content')
<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
      <i class="far fa-eye mr-2"></i> Income Verification Details
      <small class="text-muted">#{{ $verification->reference_id ?? $verification->id }}</small>
    </h4>
    <div>
      {{-- add/update by tanmay das 21-08-26: the list's eye button now lands here, so the two
           actions it used to offer are reachable from this page instead of being lost. --}}
      @if($verification->application)
        <a href="{{ route('admin.financial.index', $verification->application) }}" class="btn btn-sm btn-primary">
          <i class="fas fa-chart-line mr-1"></i> Financial Report
        </a>
      @endif

      @php
        $paidPayment = $verification->payments->firstWhere('status', \App\Models\IncomeVerificationPayment::STATUS_SUCCEEDED);
      @endphp
      @if($paidPayment)
        <a href="{{ route('admin.income_verifications.invoice', $verification) }}" class="btn btn-sm btn-secondary">
          <i class="fas fa-file-invoice-dollar mr-1"></i> Invoice
        </a>
      @endif

      <a href="{{ route('admin.income_verifications.index') }}" class="btn btn-sm btn-light">
        <i class="fas fa-arrow-left mr-1"></i> Back
      </a>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-body">
      <dl class="row mb-0">
        <dt class="col-sm-4">Status</dt>
        <dd class="col-sm-8">
          @php
            $statusColors = [
              'verified' => 'success',
              'failed' => 'danger',
              'expired' => 'danger',
              'cancelled' => 'secondary',
              'in_progress' => 'warning',
              'email_sent' => 'warning',
              'pending' => 'secondary',
            ];
            $statusColor = $statusColors[$verification->status] ?? 'secondary';
          @endphp
          <span class="badge badge-{{ $statusColor }}">{{ ucfirst(str_replace('_',' ',$verification->status)) }}</span>
        </dd>

        <dt class="col-sm-4">Reference ID</dt>
        <dd class="col-sm-8">{{ $verification->reference_id ?? '—' }}</dd>

        <dt class="col-sm-4">Request GUID</dt>
        <dd class="col-sm-8">{{ $verification->request_guid ?? '—' }}</dd>

        <dt class="col-sm-4">Iframe URL</dt>
        <dd class="col-sm-8">
          @if($verification->iframe_url)
            <a href="{{ $verification->iframe_url }}" target="_blank" rel="noopener noreferrer">Open Verification Link</a>
          @else
            —
          @endif
        </dd>
      </dl>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header"><i class="fas fa-users mr-1"></i> Parties</div>
    <div class="card-body">
      <dl class="row mb-0">
        <dt class="col-sm-4">Landlord</dt>
        <dd class="col-sm-8">
          {{ optional($verification->landlord)->name ?? '—' }}<br>
          <small class="text-muted">
            ID: {{ optional($verification->landlord)->landlord_id ?? '—' }} &middot; {{ optional($verification->landlord)->email ?? '—' }}
          </small>
        </dd>

        <dt class="col-sm-4">Tenant</dt>
        <dd class="col-sm-8">
          {{ optional($verification->tenant)->name ?? '—' }}<br>
          <small class="text-muted">
            ID: {{ optional($verification->tenant)->tenant_id ?? '—' }} &middot; {{ optional($verification->tenant)->email ?? '—' }}
          </small>
        </dd>

        <dt class="col-sm-4">Application</dt>
        <dd class="col-sm-8"><span class="application-no">{{ optional($verification->application)->application_id ?? '—' }}</span></dd>

        <dt class="col-sm-4">Property</dt>
        <dd class="col-sm-8">
          <span class="property-name">{{ optional($verification->property)->property_title ?? '—' }}</span>
          ({{ optional($verification->property)->property_identifier ?? '—' }})
        </dd>
      </dl>
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header"><i class="far fa-clock mr-1"></i> Timeline</div>
    <div class="card-body">
      <dl class="row mb-0">
        <dt class="col-sm-4">Email Sent At</dt>
        <dd class="col-sm-8">{{ optional($verification->email_sent_at)->toDayDateTimeString() ?: '—' }}</dd>

        <dt class="col-sm-4">Reminder Sent At</dt>
        <dd class="col-sm-8">{{ optional($verification->reminder_sent_at)->toDayDateTimeString() ?: '—' }}</dd>

        <dt class="col-sm-4">Verified At</dt>
        <dd class="col-sm-8">{{ optional($verification->verified_at)->toDayDateTimeString() ?: '—' }}</dd>

        <dt class="col-sm-4">Expires At</dt>
        <dd class="col-sm-8">{{ optional($verification->expires_at)->toDayDateTimeString() ?: '—' }}</dd>

        <dt class="col-sm-4">Last Synced At</dt>
        <dd class="col-sm-8">{{ optional($verification->last_synced_at)->toDayDateTimeString() ?: '—' }}</dd>
      </dl>
    </div>
  </div>

  @if($verification->failure_reason)
    <div class="card mb-3">
      <div class="card-header text-danger"><i class="fas fa-exclamation-triangle mr-1"></i> Failure Reason</div>
      <div class="card-body">
        {{ $verification->failure_reason }}
      </div>
    </div>
  @endif
</div>
@endsection
