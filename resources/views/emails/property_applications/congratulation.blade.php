@extends('emails.layouts.base')

@section('heading', 'Congratulations!')

@section('content')
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Dear {{ $tenantName }},
  </p>

  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    We are pleased to inform you that your rental application has been <strong>approved</strong>!
  </p>

  <div style="margin:16px 0;padding:14px;border:2px solid #10b981;border-radius:10px;background:#f0fdf4;">
    <h3 style="margin:0 0 12px 0;color:#047857;">Application Approved</h3>
    
    <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0;font-size:14px;">
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Property</td>
        <td style="padding:6px 0;"><strong>{{ $propertyTitle }}</strong></td>
      </tr>
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Address</td>
        <td style="padding:6px 0;"><strong>{{ $propertyAddress }}</strong></td>
      </tr>
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Application ID</td>
        <td style="padding:6px 0;"><strong>{{ $applicationId }}</strong></td>
      </tr>
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Agreement ID</td>
        <td style="padding:6px 0;"><strong>{{ $agreementId }}</strong></td>
      </tr>
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Final Move-in Date</td>
        <td style="padding:6px 0;"><strong>{{ $finalMoveDate }}</strong></td>
      </tr>
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Agreement Date</td>
        <td style="padding:6px 0;"><strong>{{ $agreementDate }}</strong></td>
      </tr>
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Landlord</td>
        <td style="padding:6px 0;"><strong>{{ $landlordName }}</strong></td>
      </tr>
    </table>
  </div>

  <p style="margin:16px 0 12px 0;font-size:14px;line-height:1.6;">
    Please log in to your portal to review the full agreement details and complete any remaining prerequisites.
  </p>

  <p style="margin:16px 0 12px 0;font-size:14px;line-height:1.6;">
    <strong>Next Steps:</strong><br>
    1. Review the agreement terms<br>
    2. Complete any required prerequisites<br>
    3. Prepare for your move-in on {{ $finalMoveDate }}<br>
    4. Contact your landlord if you have any questions
  </p>

  <p class="muted" style="margin:8px 0 0;font-size:12px;color:#6b7280;">
    This is an automated notification. Please do not reply to this email.
  </p>
@endsection