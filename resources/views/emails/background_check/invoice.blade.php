@extends('emails.layouts.base')

@section('banner')
  {{ $heading ?? 'Payment Receipt / Invoice' }}
@endsection

@section('subheading')
  Hello {{ $landlordName }},<br>
  Your invoice for order ID <strong>{{ $orderId }}</strong> is as follows.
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

  @include('emails.background_check._invoice_table')

  <p style="margin:16px 0 0 0;font-size:12px;color:#6b7280;">
    {{ $issuerLine }}
  </p>

  <p style="margin:16px 0 0 0;">This invoice has been paid with: {{ $paidWith }}</p>

  @isset($receiptUrl)
    <p class="muted" style="margin:8px 0 0 0;font-size:12px;color:#6b7280;">
      You can also view the Stripe receipt using the button below.
    </p>
  @endisset

  <p>
    <strong>Note: </strong>Your payment has been successfully processed. Thank you for your payment. Our administration team will review your submission and get back to you within 3 business days with the next steps.
  </p>
  <p style="margin:16px 0 0 0;">Best regards,<br>AssuredRent</p>
@endsection
