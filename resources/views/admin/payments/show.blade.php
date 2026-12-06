@extends('layouts.admin')
@section('title','Transaction Details')

@section('content')
<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">
      <i class="far fa-eye mr-2"></i> Transaction Details
      <small class="text-muted">#{{ $payment->invoice_no }}</small>
    </h4>
    <div>
      <a href="{{ route('admin.payments.invoice.show', $payment) }}" class="btn btn-sm btn-outline-secondary">
        <i class="far fa-file-alt mr-1"></i> View Invoice
      </a>
      <a href="{{ url()->previous() }}" class="btn btn-sm btn-light">
        <i class="fas fa-arrow-left mr-1"></i> Back
      </a>
    </div>
  </div>

  {{-- Nav Tabs --}}
  <ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item">
      <a class="nav-link active" data-toggle="tab" href="#summary" role="tab"> <i class="fas fa-file-alt"></i> Summary</a>
    </li>
    <li class="nav-item">
      <a class="nav-link" data-toggle="tab" href="#parties" role="tab"><i class="fas fa-users"></i> Parties</a>
    </li>
    <li class="nav-item">
      <a class="nav-link" data-toggle="tab" href="#stripe" role="tab"><i class="fab fa-stripe-s"></i> Stripe</a>
    </li>
    @if($payment->failure_code || $payment->failure_message)
      <li class="nav-item">
        <a class="nav-link" data-toggle="tab" href="#failure" role="tab">  <i class="fas fa-exclamation-triangle text-danger"></i> Failure</a>
      </li>
    @endif
 	<!-- <li class="nav-item">
      <a class="nav-link" data-toggle="tab" href="#payload" role="tab"> <i class="fas fa-code"></i> Raw Payload</a>
    </li>  -->
  </ul>

  <div class="tab-content">
    {{-- Summary --}}
    <div class="tab-pane fade show active" id="summary" role="tabpanel">
      <div class="card mb-3">
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">Status</dt>
            <dd class="col-sm-8">
              @if($payment->status === 'succeeded')
                <span class="badge badge-success">Paid</span>
              @elseif($payment->status === 'failed')
                <span class="badge badge-danger">Failed</span>
              @else
                <span class="badge badge-secondary">{{ ucfirst($payment->status) }}</span>
              @endif
            </dd>

            <dt class="col-sm-4">Invoice No</dt>
            <dd class="col-sm-8">{{ $payment->invoice_no }}</dd>

            <dt class="col-sm-4">Transaction No</dt>
            <dd class="col-sm-8">{{ $payment->txn_no }}</dd>

            <dt class="col-sm-4">Amount</dt>
            <dd class="col-sm-8">${{ number_format($payment->amount_cents/100,2) }} {{ strtoupper($payment->currency) }}</dd>

            <dt class="col-sm-4">Entry Type</dt>
            <dd class="col-sm-8">{{ $payment->entry_type }}</dd>

            <dt class="col-sm-4">Paid At</dt>
            <dd class="col-sm-8">{{ optional($payment->paid_at)->toDayDateTimeString() ?: '—' }}</dd>

            <dt class="col-sm-4">Client IP</dt>
            <dd class="col-sm-8">{{ $payment->client_ip ?: '—' }}</dd>
          </dl>
        </div>
      </div>
    </div>

    {{-- Parties --}}
    <div class="tab-pane fade" id="parties" role="tabpanel">
      <div class="card mb-3">
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">Landlord</dt>
            <dd class="col-sm-8">
              {{ $landlord?->name ?? '—' }}<br>
              <small class="text-muted">
                ID: {{ $landlord?->landlord_id ?? '—' }} &middot; {{ $landlord?->email ?? '—' }}
              </small>
            </dd>

            <dt class="col-sm-4">Tenant</dt>
            <dd class="col-sm-8">{{ $tenant?->name ?? '—' }}<br/>
              <small class="text-muted">
                ID: {{ $tenant?->tenant_id ?? '—' }} &middot; {{ $tenant?->email ?? '—' }}
              </small>
            </dd>

            <dt class="col-sm-4">Application</dt>
            <dd class="col-sm-8">
              <span class="application-no">{{ $application?->application_id ?? $application?->id ?? '—' }}</span>
            </dd>

            <dt class="col-sm-4">Property</dt>
            <dd class="col-sm-8">
              <span class="property-name">{{ optional($application?->property)->property_title ?? '—' }}</span> ({{ optional($application?->property)->property_identifier ?? '—' }})
            </dd>
          </dl>
        </div>
      </div>
    </div>

    {{-- Stripe --}}
    <div class="tab-pane fade" id="stripe" role="tabpanel">
      <div class="card mb-3">
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-3">Checkout Session</dt>
            <dd class="col-sm-9">{{ $payment->stripe_checkout_session_id ?? '—' }}</dd>

            <dt class="col-sm-3">Payment Intent</dt>
            <dd class="col-sm-9">{{ $payment->stripe_payment_intent_id ?? '—' }}</dd>

            <dt class="col-sm-3">Charge</dt>
            <dd class="col-sm-9">{{ $payment->stripe_charge_id ?? '—' }}</dd>

            <dt class="col-sm-3">Balance Txn</dt>
            <dd class="col-sm-9">{{ $payment->stripe_balance_txn_id ?? '—' }}</dd>

            <dt class="col-sm-3">Payment Method</dt>
            <dd class="col-sm-9">{{ $payment->payment_method_type ?? '—' }}</dd>

            <dt class="col-sm-3">Receipt URL</dt>
            <dd class="col-sm-9">
              @if($payment->receipt_url)
                <a target="_blank" href="{{ $payment->receipt_url }}">Open Stripe Receipt</a>
              @else
                —
              @endif
            </dd>
          </dl>
        </div>
      </div>
    </div>

    {{-- Failure --}}
    @if($payment->failure_code || $payment->failure_message)
      <div class="tab-pane fade" id="failure" role="tabpanel">
        <div class="card mb-3">
          <div class="card-body">
            <dl class="row mb-0">
              <dt class="col-sm-3">Failure Code</dt>
              <dd class="col-sm-9">{{ $payment->failure_code ?? '—' }}</dd>

              <dt class="col-sm-3">Failure Message</dt>
              <dd class="col-sm-9">{{ $payment->failure_message ?? '—' }}</dd>
            </dl>
          </div>
        </div>
      </div>
    @endif

   <!--  <div class="tab-pane fade" id="payload" role="tabpanel">
      <div class="card mb-3">
        <div class="card-body">
          @if(is_array($payment->stripe_payload))
            <pre class="mb-0" style="white-space:pre-wrap;word-break:break-word;">{{ json_encode($payment->stripe_payload, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</pre>
          @else
            <span class="text-muted">—</span>
          @endif
        </div>
      </div>
    </div> -->
  </div>
</div>
@endsection
