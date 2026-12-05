@extends('layouts.admin')
@section('title', $data['subject'] ?? 'Invoice')

@section('content')
<style>
@media print {
  /* Hide all buttons, links, and navigation elements */
  .btn,
  a,
  nav,
  .navbar,
  .footer,
  .card-header,
  .d-flex.justify-content-between,
  [onclick],
  [role="button"] {
    display: none !important;
  }

  /* Remove card borders and shadows for cleaner print */
  .card {
    border: none !important;
    box-shadow: none !important;
  }

  /* Adjust layout for print */
  body {
    background: #fff !important;
  }

  .container {
    width: 100%;
    max-width: 100%;
  }
}
</style>

<div class="container">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="far fa-file-alt mr-2"></i> {{ $data['subject'] ?? 'Invoice' }}</h4>
    <div>
      <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">
        <i class="fas fa-print mr-1"></i> Print
      </button>
      <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-light">
        <i class="fas fa-arrow-left mr-1"></i> Back to Transactions
      </a>
    </div>
  </div>

  {{-- Context --}}
  <div class="card mb-3">
    <div class="card-body">
      <div class="row">
        <div class="col-md-4 mb-2">
          <div class="small text-muted">Landlord</div>
          <div>{{ $data['landlordName'] ?? 'Landlord' }}</div>
          <div class="text-muted">{{ $data['landlordEmail'] ?? '' }}</div>
        </div>
        <div class="col-md-4 mb-2">
          <div class="small text-muted">Property</div>
          <div>{{ $data['propertyIdent'] ?? '—' }}</div>
        </div>
        <div class="col-md-4 mb-2">
          <div class="small text-muted">Status</div>
          @if(($data['status'] ?? '') === 'succeeded')
            <span class="badge badge-success">Paid</span>
          @elseif(($data['status'] ?? '') === 'failed')
            <span class="badge badge-danger">Failed</span>
          @else
            <span class="badge badge-secondary">{{ ucfirst($data['status'] ?? '—') }}</span>
          @endif
        </div>
      </div>
    </div>
  </div>

  {{-- Invoice --}}
  <div class="card form-card">
    <div class="card-body">
      <h5 class="mb-1">Payment Receipt / Invoice</h5>
      <p class="text-muted mb-3">Hello {{ $data['landlordName'] }}, the invoice is below.</p>

      <div class="mb-3">
        <strong>Invoice Date:</strong> {{ $data['invoiceDate'] }}<br>
        <strong>Invoice No:</strong> {{ $data['invoiceNo'] }}<br>
        <strong>Order ID:</strong> {{ $data['orderId'] }}
      </div>

      @include('emails.background_check._invoice_table', $data)

      <p class="mt-3">This invoice has been paid with: {{ $data['paidWith'] }}</p>
      {{-- add/update by tanmay das 29-07-26: short static line instead of the full $data['issuerLine']
           (company legal name + address), directly above the Stripe receipt button --}}
      <p class="mt-2 text-muted">Invoice issued by AssuredRent</p>

      @if(!empty($data['receiptUrl']))
        <a target="_blank" href="{{ $data['receiptUrl'] }}" class="btn btn-outline-secondary">
          View Stripe Receipt
        </a>
      @endif
    </div>
  </div>

</div>
@endsection
