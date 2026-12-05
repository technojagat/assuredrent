{{-- add/update by tanmay das 31-07-26 --}}
@extends('layouts.admin')

@section('title', $data['subject'] ?? 'Invoice')

@section('content')

<style>
  .invoice-card {
    background: #fff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, .05);
  }

  .invoice-header {
    border-bottom: 2px solid #e9ecef;
    padding-bottom: 10px;
    margin-bottom: 10px;
  }

  .invoice-title {
    font-size: 32px;
    font-weight: 700;
    letter-spacing: 1px;
    color: #343a40;
  }

  .invoice-meta td {
    padding: 3px 0;
    font-size: 14px;
  }

  .table-invoice th {
    background: #f8f9fa;
    font-weight: 600;
  }

  .total-table td {
    border: none;
    padding: 6px 0;
  }

  .total-table tr:last-child td {
    font-size: 18px;
    font-weight: 700;
    border-top: 2px solid #dee2e6;
    padding-top: 10px;
  }

  @media print {
    body { background: #fff !important; }

    .btn, nav, .navbar, .footer, .breadcrumb, .card-header,
    .main-header, .main-sidebar, .content-header, .d-print-none {
      display: none !important;
    }

    .content-wrapper, .container, .container-fluid {
      margin: 0 !important;
      padding: 0 !important;
      width: 100% !important;
      max-width: 100% !important;
    }

    .invoice-card { border: none !important; box-shadow: none !important; }
    a { text-decoration: none !important; color: #000 !important; }
  }
</style>

<div class="container invoice-wrapper">

  <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
    <h3 class="mb-0">
      <i class="far fa-file-alt mr-2"></i>
      {{ $data['subject'] ?? 'Invoice' }}
    </h3>

    <div>
      {{-- add/update by tanmay das 31-07-26: matched to admin/payments/invoice.blade.php
           (the background-check sibling invoice page) — same button size/style and
           "Back to Transactions" wording, linking to the merged transactions list. --}}
      <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">
        <i class="fas fa-print mr-1"></i> Print
      </button>

      <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-light">
        <i class="fas fa-arrow-left mr-1"></i> Back to Transactions
      </a>
    </div>
  </div>

  {{-- Context --}}
  <div class="card mb-3 d-print-none">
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

  <div class="invoice-card p-5">

    <div class="row invoice-header">
      <div class="col-md-6">
        <h2 class="invoice-title">INVOICE</h2>

        <h5 class="mt-3 mb-1">{{ config('app.name') }}</h5>

        <div class="text-muted">{{ $data['issuerLine'] }}</div>
      </div>

      <div class="col-md-6 text-md-right">
        <table class="invoice-meta ml-md-auto">
          <tr>
            <td><strong>Invoice #</strong></td>
            <td class="pl-3">{{ $data['invoiceNo'] }}</td>
          </tr>
          <tr>
            <td><strong>Date</strong></td>
            <td class="pl-3">{{ $data['invoiceDate'] }}</td>
          </tr>
          <tr>
            <td><strong>Order ID</strong></td>
            <td class="pl-3">{{ $data['orderId'] }}</td>
          </tr>
        </table>
      </div>
    </div>

    <div class="row mb-4">
      <div class="col-md-6">
        <h6 class="text-uppercase text-muted">Bill To</h6>
        <strong>{{ $data['landlordName'] }}</strong>
      </div>
    </div>

    @include('emails.bank_verification.partials._invoice_table', $data)

    <hr>

    <p class="mb-2">
      <strong>Payment Status:</strong>
      @if(($data['status'] ?? '') === 'succeeded')
        <span class="badge badge-success">Paid</span>
      @else
        <span class="badge badge-secondary">{{ ucfirst($data['status'] ?? '—') }}</span>
      @endif
    </p>

    <p class="mb-4">
      <strong>Payment Method:</strong>
      {{ $data['paidWith'] }}
    </p>

    @if(!empty($data['receiptUrl']))
      <div class="d-print-none">
        <a href="{{ $data['receiptUrl'] }}" target="_blank" class="btn btn-outline-dark">
          <i class="fas fa-external-link-alt mr-1"></i> View Stripe Receipt
        </a>
      </div>
    @endif

  </div>

</div>
@endsection
