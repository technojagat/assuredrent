@extends('emails.layouts.base')

@section('heading', $heading)

@section('content')
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    There is an update on your rental application.
  </p>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Application Details:</strong></p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:220px;color:#6b7280;">Property</td>
      <td style="padding:6px 0;"><strong>{{ $propertyLine }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:220px;color:#6b7280;">Tenant</td>
      <td style="padding:6px 0;"><strong>{{ $tenantName }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:220px;color:#6b7280;">Landlord</td>
      <td style="padding:6px 0;"><strong>{{ $landlordName }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:220px;color:#6b7280;">Application ID</td>
      <td style="padding:6px 0;"><strong>{{ $applicationId }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:220px;color:#6b7280;">Agreement ID</td>
      <td style="padding:6px 0;"><strong>{{ $agreementId }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:220px;color:#6b7280;">Final Move-in Date</td>
      <td style="padding:6px 0;"><strong>{{ $finalMoveDate }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:220px;color:#6b7280;">Agreement Date</td>
      <td style="padding:6px 0;"><strong>{{ $agreementDate }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:220px;color:#6b7280;">Submitted On</td>
      <td style="padding:6px 0;"><strong>{{ $submittedOn }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:220px;color:#6b7280;">Status</td>
      <td style="padding:6px 0;"><strong>{{ $status }}</strong></td>
    </tr>
  </table>

  @if(!empty($log?->remarks))
    <div style="margin:12px 0;padding:14px;border:1px solid #e5e7eb;border-radius:10px;background:#f9fafb;font-size:14px;color:#111827;">
      {!! nl2br(e($log->remarks)) !!}
    </div>
  @endif

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    You can review and respond in the portal:
    <a href="{{ $portalUrl }}">{{ $portalUrl }}</a>
  </p>

  <p class="muted" style="margin:8px 0 0;font-size:12px;color:#6b7280;">
    Need help? Contact <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
  </p>
@endsection
