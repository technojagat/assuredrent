@extends('emails.layouts.base')

@section('heading', $heading)

@section('banner')
  Landlord Profile Submitted
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Thank you for submitting your landlord profile on <strong>AssuredRent</strong>.
  </p>

  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    We have received your Government ID documents and queued your profile for admin verification.
  </p>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Submission Summary:</strong></p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Submission Date</td>
      <td style="padding:6px 0;"><strong>{{ $submissionDate }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Landlord ID</td>
      <td style="padding:6px 0;"><strong>{{ $landlordCode }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:200px;color:#6b7280;">Documents Uploaded</td>
      <td style="padding:6px 0;"><strong>{{ $documentsCount }}</strong></td>
    </tr>
  </table>

  <p style="margin:0 0 8px 0;font-size:14px;line-height:1.6;"><strong>What happens next?</strong></p>
  <ul style="margin:0 0 14px 20px;padding:0;font-size:14px;line-height:1.6;">
    <li>Our admin team will review your submitted Government ID documents.</li>
    <li>Once approved, you will receive an email notification and can complete Didit KYC verification.</li>
    <li>After KYC verification, you will have full access to list and manage properties.</li>
  </ul>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    You can check your profile status anytime here:
    <a href="{{ $portalUrl }}">{{ $portalUrl }}</a>
  </p>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    If you have any questions, please reach out to us at
    <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
  </p>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Best regards,<br>
    The AssuredRent Team
  </p>
@endsection
