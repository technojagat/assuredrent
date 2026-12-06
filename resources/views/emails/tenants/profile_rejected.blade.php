@extends('emails.layouts.base')

@php
  $subject    = 'Update on your tenant profile';
  $heading    = "Update on your tenant profile, {$user->name}";
  $subheading = 'We’re sorry — your tenant profile was rejected.';
  $actionUrl  = url('/tenant/profile/edit');
  $actionText = 'Review / Update Profile';
  $preheader  = 'Your tenant profile was rejected. Review the reason and update your profile to resubmit.';
@endphp

@section('heading', $heading)
@section('subheading', $subheading)

@section('content')
  <table width="100%" role="presentation" style="margin:16px 0;">
    <tr>
      <td style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:16px;font-size:14px;color:#991b1b;">
        <strong>Reason provided by admin:</strong><br>
        {{ $reason ?: 'No reason specified.' }}
      </td>
    </tr>
  </table>

  <p style="margin:0 0 20px;font-size:15px;color:#374151;">
    If you believe this is a mistake—or once you’ve corrected the issue(s)—please update your profile and resubmit.
  </p>

  <p style="margin:24px 0 0;font-size:14px;color:#374151;">
    Thanks,<br>{{ config('app.name', 'AssuredRent') }}
  </p>
@endsection
