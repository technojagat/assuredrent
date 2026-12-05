@extends('emails.layouts.base')

{{-- add/update by tanmay das 06-10-26: tenant uploaded the move-in inspection report --}}
@section('heading', $heading)

{{-- add/update by tanmay das 28-10-26: blue banner header; the greeting moves into the content because the layout
     hides the plain heading whenever a banner is set --}}
@section('banner')
  Move-in Inspection Report Received
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    <strong>{{ $tenantName }}</strong> has uploaded the completed move-in inspection report
    @if(!empty($propertyTitle)) for <strong>{{ $propertyTitle }}</strong>@endif.
  </p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Application No.</td>
      <td style="padding:6px 0;"><strong>{{ $applicationNo }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Tenant</td>
      <td style="padding:6px 0;">{{ $tenantName }}</td>
    </tr>
    @if(!empty($moveInDate))
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Move-in date</td>
      <td style="padding:6px 0;">{{ $moveInDate }}</td>
    </tr>
    @endif
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Uploaded</td>
      <td style="padding:6px 0;">{{ $uploadedAt }}</td>
    </tr>
  </table>

  @if(!empty($consentPoints))
  <p style="margin:0 0 6px 0;font-size:14px;line-height:1.6;"><strong>The tenant confirmed:</strong></p>
  <div style="margin:0 0 16px 0;padding:10px 14px;border-left:3px solid #10b981;background:#f0fdf4;font-size:14px;line-height:1.6;">
    @foreach($consentPoints as $point)
      <p style="margin:0 0 6px 0;">&#10003; {{ $point }}</p>
    @endforeach
  </div>
  @endif

  @if($hasAttachment)
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">The inspection report is attached to this email.</p>
  @endif

  <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">
    Please review the report and keep it with the tenancy records. You can also see it in the tenant&rsquo;s Move-in Checklist.
  </p>

  @if(!empty($reviewUrl))
  <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">
    <a href="{{ $reviewUrl }}" style="display:inline-block;padding:10px 18px;background:#1c79c7;color:#ffffff;text-decoration:none;border-radius:6px;">Open Move-in Checklist</a>
  </p>
  @endif

  <p style="margin:0;font-size:13px;line-height:1.6;color:#6b7280;">
    Questions? Write to {{ $supportEmail }} and the AssuredRent team will help.
  </p>
@endsection
