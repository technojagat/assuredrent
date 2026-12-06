@extends('emails.layouts.base')

@section('heading', $heading)

@php
  $bannerStatus = strtolower(trim((string) $newStatus));
  $bannerTitle  = match (true) {
      str_starts_with($bannerStatus, 'approv') => 'Landlord Profile Approved',
      str_starts_with($bannerStatus, 'reject') => 'Landlord Profile Rejected',
      default                                   => 'Landlord Profile Status Updated',
  };
@endphp
@section('banner', $bannerTitle)

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    The status of your landlord profile has been updated by the AssuredRent Admin team.
  </p>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Profile Details:</strong></p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Landlord ID</td>
      <td style="padding:6px 0;"><strong>{{ $landlordCode }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Previous Status</td>
      <td style="padding:6px 0;"><strong>{{ $oldStatus }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">New Status</td>
      <td style="padding:6px 0;"><strong>{{ $newStatus }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Updated On</td>
      <td style="padding:6px 0;"><strong>{{ $updatedOn }}</strong></td>
    </tr>
    @if(!empty($adminNote) && str_starts_with($bannerStatus, 'reject'))
    <tr>
      <td style="padding:6px 0;width:200px;color:#991b1b;vertical-align:top;">Reason</td>
      <td style="padding:6px 0;color:#991b1b;"><strong>{{ $adminNote }}</strong></td>
    </tr>
    @endif
  </table>

  @if(str_starts_with($bannerStatus, 'approv'))
    <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
      Your landlord account is now approved! Please complete mandatory identity verification (KYC) to start listing properties:
      <a href="{{ $kycUrl }}">{{ $kycUrl }}</a>
    </p>
  @else
    <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
      Please log in to review the note and update your documents:
      <a href="{{ $portalUrl }}">{{ $portalUrl }}</a>
    </p>
  @endif

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    If you have any questions, please reach out to our support team at
    <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
  </p>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Best regards,<br>
    The AssuredRent Team
  </p>
@endsection
