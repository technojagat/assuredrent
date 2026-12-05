@extends('emails.layouts.base')

{{-- add/update by tanmay das 06-10-26: tenant uploaded the signed agreement --}}
@section('heading', $heading)

{{-- add/update by tanmay das 28-10-26: blue banner header; the greeting moves into the content because the layout
     hides the plain heading whenever a banner is set --}}
@section('banner')
  Signed Agreement Received
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    <strong>{{ $tenantName }}</strong> has signed and uploaded the rental agreement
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

  @if($hasAttachment)
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">The signed copy is attached to this email.</p>
  @endif

  <p style="margin:0 0 6px 0;font-size:14px;line-height:1.6;"><strong>Next step:</strong></p>
  <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">
    Review the signed agreement. If everything is in order, generate the agreement number from the tenant&rsquo;s card on the
    applicants page. That approves this tenant and marks the property as rented out.
  </p>

  @if(!empty($reviewUrl))
  <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">
    <a href="{{ $reviewUrl }}" style="display:inline-block;padding:10px 18px;background:#1c79c7;color:#ffffff;text-decoration:none;border-radius:6px;">Review &amp; generate agreement number</a>
  </p>
  @endif

  <p style="margin:0;font-size:13px;line-height:1.6;color:#6b7280;">
    Questions? Write to {{ $supportEmail }} and the AssuredRent team will help.
  </p>
@endsection
