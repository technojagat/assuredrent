@extends('emails.layouts.base')

@section('heading', $heading)

{{-- add/update by tanmay das 27-10-26: blue banner header; the greeting moves into the content because the layout
     hides the plain heading whenever a banner is set --}}
@section('banner')
  Application Submitted
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Thank you for submitting your profile application through <strong>AssuredRent</strong>.
  </p>

  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    We’ve received your details and shared them for review.
  </p>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Application Summary:</strong></p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Submission Date</td>
      <td style="padding:6px 0;"><strong>{{ $submissionDate }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Application ID</td>
      <td style="padding:6px 0;"><strong>{{ $applicationId }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">References Uploaded</td>
      <td style="padding:6px 0;"><strong>{{ $referencesCount }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Documents Uploaded</td>
      <td style="padding:6px 0;"><strong>{{ $documentsCount }}</strong></td>
    </tr>
  </table>

  <p style="margin:0 0 8px 0;font-size:14px;line-height:1.6;"><strong>👉 What happens next?</strong></p>
  <ul style="margin:0 0 14px 20px;padding:0;font-size:14px;line-height:1.6;">
    <li>Your application will be reviewed.</li>
    <li>You may be contacted if more details are needed.</li>
    <li>Once a decision is made, you’ll receive an update via email.</li>
  </ul>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    You can view your application summary here:
    <a href="{{ $portalUrl }}">{{ $portalUrl }}</a>
  </p>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    If you did not intend to submit this application, or if you notice incorrect details, please contact us immediately at
    <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
  </p>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    We wish you the best of luck with your application!
  </p>

  <p style="margin:8px 0 0;font-size:14px;line-height:1.6;">
    Best regards,<br>
    The AssuredRent Team
  </p>
@endsection
