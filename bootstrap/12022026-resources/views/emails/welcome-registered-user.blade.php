@extends('emails.layouts.base')

@section('content')
  <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">
    Hello {{ $heading ? explode(',', $heading)[0] : '' }} {{-- "Welcome, First!" -> take name --}}
  </p>

  <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">
    Thank you for registering with <strong>AssuredRent</strong>. We’re excited to have you on board!
  </p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:12px 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:160px;color:#6b7280;">Username</td>
      <td style="padding:6px 0;"><strong>{{ $userEmail }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;color:#6b7280;">Registration Date</td>
      <td style="padding:6px 0;"><strong>{{ $regDate }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;color:#6b7280;">Login URL</td>
      <td style="padding:6px 0;">
        <a href="{{ $actionUrl }}">{{ $actionUrl }}</a>
      </td>
    </tr>
    <tr>
      <td style="padding:6px 0;color:#6b7280;">User ID</td>
      <td style="padding:6px 0;">
        <strong>{{ $userId }}</strong>
        <span style="color:#6b7280;">
          ({{ $roleLabel === 'Landlord' ? 'Landlord ID' : 'Tenant ID' }})
        </span>
      </td>
    </tr>
  </table>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>To get started:</strong></p>
  <ol style="margin:0 0 16px 18px;padding:0;font-size:14px;line-height:1.6;">
    <li>Log in with your credentials.</li>
    <li>Complete your profile for a personalized experience.</li>
    <li>Explore all the features we’ve prepared for you!</li>
  </ol>
@endsection

@section('before-footer')
  <p class="muted" style="margin:0;font-size:12px;color:#6b7280;">
    If you didn’t create this account, please ignore this email or contact support.
  </p>
@endsection
