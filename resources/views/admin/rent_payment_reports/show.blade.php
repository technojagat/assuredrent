{{-- add/update by tanmay das 22-12-26: one Rent Payment Report -- parties, consent, report, payment, admin update --}}
@extends('layouts.admin')
@section('title', 'Rent Payment Report ' . $report->invoice_no)

@section('content')
@php
  [$bClass, $bText] = $badge;
  $application = $report->application;
  $property = $application?->property ?? $report->property;
  $landlord = $property?->user ?? $report->landlord;
  $tenant = $application?->tenant ?? $report->tenant;
  $consent = $report->consent;
  [$cClass, $cText] = \App\Models\RentReportingConsent::badgeFor($consent);
  $canUpdate = \App\Support\AdminAccess::can('admin.rent_payment_reports.update');
@endphp
<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <h4 class="mb-0">
      <i class="fas fa-file-invoice-dollar mr-2"></i> Rent Payment Report
      <small class="text-muted">#{{ $report->invoice_no }}</small>
      <span class="badge badge-{{ $bClass }} ml-1" style="font-size: 0.8rem;">{{ $bText }}</span>
    </h4>
    <a href="{{ route('admin.rent_payment_reports.index') }}" class="btn btn-sm btn-light mt-2 mt-md-0"><i class="fas fa-arrow-left mr-1"></i> Back</a>
  </div>

  @if($report->report_status === 'awaiting_admin' && $report->admin_due_at)
    <div class="alert {{ $report->isOverdue() ? 'alert-danger' : 'alert-warning' }}">
      <strong>{{ $report->isOverdue() ? 'Overdue:' : 'Action needed:' }}</strong>
      check and file this report on FrontLobby, then update the landlord by
      <strong>{{ $report->admin_due_at->format('d M Y, g:i A') }}</strong>
      ({{ $report->admin_due_at->diffForHumans() }}).
    </div>
  @elseif($report->report_status === 'payment_pending')
    <div class="alert alert-secondary">The landlord has not paid for this report yet. Nothing needs to be filed until it is paid.</div>
  @endif

  <div class="row">
    <div class="col-lg-6">
      <div class="card mb-3">
        <div class="card-header"><strong>Report</strong></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-5">Agreement No.</dt>
            <dd class="col-sm-7"><span class="application-no">{{ $report->agreement_id ?: ($application?->agreement_id ?? '—') }}</span></dd>
            <dt class="col-sm-5">Rent Terms</dt>
            <dd class="col-sm-7">{{ $report->rent_terms_text ?? '—' }}</dd>
            <dt class="col-sm-5">Unpaid Month(s)</dt>
            <dd class="col-sm-7">
              {{-- add/update by tanmay das 22-12-26: with due date and grace end --}}
              @foreach($report->monthDetails() as $md)
                <div><span class="badge badge-warning mr-1">{{ $md['label'] }}</span><small class="text-muted">due {{ $md['due'] }}, grace ends {{ $md['grace'] }}</small></div>
              @endforeach
            </dd>
            <dt class="col-sm-5">Landlord Note</dt>
            <dd class="col-sm-7">{!! nl2br(e($report->note ?: '—')) !!}</dd>
            <dt class="col-sm-5">Declaration</dt>
            <dd class="col-sm-7">{{ $report->landlord_declared_at ? 'Accepted ' . $report->landlord_declared_at->format('d M Y, g:i A') : '—' }}</dd>
            <dt class="col-sm-5">Submitted</dt>
            <dd class="col-sm-7">{{ \App\Models\RentReportingEvent::formatInZone($report->created_at, $report->client_timezone) }}<br><small class="text-muted">IP {{ $report->client_ip ?? '—' }}</small></dd>
          </dl>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header"><strong>Payment</strong></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-5">Payment Status</dt>
            <dd class="col-sm-7">
              @if($report->isPaid())<span class="badge badge-success">Paid</span>
              @elseif($report->status === 'failed')<span class="badge badge-danger">Failed</span>
              @else<span class="badge badge-secondary">{{ ucfirst($report->status) }}</span>@endif
            </dd>
            <dt class="col-sm-5">Invoice / Order</dt>
            <dd class="col-sm-7">{{ $report->invoice_no }} / {{ $report->txn_no }}</dd>
            <dt class="col-sm-5">Fee</dt>
            <dd class="col-sm-7">${{ number_format($report->amount_cents / 100, 2) }} (${{ $data['total'] }} incl. tax)</dd>
            <dt class="col-sm-5">Paid At</dt>
            <dd class="col-sm-7">{{ optional($report->paid_at)->format('d M Y, g:i A') ?? '—' }}</dd>
            <dt class="col-sm-5">Stripe Session</dt>
            <dd class="col-sm-7 text-break"><small>{{ $report->stripe_checkout_session_id ?? '—' }}</small></dd>
            <dt class="col-sm-5">Payment Intent</dt>
            <dd class="col-sm-7 text-break"><small>{{ $report->stripe_payment_intent_id ?? '—' }}</small></dd>
            @if($report->receipt_url)
              <dt class="col-sm-5">Receipt</dt>
              <dd class="col-sm-7"><a href="{{ $report->receipt_url }}" target="_blank" rel="noopener noreferrer">Stripe receipt</a></dd>
            @endif
            @if($report->failure_message)
              <dt class="col-sm-5">Payment Failure</dt>
              <dd class="col-sm-7 text-danger">{{ $report->failure_message }}</dd>
            @endif
            <dt class="col-sm-5">Invoice Emailed</dt>
            <dd class="col-sm-7">{{ optional($report->invoiced_at)->format('d M Y, g:i A') ?? '—' }}</dd>
          </dl>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card mb-3">
        <div class="card-header"><strong>Parties</strong></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-5">Landlord</dt>
            <dd class="col-sm-7">{{ $landlord?->name ?? '—' }} <small class="text-muted">{{ $landlord?->landlord_id }}</small><br><small>{{ $landlord?->email }}</small>@if($landlord?->mobile)<br><small>{{ $landlord->mobile }}</small>@endif</dd>
            <dt class="col-sm-5">Tenant</dt>
            <dd class="col-sm-7">{{ $tenant?->name ?? '—' }} <small class="text-muted">{{ $tenant?->tenant_id }}</small><br><small>{{ $tenant?->email }}</small>@if($tenant?->mobile)<br><small>{{ $tenant->mobile }}</small>@endif</dd>
            <dt class="col-sm-5">Application</dt>
            <dd class="col-sm-7">
              @if($application)
                <a href="{{ route('admin.applications.show', $application->id) }}">{{ $application->application_id ?: '#' . $application->id }}</a>
              @else #{{ $report->application_id }} @endif
            </dd>
            <dt class="col-sm-5">Property</dt>
            <dd class="col-sm-7">{{ $property?->property_title ?? '—' }} <small class="text-muted">{{ $property?->property_identifier }}</small>
              @if($property?->property_address)<br><small>{{ $property->property_address }}{{ $property->property_city ? ', ' . $property->property_city : '' }}{{ $property->property_state ? ', ' . $property->property_state : '' }}</small>@endif
            </dd>
            <dt class="col-sm-5">Move-in Date</dt>
            <dd class="col-sm-7">{{ optional($application?->final_move_on_date)->format('d M Y') ?? '—' }}</dd>
          </dl>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header"><strong>Tenant Consent</strong></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-5">Status</dt>
            <dd class="col-sm-7"><span class="badge badge-{{ $cClass }}">{{ $cText }}</span></dd>
            <dt class="col-sm-5">Requested</dt>
            <dd class="col-sm-7">{{ optional($consent?->requested_at)->format('d M Y, g:i A') ?? '—' }} @if($consent?->request_count > 1)<small class="text-muted">({{ $consent->request_count }} sends)</small>@endif</dd>
            <dt class="col-sm-5">Responded</dt>
            <dd class="col-sm-7">{{ optional($consent?->responded_at)->format('d M Y, g:i A') ?? '—' }}</dd>
            <dt class="col-sm-5">Tenant IP / Time Zone</dt>
            <dd class="col-sm-7">{{ $consent?->responded_ip ?? '—' }} <small class="text-muted">{{ $consent?->responded_timezone }}</small></dd>
            @if($consent?->consent_text)
              <dt class="col-sm-5">Wording Agreed</dt>
              <dd class="col-sm-7"><small><em>{{ $consent->consent_text }}</em></small></dd>
            @endif
          </dl>
        </div>
      </div>

      {{-- add/update by tanmay das 22-12-26: audit trail -- every step with actor, IP and the time in the actor's time zone --}}
      <div class="card mb-3">
        <div class="card-header"><strong>Timeline</strong> <small class="text-muted">(IP, time and time zone of each step)</small></div>
        <div class="card-body p-0">
          <ul class="list-group list-group-flush small">
            @forelse($events as $ev)
              <li class="list-group-item py-2">
                <div class="d-flex justify-content-between flex-wrap">
                  <strong>{{ $ev->action_label }}</strong>
                  <span class="text-muted text-nowrap">{{ $ev->occurred_local }}</span>
                </div>
                <div class="text-muted">
                  {{ ucfirst($ev->actor_type) }}@if($ev->actor_id) &middot; {{ $actors[$ev->actor_id] ?? ('#' . $ev->actor_id) }}@endif
                  @if($ev->ip) &middot; IP {{ $ev->ip }}@endif
                  @if(!empty($ev->meta['months'])) &middot; {{ implode(', ', array_map([\App\Models\RentPaymentReport::class, 'monthLabel'], $ev->meta['months'])) }}@endif
                  @if(!empty($ev->meta['period'])) &middot; {{ \App\Models\RentPaymentReport::monthLabel($ev->meta['period']) }}@endif
                  @if(!empty($ev->meta['status'])) &middot; {{ \App\Models\RentPaymentReport::reportStatusLabel($ev->meta['status']) }}@endif
                </div>
                @if($ev->user_agent)<div class="text-muted text-truncate" style="max-width: 100%;" title="{{ $ev->user_agent }}"><small>{{ $ev->user_agent }}</small></div>@endif
              </li>
            @empty
              <li class="list-group-item text-muted">No events recorded.</li>
            @endforelse
          </ul>
        </div>
      </div>
    </div>
  </div>

  {{-- add/update by tanmay das 22-12-26: month-by-month records for this tenancy --}}
  <div class="card mb-3">
    <div class="card-header"><strong>Rent Payment Records</strong> <small class="text-muted">(unreported months are recorded as paid when the grace period ends)</small></div>
    <div class="card-body p-0">
      @include('rent_reporting._records', ['records' => $records])
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header"><strong>Admin Update</strong></div>
    <div class="card-body">
      @if($report->admin_update_message)
        <div class="alert alert-light border">
          <strong>{{ \App\Models\RentPaymentReport::reportStatusLabel($report->report_status) }}</strong>
          <small class="text-muted">&mdash; {{ optional($report->admin_updated_at)->format('d M Y, g:i A') }} by {{ $report->adminUpdater?->name ?? 'admin' }}</small>
          <div class="mt-1">{!! nl2br(e($report->admin_update_message)) !!}</div>
        </div>
      @endif

      @if(!$report->isPaid())
        <p class="text-muted mb-0">Updates can be posted once the landlord has paid.</p>
      @elseif($canUpdate)
        <form method="POST" action="{{ route('admin.rent_payment_reports.update', $report) }}">
          @csrf
          @include('rent_reporting._tz_input')
          <div class="form-row">
            <div class="form-group col-md-4">
              <label for="rprStatus">Status</label>
              <select id="rprStatus" name="report_status" class="form-control @error('report_status') is-invalid @enderror" required>
                @foreach(\App\Models\RentPaymentReport::ADMIN_UPDATE_STATUSES as $st)
                  <option value="{{ $st }}" {{ old('report_status', $report->report_status) === $st ? 'selected' : '' }}>{{ \App\Models\RentPaymentReport::reportStatusLabel($st) }}</option>
                @endforeach
              </select>
              @error('report_status')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-group col-md-8">
              <label for="rprMessage">Message to the landlord</label>
              <textarea id="rprMessage" name="message" rows="3" maxlength="3000" class="form-control @error('message') is-invalid @enderror" required>{{ old('message') }}</textarea>
              @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
          </div>
          <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane mr-1"></i> Save &amp; Email Landlord</button>
        </form>
      @endif
    </div>
  </div>
</div>
@endsection
