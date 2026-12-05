@extends('emails.layouts.base')

@section('heading', $heading)

{{-- add/update by tanmay das 28-10-26: blue banner header; the greeting moves into the content because the layout
     hides the plain heading whenever a banner is set --}}
@section('banner')
  New Tenant Application
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Good news! A tenant has just submitted an application for one of your listed properties on <strong>AssuredRent</strong>.
  </p>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Application Details:</strong></p>

  {{-- add/update by tanmay das 18-07-26: table -> flex divs, converted from a backed-up original --}}
  <div style="width:100%;margin:8px 0 16px 0;font-size:14px;">
    <div style="display:flex;padding:6px 0;">
      <div style="min-width:120px;width:120px;color:#6b7280;">Tenant Name</div>
      <div><strong>{{ $tenantName }}</strong></div>
    </div>
    <div style="display:flex;padding:6px 0;">
      <div style="min-width:120px;width:120px;color:#6b7280;">Property Name</div>
      <div><strong>{{ $propertyLine }}</strong></div>
    </div>
    <div style="display:flex;padding:6px 0;">
      <div style="min-width:120px;width:120px;color:#6b7280;">Application ID</div>
      <div><strong>{{ $applicationId }}</strong></div>
    </div>
    <div style="display:flex;padding:6px 0;">
      <div style="min-width:120px;width:120px;color:#6b7280;">Submitted On</div>
      <div><strong>{{ $submittedOn }}</strong></div>
    </div>
  </div>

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
