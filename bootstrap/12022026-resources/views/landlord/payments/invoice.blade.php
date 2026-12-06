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
      <a href="{{ route('landlord.payments.index') }}" class="btn btn-sm btn-light">
        <i class="fas fa-arrow-left mr-1"></i> Back to Transactions
      </a>
    </div>
  </div>

  <div class="card form-card">
    <div class="card-body">
      {{-- Mirror the landlord email layout --}}
      <h5 class="mb-1">Payment Receipt / Invoice</h5>
      <p class="text-muted mb-3">Hello {{ $data['landlordName'] }}, your invoice is below.</p>

      <div class="mb-3">
        <strong>Invoice Date:</strong> {{ $data['invoiceDate'] }}<br>
        <strong>Invoice No:</strong> {{ $data['invoiceNo'] }}<br>
        <strong>Order ID:</strong> {{ $data['orderId'] }}
      </div>

      {{-- Reuse the invoice table partial used by emails --}}
      @include('emails.background_check._invoice_table', $data)

      <p class="mt-3 text-muted">{{ $data['issuerLine'] }}</p>
      <p class="mt-2">This invoice has been paid with: {{ $data['paidWith'] }}</p>

      @if(!empty($data['receiptUrl']))
        <a target="_blank" href="{{ $data['receiptUrl'] }}" class="btn btn-outline-secondary">
          View Stripe Receipt
        </a>
      @endif
    </div>
  </div>

</div>
@endsection
