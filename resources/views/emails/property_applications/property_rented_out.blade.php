@extends('emails.layouts.base')

@section('heading', 'Update on Your Application')

@section('content')
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Dear {{ $tenantName }},
  </p>

  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    We regret to inform you that the property you applied for has been <strong>rented out</strong> to another applicant,
    so your application has <strong>not been accepted</strong>. {{-- add/update by tanmay das 07-10-26 --}}
  </p>

  <div style="margin:16px 0;padding:14px;border:1px solid #e5e7eb;border-radius:10px;background:#f9fafb;">
    <h3 style="margin:0 0 12px 0;color:#374151;">Property No Longer Available</h3>
    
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
        <td style="padding:6px 0;width:180px;color:#6b7280;">Your Application ID</td>
        <td style="padding:6px 0;"><strong>{{ $applicationId }}</strong></td>
      </tr>
    </table>
  </div>

  <p style="margin:16px 0 12px 0;font-size:14px;line-height:1.6;">
    The landlord has selected another tenant and the property status has been updated to "rented-out".
  </p>

  <p style="margin:16px 0 12px 0;font-size:14px;line-height:1.6;">
    <strong>Don't be discouraged!</strong> There are many other properties available. We encourage you to:
  </p>

  <ul style="margin:16px 0;padding-left:20px;font-size:14px;line-height:1.6;">
    <li>Browse other available properties in your area</li>
    <li>Save your search preferences for automatic notifications</li>
    <li>Contact landlords directly for properties you're interested in</li>
  </ul>

  <p style="margin:16px 0 12px 0;font-size:14px;line-height:1.6;">
    We appreciate your interest and wish you the best of luck in finding your perfect home.
  </p>

  <p class="muted" style="margin:8px 0 0;font-size:12px;color:#6b7280;">
    This is an automated notification. Please do not reply to this email.
  </p>
@endsection