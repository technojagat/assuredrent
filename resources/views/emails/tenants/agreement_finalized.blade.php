{{-- add/update by tanmay das 07-10-26: tenant -- the landlord generated the agreement number; the agreement is final --}}
@extends('emails.layouts.base')

@section('heading', $heading)

@section('content')
  {{-- add/update by tanmay das 14-10-26: success banner -- the application was accepted --}}
  <div style="margin:0 0 16px 0;padding:12px 16px;border-radius:10px;background:#dcfce7;border:1px solid #86efac;color:#14532d;font-size:15px;font-weight:700;">
    &#10004; Success &mdash; your application has been accepted.
  </div>

  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Your rental agreement for <strong>{{ $propertyTitle ?: 'your new home' }}</strong> is now <strong>final</strong>.
    {{ $landlordName !== '' ? $landlordName : 'Your landlord' }} has reviewed your signed copy and issued your agreement ID.
  </p>

  <div style="margin:16px 0;padding:16px;border:1px solid #bbf7d0;border-radius:10px;background:#f0fdf4;text-align:center;">
    <div style="font-size:13px;color:#166534;">Your Agreement ID</div>
    <div style="font-size:22px;font-weight:700;letter-spacing:1px;color:#14532d;margin-top:4px;">{{ $agreementNo }}</div>
  </div>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 16px 0;font-size:14px;">
    <tr><td style="padding:6px 0;width:170px;color:#6b7280;">Property</td><td style="padding:6px 0;"><strong>{{ $propertyTitle ?: '—' }}</strong></td></tr>
    <tr><td style="padding:6px 0;width:170px;color:#6b7280;">Application No.</td><td style="padding:6px 0;">{{ $applicationNo }}</td></tr>
    @if(!empty($moveInDate))
    <tr><td style="padding:6px 0;width:170px;color:#6b7280;">Move-in date</td><td style="padding:6px 0;"><strong>{{ $moveInDate }}</strong></td></tr>
    @endif
  </table>

  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Keep your agreement ID for your records. You can see your agreement and documents any time:
  </p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="margin:6px 0 18px 0;">
    <tr><td style="border-radius:8px;background:#13806b;">
      <a href="{{ $applicationUrl }}" target="_blank" rel="noopener"
         style="display:inline-block;padding:11px 26px;font-size:14px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:8px;">View my agreement</a>
    </td></tr>
  </table>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    Questions? Reply to this email or contact <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
  </p>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Welcome home,<br>
    The AssuredRent Team
  </p>
@endsection
