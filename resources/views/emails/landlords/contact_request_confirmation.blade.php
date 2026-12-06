@extends('emails.layouts.base')

{{-- add/update by tanmay das 29-09-26 --}}
@section('heading', $heading)

{{-- add/update by tanmay das 28-10-26: blue banner header; the greeting moves into the content because the layout
     hides the plain heading whenever a banner is set --}}
@section('banner')
  Contact Info Request Sent
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    You have agreed to all of the terms below and requested the contact details of
    <strong>{{ $tenantName }}</strong>. The tenant has been notified of your request.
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
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Tenant</td>
      <td style="padding:6px 0;">{{ $tenantName }}</td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Requested on</td>
      <td style="padding:6px 0;">{{ $requestedAt }}</td>
    </tr>
  </table>

  @if(!empty($points))
  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Terms you agreed to</strong></p>
  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 16px 0;font-size:14px;border:1px solid #e5e7eb;">
    @foreach($points as $point)
    <tr>
      <td style="padding:10px 12px;{{ $loop->last ? '' : 'border-bottom:1px solid #e5e7eb;' }}vertical-align:top;width:24px;color:#16a34a;">&#10003;</td>
      <td style="padding:10px 12px 10px 0;{{ $loop->last ? '' : 'border-bottom:1px solid #e5e7eb;' }}">
        <strong>{{ $point['label'] }}</strong>
        @if(!empty($point['description']))
        <br><span style="color:#6b7280;">{{ $point['description'] }}</span>
        @endif
      </td>
    </tr>
    @endforeach
  </table>
  @endif

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    If you did not make this request, please contact us at
    <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
  </p>
@endsection
