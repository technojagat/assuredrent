@extends('emails.layouts.base')

@section('heading', $heading)

@section('content')
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Your Application (<strong>{{ $applicationId }}</strong>) Has Been Rejected by the Landlord.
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
   <!--  <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Viewed On</td>
      <td style="padding:6px 0;"><strong>{{ $viewedOn }}</strong></td>
    </tr> -->
  </table>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Thank you for using AssuredRent to find your next home.
  </p>

  <p style="margin:8px 0 0;font-size:14px;line-height:1.6;">
    Best regards,<br>
    The AssuredRent Team
  </p>
@endsection
