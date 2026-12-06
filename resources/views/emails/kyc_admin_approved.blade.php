@extends('emails.layouts.base')

@php
  $subject    = $subject ?? "Your KYC verification has been approved – " . config('app.name', 'AssuredRent');
  $heading    = $heading ?? "Congratulations, {$user->display_name}!";
  $subheading = $subheading ?? 'Your KYC verification has been approved.';
  $actionUrl  = $actionUrl ?? route('tenant.properties.index');
  $actionText = $actionText ?? 'Browse Properties';
  $preheader  = $preheader ?? 'Your KYC verification has been approved. You can now view and apply for properties.';
@endphp

@section('heading', $heading)
@section('subheading', $subheading)

@section('content')
  <table width="100%" role="presentation" style="margin:16px 0;">
    <tr>
      <td style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:16px;font-size:14px;color:#166534;">
        <strong>KYC Status:</strong> Approved<br>
        <strong>Approved on:</strong> {{ $kyc->completed_at ? $kyc->completed_at->format('d M Y H:i') : now()->format('d M Y H:i') }}
      </td>
    </tr>
  </table>

  <p style="margin:0 0 20px;font-size:15px;color:#374151;">
    Your identity has been successfully verified. You now have full access to all {{ ($user->role ?? 'tenant') === 'landlord' ? 'landlord' : 'tenant' }} features.
  </p>

  <p style="margin:24px 0 0;font-size:14px;color:#374151;">
    Thanks,<br>{{ config('app.name', 'AssuredRent') }}
  </p>
@endsection