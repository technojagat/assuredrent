@extends('emails.layouts.base')

@section('heading', $heading)

{{-- add/update by tanmay das 27-10-26: blue banner header naming the outcome ("Application Approved" when the admin
     approves); the greeting moves into the content because the layout hides the plain heading with a banner set --}}
@php
  $bannerStatus = strtolower(trim((string) $newStatus));
  $bannerTitle  = match (true) {
      str_starts_with($bannerStatus, 'approv') => 'Application Approved',
      str_starts_with($bannerStatus, 'reject') => 'Application Rejected',
      default                                   => 'Application Status Updated',
  };
@endphp
@section('banner', $bannerTitle)

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    The status of your profile application has been updated by the AssuredRent Admin team.
  </p>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Application Details:</strong></p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Application ID</td>
      <td style="padding:6px 0;"><strong>{{ $applicationId }}</strong></td>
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
  </table>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    👉 You can log in anytime to view the full details of your application:
    <a href="{{ $portalUrl }}">{{ $portalUrl }}</a>
  </p>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    If you believe this update is incorrect or if you have any questions, please reach out to our support team at
    <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
  </p>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Thank you for using AssuredRent to find your next home.
  </p>

  <p style="margin:8px 0 0;font-size:14px;line-height:1.6;">
    Best regards,<br>
    The AssuredRent Team
  </p>
@endsection
