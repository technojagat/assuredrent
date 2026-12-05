{{-- add/update by tanmay das 01-07-26 --}}
@extends('emails.layouts.base')

@section('banner')
  Background Check — Pending
@endsection

@section('subheading')
  Application <strong>{{ $applicationIdText }}</strong> has a new payment/background-check status.
@endsection

@section('content')
  <table width="100%" role="presentation" style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#111827;">
    <tr>
      <td style="padding:6px 0;border-bottom:1px solid #e5e7eb;"><strong>Landlord</strong></td>
      <td style="padding:6px 0;border-bottom:1px solid #e5e7eb;">{{ $landlordName }}</td>
    </tr>
    <tr>
      <td style="padding:6px 0;border-bottom:1px solid #e5e7eb;"><strong>Tenant</strong></td>
      <td style="padding:6px 0;border-bottom:1px solid #e5e7eb;">{{ $tenantName }}</td>
    </tr>
    <tr>
      <td style="padding:6px 0;border-bottom:1px solid #e5e7eb;"><strong>Application ID</strong></td>
      <td style="padding:6px 0;border-bottom:1px solid #e5e7eb;">{{ $applicationIdText }}</td>
    </tr>
    <tr>
      <td style="padding:6px 0;border-bottom:1px solid #e5e7eb;"><strong>Payment Status</strong></td>
      <td style="padding:6px 0;border-bottom:1px solid #e5e7eb;">{{ ucfirst($paymentStatus) }}</td>
    </tr>
    <tr>
      <td style="padding:6px 0;border-bottom:1px solid #e5e7eb;"><strong>Background Check Status</strong></td>
      <td style="padding:6px 0;border-bottom:1px solid #e5e7eb;">{{ ucfirst($backgroundCheckStatus ?: 'pending') }}</td>
    </tr>
    <tr>
      <td style="padding:6px 0;"><strong>Invoice No</strong></td>
      <td style="padding:6px 0;">{{ $invoiceNo }}</td>
    </tr>
    <tr>
      <td style="padding:6px 0;"><strong>Order ID</strong></td>
      <td style="padding:6px 0;">{{ $orderId }}</td>
    </tr>
  </table>

  <p style="margin:16px 0 0 0;">— AssuredRent System</p>
@endsection
