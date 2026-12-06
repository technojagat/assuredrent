{{-- add/update by tanmay das 29-08-26: this view was referenced by
     Landlord\PropertyApplicationReviewController::sendCongratulationEmail() but had never
     been created, so generating an agreement threw
     "View [emails.property_applications.agreemeent_file_send] not found" -- after the
     application had already been approved and the property marked rented-out. --}}
@extends('emails.layouts.base')

@section('heading', 'Your Agreement Is Ready')
@section('subheading', 'Please review your final agreement file')

@section('content')
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Dear {{ $tenantName }},
  </p>

  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Your rental application has been <strong>approved</strong> and your final agreement file is now
    available in your portal. Please review it and complete any remaining steps before your move-in date.
  </p>

  <div style="margin:16px 0;padding:14px;border:2px solid #10b981;border-radius:10px;background:#f0fdf4;">
    <h3 style="margin:0 0 12px 0;color:#047857;">Agreement Details</h3>

    <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0;font-size:14px;">
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Property</td>
        <td style="padding:6px 0;"><strong>{{ $propertyTitle }}</strong></td>
      </tr>
      @if(!empty($propertyAddress))
        <tr>
          <td style="padding:6px 0;width:180px;color:#6b7280;">Address</td>
          <td style="padding:6px 0;"><strong>{{ $propertyAddress }}</strong></td>
        </tr>
      @endif
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Application ID</td>
        <td style="padding:6px 0;"><strong>{{ $applicationId }}</strong></td>
      </tr>
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Agreement ID</td>
        <td style="padding:6px 0;"><strong>{{ $agreementId }}</strong></td>
      </tr>
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Agreement Date</td>
        <td style="padding:6px 0;"><strong>{{ $agreementDate }}</strong></td>
      </tr>
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Final Move-in Date</td>
        <td style="padding:6px 0;"><strong>{{ $finalMoveDate }}</strong></td>
      </tr>
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Landlord</td>
        <td style="padding:6px 0;"><strong>{{ $landlordName }}</strong></td>
      </tr>
    </table>
  </div>

  {{-- $applicationUrl is optional so the view still renders if a caller doesn't pass it --}}
  @if(!empty($applicationUrl))
    <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
      You can view and download your agreement file here:<br>
      <a href="{{ $applicationUrl }}">{{ $applicationUrl }}</a>
    </p>
  @else
    <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
      Please log in to your portal to view and download your agreement file.
    </p>
  @endif

  <p style="margin:16px 0 12px 0;font-size:14px;line-height:1.6;">
    <strong>Next Steps:</strong><br>
    1. Open your application and download the agreement file<br>
    2. Review the agreement terms carefully<br>
    3. Upload the signed copy back to your application<br>
    4. Contact your landlord if you have any questions
  </p>

  <p class="muted" style="margin:8px 0 0;font-size:12px;color:#6b7280;">
    This is an automated notification. Please do not reply to this email.
  </p>
@endsection
