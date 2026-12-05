@extends('emails.layouts.base')

@section('heading', $heading)

@section('content')
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Good news! The landlord has viewed your application for the property listed on <strong>AssuredRent</strong>.
  </p>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Application Details:</strong></p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Property Name</td>
      <td style="padding:6px 0;"><strong>{{ $propertyLine }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Landlord Name</td>
      <td style="padding:6px 0;"><strong>{{ $landlordName }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Application ID</td>
      <td style="padding:6px 0;"><strong>{{ $applicationId }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Viewed On</td>
      <td style="padding:6px 0;"><strong>{{ $viewedOn }}</strong></td>
    </tr>
  </table>

  <p style="margin:0 0 8px 0;font-size:14px;line-height:1.6;"><strong>👉 What’s next?</strong></p>
  <ul style="margin:0 0 14px 20px;padding:0;font-size:14px;line-height:1.6;">
    <li>The landlord will now review your details in detail.</li>
    <li>They may contact you directly for additional information.</li>
    <li>You’ll receive another update once a decision has been made on your application.</li>
  </ul>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    You can track the status of your application anytime here:
    <a href="{{ $portalUrl }}">{{ $portalUrl }}</a>
  </p>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Thank you for using AssuredRent to find your next home.
  </p>

  <p style="margin:8px 0 0;font-size:14px;line-height:1.6;">
    Best regards,<br>
    The AssuredRent Team
  </p>
@endsection
