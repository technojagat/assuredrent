{{-- add/update by tanmay das 11-12-26: one Canadian Criminal Record Check -- payment + Credibled details --}}
@extends('layouts.admin')
@section('title', 'Criminal Record Check ' . $check->invoice_no)

@section('content')
@php
  [$bClass, $bText] = $badge;
  $application = $check->application;
  $landlord = $application?->property?->user ?? $check->landlord;
  $tenant = $application?->tenant ?? $check->tenant;
@endphp
<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <h4 class="mb-0">
      <i class="fas fa-fingerprint mr-2"></i> Criminal Record Check
      <small class="text-muted">#{{ $check->invoice_no }}</small>
    </h4>
    <div class="mt-2 mt-md-0">
      @if($check->credibled_check_uuid && \App\Support\AdminAccess::can('admin.criminal_record_checks.refresh'))
        <form method="POST" action="{{ route('admin.criminal_record_checks.refresh', $check) }}" class="d-inline">
          @csrf
          <button class="btn btn-sm btn-outline-primary" type="submit"><i class="fas fa-sync-alt mr-1"></i> Refresh Status</button>
        </form>
      @endif
      {{-- add/update by tanmay das 12-12-26: finished report PDF --}}
      @if($check->credibled_check_uuid && $check->isComplete() && \App\Support\AdminAccess::can('admin.criminal_record_checks.pdf'))
        <a href="{{ route('admin.criminal_record_checks.pdf', $check) }}" class="btn btn-sm btn-success">
          <i class="fas fa-file-pdf mr-1" aria-hidden="true"></i> Download Report PDF
        </a>
      @endif
      @if($check->isPaid() && !$check->credibled_check_uuid && \App\Support\AdminAccess::can('admin.criminal_record_checks.retry'))
        <form method="POST" action="{{ route('admin.criminal_record_checks.retry', $check) }}" class="d-inline">
          @csrf
          <button class="btn btn-sm btn-warning" type="submit"><i class="fas fa-redo mr-1"></i> Retry at Credibled</button>
        </form>
      @endif
      <a href="{{ url()->previous() }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left mr-1"></i> Back</a>
    </div>
  </div>

  @if($check->credibled_error && !$check->credibled_check_uuid)
    <div class="alert alert-danger">
      <strong>Not sent to Credibled.</strong> {{ $check->credibled_error }}
    </div>
  @endif

  <div class="row">
    <div class="col-lg-6">
      <div class="card mb-3">
        <div class="card-header"><strong>Payment</strong></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-5">Type</dt>
            <dd class="col-sm-7"><span class="badge badge-danger">Criminal Record Check</span></dd>
            <dt class="col-sm-5">Level</dt>
            <dd class="col-sm-7">{{ $check->level_label }}</dd>
            <dt class="col-sm-5">Payment Status</dt>
            <dd class="col-sm-7">
              @if($check->isPaid())<span class="badge badge-success">Paid</span>
              @elseif($check->status === 'failed')<span class="badge badge-danger">Failed</span>
              @else<span class="badge badge-secondary">{{ ucfirst($check->status) }}</span>@endif
            </dd>
            <dt class="col-sm-5">Invoice / Order</dt>
            <dd class="col-sm-7">{{ $check->invoice_no }} / {{ $check->txn_no }}</dd>
            <dt class="col-sm-5">AssuredRent Price</dt>
            <dd class="col-sm-7">${{ number_format($check->amount_cents / 100, 2) }} (charged ${{ $data['total'] }} incl. tax)</dd>
            <dt class="col-sm-5">Credibled Cost</dt>
            <dd class="col-sm-7">${{ number_format($check->credibled_amount_cents / 100, 2) }}</dd>
            <dt class="col-sm-5">Margin (pre-tax)</dt>
            <dd class="col-sm-7">${{ number_format($check->margin_cents / 100, 2) }}</dd>
            <dt class="col-sm-5">Paid At</dt>
            <dd class="col-sm-7">{{ optional($check->paid_at)->format('d M Y, g:i A') ?? '—' }}</dd>
            <dt class="col-sm-5">Stripe Session</dt>
            <dd class="col-sm-7 text-break"><small>{{ $check->stripe_checkout_session_id ?? '—' }}</small></dd>
            <dt class="col-sm-5">Payment Intent</dt>
            <dd class="col-sm-7 text-break"><small>{{ $check->stripe_payment_intent_id ?? '—' }}</small></dd>
            @if($check->receipt_url)
              <dt class="col-sm-5">Receipt</dt>
              <dd class="col-sm-7"><a href="{{ $check->receipt_url }}" target="_blank" rel="noopener noreferrer">Stripe receipt</a></dd>
            @endif
            @if($check->failure_message)
              <dt class="col-sm-5">Payment Failure</dt>
              <dd class="col-sm-7 text-danger">{{ $check->failure_message }}</dd>
            @endif
            <dt class="col-sm-5">Client IP</dt>
            <dd class="col-sm-7">{{ $check->client_ip }}</dd>
          </dl>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card mb-3">
        <div class="card-header"><strong>Credibled</strong></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-5">Status</dt>
            <dd class="col-sm-7"><span class="badge badge-{{ $bClass }}">{{ $bText }}</span></dd>
            <dt class="col-sm-5">Application Status</dt>
            <dd class="col-sm-7">{{ $check->credibled_status ?? '—' }}</dd>
            <dt class="col-sm-5">Result</dt>
            <dd class="col-sm-7">{{ $check->credibled_result ?? '—' }}</dd>
            <dt class="col-sm-5">Check UUID</dt>
            <dd class="col-sm-7 text-break"><small>{{ $check->credibled_check_uuid ?? '—' }}</small></dd>
            <dt class="col-sm-5">Check Type UUID</dt>
            <dd class="col-sm-7 text-break"><small>{{ $check->credibled_check_type_uuid ?? '—' }}</small></dd>
            <dt class="col-sm-5">Tenant Link</dt>
            <dd class="col-sm-7 text-break">
              @if($check->credibled_application_url)
                <a href="{{ $check->credibled_application_url }}" target="_blank" rel="noopener noreferrer">Open candidate link</a>
              @else — @endif
            </dd>
            <dt class="col-sm-5">Submitted</dt>
            <dd class="col-sm-7">{{ optional($check->submitted_at)->format('d M Y, g:i A') ?? '—' }}</dd>
            <dt class="col-sm-5">Completed</dt>
            <dd class="col-sm-7">{{ optional($check->completed_at)->format('d M Y, g:i A') ?? '—' }}</dd>
            <dt class="col-sm-5">Last Status Check</dt>
            <dd class="col-sm-7">{{ optional($check->status_checked_at)->format('d M Y, g:i A') ?? '—' }}</dd>
          </dl>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header"><strong>Parties</strong></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-5">Landlord</dt>
            <dd class="col-sm-7">{{ $landlord?->name ?? '—' }} <small class="text-muted">{{ $landlord?->landlord_id }}</small><br><small>{{ $landlord?->email }}</small></dd>
            <dt class="col-sm-5">Tenant</dt>
            <dd class="col-sm-7">{{ $tenant?->name ?? '—' }} <small class="text-muted">{{ $tenant?->tenant_id }}</small><br><small>{{ $tenant?->email }}</small></dd>
            <dt class="col-sm-5">Application</dt>
            <dd class="col-sm-7">
              @if($application)
                <a href="{{ route('admin.applications.show', $application->id) }}">{{ $application->application_id ?: '#' . $application->id }}</a>
              @else #{{ $check->application_id }} @endif
            </dd>
            <dt class="col-sm-5">Property</dt>
            <dd class="col-sm-7">{{ $application?->property?->property_title ?? '—' }} <small class="text-muted">{{ $application?->property?->property_identifier }}</small></dd>
          </dl>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
