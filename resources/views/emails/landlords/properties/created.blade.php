@extends('emails.layouts.base')

@section('heading', $heading)

{{-- add/update by tanmay das 27-10-26: blue banner header; the greeting moves into the content
     because the layout hides the plain heading whenever a banner is set --}}
@section('banner')
  Property Under Review
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    You have created a property on <strong>AssurentRent</strong> and it is currently under review.
  </p>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Property Details:</strong></p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:180px;color:#6b7280;">Property Name</td>
      <td style="padding:6px 0;"><strong>{{ $propertyTitle }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:180px;color:#6b7280;">Location</td>
      <td style="padding:6px 0;"><strong>{{ $location }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:180px;color:#6b7280;">Created On</td>
      <td style="padding:6px 0;"><strong>{{ $createdOn }}</strong></td>
    </tr>
    <!-- <tr>
      <td style="padding:6px 0;width:180px;color:#6b7280;">Listing ID</td>
      <td style="padding:6px 0;"><strong>{{ $listingId }}</strong></td>
    </tr> -->
  </table>

  <p style="margin:0 0 8px 0;font-size:14px;line-height:1.6;">
    Your newly created property is currently under review. To make your listing stand out, we recommend:
  </p>

  <ul style="margin:0 0 14px 20px;padding:0;font-size:14px;line-height:1.6;">
    <li>Adding high-quality photos</li>
    <li>Providing detailed property descriptions</li>
    <li>Updating rent, amenities, and availability status regularly</li>
    <li>Dont forget to Rate your Tenant</li>
  </ul>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    You can manage or edit your property anytime by logging in here:
    <a href="{{ $loginUrl }}">{{ $loginUrl }}</a>
  </p>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    If you did not intend to create this property listing or notice any issues, please contact our support team immediately at
    <a href="mailto:{{ $supportEmail }}">contactus@assuredrent.com</a>
    and reply will be given within 48 hours.
  </p>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Thank you for choosing AssurentRent to showcase your property!
  </p>

  <p style="margin:8px 0 0;font-size:14px;line-height:1.6;">
    Best regards,<br>
    The AssurentRent Team
  </p>
@endsection
