@extends('emails.layouts.base')

@section('heading')
  Background Check Payment — Admin Notification
@endsection

@section('subheading')
  A payment has been completed.<br>
  <strong>Landlord:</strong> {{ $landlordName }} ({{ $landlordIdText }})<br>
  <strong>Tenant:</strong> {{ $tenantName }} ({{ $tenantIdText }})<br>
  <strong>Application ID:</strong> {{ $applicationIdText }}<br>
  <strong>Property ID:</strong> {{ $propertyIdentifierText }}
@endsection

@section('content')
  <table width="100%" role="presentation" style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#111827;">
    <tr>
      <td style="padding:0 0 12px 0;">
        <strong>Invoice Date:</strong> {{ $invoiceDate }}<br>
        <strong>Invoice No:</strong> {{ $invoiceNo }}<br>
        <strong>Order ID:</strong> {{ $orderId }}
      </td>
    </tr>
  </table>

  {{-- Transaction details (same table as landlord copy) --}}
  @include('emails.background_check._invoice_table')

<!--   @isset($receiptUrl)
    <p class="muted" style="margin:8px 0 0 0;font-size:12px;color:#6b7280;">
      View Stripe receipt using the button below.
    </p>
  @endisset -->

  <p style="margin:16px 0 0 0;">— AssuredRent System</p>
@endsection
