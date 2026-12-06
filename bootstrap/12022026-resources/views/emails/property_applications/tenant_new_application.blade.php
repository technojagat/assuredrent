@extends('emails.layouts.base')

@section('heading', $heading)

@section('content')
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Good news! A tenant has just submitted an application for one of your listed properties on <strong>AssuredRent</strong>.
  </p>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Application Details:</strong></p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Tenant Name</td>
      <td style="padding:6px 0;"><strong>{{ $tenantName }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Property Name</td>
      <td style="padding:6px 0;"><strong>{{ $propertyLine }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Application ID</td>
      <td style="padding:6px 0;"><strong>{{ $applicationId }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Submitted On</td>
      <td style="padding:6px 0;"><strong>{{ $submittedOn }}</strong></td>
    </tr>
  </table>

  <p style="margin:0 0 8px 0;font-size:14px;line-height:1.6;"><strong>👉 Next Steps:</strong></p>
  <ul style="margin:0 0 14px 20px;padding:0;font-size:14px;line-height:1.6;">
    <li>Log in to your account to review the tenant’s profile and application details.</li>
    <li>You may contact the tenant directly if additional information is needed.</li>
    <li>Once you’ve made a decision, you can update the application status from your dashboard.</li>
  </ul>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    You can review the application here:
    <a href="{{ $portalUrl }}">{{ $portalUrl }}</a>
  </p>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    If you need assistance, please reach out to our support team at
    <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
  </p>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Thank you for choosing AssuredRent to connect with potential tenants.
  </p>

  <p style="margin:8px 0 0;font-size:14px;line-height:1.6;">
    Best regards,<br>
    The AssuredRent Team
  </p>
@endsection
