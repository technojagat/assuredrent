@extends('emails.layouts.base')

@php
  $subject    = $subject ?? "Update on your KYC verification – " . config('app.name', 'AssuredRent');
  $heading    = $heading ?? "Update on your KYC verification, {$user->display_name}";
  $subheading = $subheading ?? 'We’re sorry — your KYC verification was rejected.';
  $actionUrl  = $actionUrl ?? route('tenant.kyc.start');
  $actionText = $actionText ?? 'Try Again';
  $preheader  = $preheader ?? 'Your KYC verification was rejected. Review the reason and start a new verification.';
@endphp

@section('heading', $heading)
@section('subheading', $subheading)

@section('content')
  <table width="100%" role="presentation" style="margin:16px 0;">
    <tr>
      <td style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:16px;font-size:14px;color:#991b1b;">
        <strong>KYC Status:</strong> Rejected<br>
        <strong>Reason:</strong><br>{{-- add/update by tanmay das 28-10-26: also sent for automatic name-match rejections --}}
        {{ $reason ?: 'No reason specified.' }}
      </td>
    </tr>
  </table>

  <p style="margin:0 0 20px;font-size:15px;color:#374151;">
    Please log in and start a new verification with valid documents.
  </p>

  <p style="margin:24px 0 0;font-size:14px;color:#374151;">
    Thanks,<br>{{ config('app.name', 'AssuredRent') }}
  </p>
@endsection