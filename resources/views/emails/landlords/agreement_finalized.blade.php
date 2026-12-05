{{-- add/update by tanmay das 07-10-26: landlord -- confirmation of which tenant the final agreement is with --}}
@extends('emails.layouts.base')

@section('heading', $heading)

{{-- add/update by tanmay das 28-10-26: blue banner header; the greeting moves into the content because the layout
     hides the plain heading whenever a banner is set --}}
@section('banner')
  Final Agreement Confirmed
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    You generated the agreement ID for <strong>{{ $propertyTitle ?: 'your property' }}</strong>. The final agreement is with
    <strong>{{ $tenantName }}</strong>, and the property is now marked as rented out.
  </p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 16px 0;font-size:14px;">
    <tr><td style="padding:6px 0;width:170px;color:#6b7280;">Agreement ID</td><td style="padding:6px 0;"><strong>{{ $agreementNo }}</strong></td></tr>
    {{-- add/update by tanmay das 28-10-26: when it was generated, in the landlord's zone (same as the Agreement Date row) --}}
    @if(!empty($agreementDate))
    <tr><td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Agreement Date</td><td style="padding:6px 0;">{{ $agreementDate }}</td></tr>
    @endif
    <tr><td style="padding:6px 0;width:170px;color:#6b7280;">Tenant</td><td style="padding:6px 0;"><strong>{{ $tenantName }}</strong></td></tr>
    @if(!empty($tenantId))
    <tr><td style="padding:6px 0;width:170px;color:#6b7280;">Tenant ID</td><td style="padding:6px 0;">{{ $tenantId }}</td></tr>
    @endif
    <tr><td style="padding:6px 0;width:170px;color:#6b7280;">Application No.</td><td style="padding:6px 0;">{{ $applicationNo }}</td></tr>
    <tr><td style="padding:6px 0;width:170px;color:#6b7280;">Property</td><td style="padding:6px 0;">{{ $propertyTitle ?: '—' }}</td></tr>
    @if(!empty($moveInDate))
    <tr><td style="padding:6px 0;width:170px;color:#6b7280;">Move-in date</td><td style="padding:6px 0;">{{ $moveInDate }}</td></tr>
    @endif
  </table>

  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    The tenant has been emailed their agreement ID.
    @if($notified > 0)
      The other {{ $notified }} applicant{{ $notified === 1 ? '' : 's' }} for this property {{ $notified === 1 ? 'has' : 'have' }} been told the property is rented out.
    @endif
  </p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 18px 0;">
    <tr><td style="border-radius:8px;background:#13806b;">
      <a href="{{ $applicationUrl }}" target="_blank" rel="noopener"
         style="display:inline-block;padding:11px 26px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:8px;">View the application</a>
    </td></tr>
  </table>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Thank you,<br>
    The AssuredRent Team
  </p>
@endsection
