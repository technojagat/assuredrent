{{-- add/update by tanmay das 07-10-26: OTP for submitting a tenant reference --}}
@extends('emails.layouts.base')

@section('heading', $heading)

@section('content')
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Use the code below to confirm and submit your reference for <strong>{{ $tenantName }}</strong> on AssuredRent.
  </p>

  <p style="margin:18px 0;text-align:center;">
    <span style="display:inline-block;font-size:30px;font-weight:700;letter-spacing:8px;padding:12px 22px;border:1px solid #e5e7eb;border-radius:8px;background:#f8fafc;color:#111827;">{{ $otp }}</span>
  </p>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    This code expires in <strong>{{ $minutes }} minutes</strong>. Do not share it with anyone.
  </p>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;color:#6b7280;">
    If you did not try to submit a reference, you can ignore this email — nothing is submitted without the code.
    Questions? Contact <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
  </p>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Thank you,<br>
    The AssuredRent Team
  </p>
@endsection
