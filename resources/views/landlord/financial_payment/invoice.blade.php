@extends('layouts.admin')

@section('title', $data['subject'] ?? 'Invoice')

@section('content')

<style>
  /* .invoice-wrapper {
    max-width: 900px;
    margin: 10px auto;
  } */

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

    body {
      background: #fff !important;
    }

    .btn,
    nav,
    .navbar,
    .footer,
    .breadcrumb,
    .card-header,
    .main-header,
    .main-sidebar,
    .content-header,
    .d-print-none {
      display: none !important;
    }

    .content-wrapper,
    .container,
    .container-fluid {
      margin: 0 !important;
      padding: 0 !important;
      width: 100% !important;
      max-width: 100% !important;
    }

    .invoice-card {
      border: none !important;
      box-shadow: none !important;
    }

    a {
      text-decoration: none !important;
      color: #000 !important;
    }
  }
</style>

<div class="container invoice-wrapper">

  <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">

    <h3 class="mb-0">
      <i class="far fa-file-alt mr-2"></i>
      {{ $data['subject'] ?? 'Invoice' }}
    </h3>

    <div>

      <button onclick="window.print()" class="btn btn-outline-primary">
        <i class="fas fa-print mr-1"></i>
        Print
      </button>

      {{-- add/update by tanmay das 31-07-26: was route('landlord.payments.index'), which
           collided with the background-check payments listing route name --}}
      <a href="{{ $data['backUrl'] ?? route('landlord.financial.payments.index') }}"
        class="btn btn-outline-secondary">

        <i class="fas fa-arrow-left mr-1"></i>
        Back

      </a>

    </div>

  </div>

  <div class="invoice-card p-5">

    <div class="row invoice-header">

      <div class="col-md-6">

        <h2 class="invoice-title">
          INVOICE
        </h2>

        <h5 class="mt-3 mb-1">
          {{ config('app.name') }}
        </h5>

        <div class="text-muted">
          {{ $data['issuerLine'] }}
        </div>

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

        <h6 class="text-uppercase text-muted">
          Bill To
        </h6>

        <strong>{{ $data['landlordName'] }}</strong>

      </div>

    </div>

    <table class="table table-bordered table-invoice">

      <thead>

        <tr>

          <th>Description</th>
          <th width="100" class="text-center">Qty</th>
          <th width="140" class="text-right">Price</th>
          <th width="140" class="text-right">Amount</th>

        </tr>

      </thead>

      <tbody>

        <tr>

          <td>
            {{-- add/update by tanmay das 11-12-26: description/back link overridable so the criminal record check invoice reuses this page --}}
            {{ $data['itemDescription'] ?? 'Tenant Income Verification Service Fee' }}
            <br>
            <small class="text-muted">
              Tenant: {{ $data['tenantName'] }}
            </small>
          </td>

          <td class="text-center">
            {{ $data['qty'] }}
          </td>

          <td class="text-right">
            ${{ $data['price'] }}
          </td>

          <td class="text-right">
            ${{ $data['subtotal'] }}
          </td>

        </tr>

      </tbody>

    </table>

    <div class="row justify-content-end">

      <div class="col-md-4">

        <table class="table total-table">

          <tr>

            <td>Subtotal</td>

            <td class="text-right">
              ${{ $data['subtotal'] }}
            </td>

          </tr>

          <tr>

            {{-- add/update by tanmay das 31-07-26: label/rate now come from the rental
                 property's province via CanadaTaxService, instead of hardcoded "HST" --}}
            <td>
              {{ $data['taxLabel'] ?? 'HST' }} ({{ $data['taxRatePct'] ?? $data['hstRatePct'] }}%)
            </td>

            <td class="text-right">
              ${{ $data['hst'] }}
            </td>

          </tr>

          {{-- add/update by tanmay das 31-07-26: PST/QST/RST row, only rendered for
               provinces that levy one on top of GST/HST (e.g. BC, Quebec, Manitoba, Saskatchewan) --}}
          @if(!empty($data['pstLabel']) && !empty($data['pstAmount']) && $data['pstAmount'] != '0.00')
          <tr>

            <td>
              {{ $data['pstLabel'] }} ({{ $data['pstRatePct'] }}%)
            </td>

            <td class="text-right">
              ${{ $data['pstAmount'] }}
            </td>

          </tr>
          @endif

          <tr>

            <td>Total</td>

            <td class="text-right">
              ${{ $data['total'] }}
            </td>

          </tr>

        </table>

      </div>

    </div>

    <hr>

    <p class="mb-2">

      <strong>Payment Status:</strong>

      <span class="badge badge-success">
        Paid
      </span>

    </p>

    <p class="mb-4">

      <strong>Payment Method:</strong>

      {{ $data['paidWith'] }}

    </p>

    @if(!empty($data['receiptUrl']))

    <div class="d-print-none">

      <a href="{{ $data['receiptUrl'] }}"
        target="_blank"
        class="btn btn-outline-dark">

        <i class="fas fa-external-link-alt mr-1"></i>

        View Stripe Receipt

      </a>

    </div>

    @endif

  </div>

</div>

@endsection
