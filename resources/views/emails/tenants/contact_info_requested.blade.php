@extends('emails.layouts.base')

{{-- add/update by tanmay das 29-09-26: no landlord contact details on purpose -- name only --}}
@section('heading', $heading)

{{-- add/update by tanmay das 28-10-26: blue banner header; the greeting moves into the content because the layout
     hides the plain heading whenever a banner is set --}}
@section('banner')
  Contact Info Requested
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    The landlord of a property you applied to on <strong>AssuredRent</strong> has requested your contact info.
  </p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Application No.</td>
      <td style="padding:6px 0;"><strong>{{ $applicationNumber }}</strong></td>
    </tr>
    @if(!empty($propertyTitle))
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Property</td>
      <td style="padding:6px 0;">{{ $propertyTitle }}</td>
    </tr>
    @endif
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Landlord</td>
      <td style="padding:6px 0;">{{ $landlordName }}</td>
    </tr>
  </table>

  @if(!empty($applicationUrl))
  <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">
    <a href="{{ $applicationUrl }}" style="display:inline-block;padding:10px 18px;background:#1c79c7;color:#ffffff;text-decoration:none;border-radius:6px;">View your application</a>
  </p>
  @endif

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    If you have any questions about this request, reply to this email or contact us at
    <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
  </p>
@endsection
