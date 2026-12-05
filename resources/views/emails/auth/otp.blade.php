@extends('emails.layouts.base')

@php
  // Expect (optionally): $firstName, $roleLabel ('Tenant'|'Landlord'), $userId, $userEmail, $regDate
  // Always expect: $otp, $actionUrl (optional), $purpose/$expiresIn (optional; not shown in this layout)
  $roleText = $roleLabel ?? 'Tenant or Landlord';

  // Subject exactly as requested
  $subject   = "Welcome to AssuredRent! Your Login as {$roleText} is Successful!";
  // We won't show a big heading/subheading block in this layout
  $heading   = null;
  $subheading = null;

  // Fallbacks
  $helloName = $firstName ?? 'there';
  $username  = $userEmail ?? ($username ?? null);
  $dateText  = $regDate ?? now()->format('M j, Y');
@endphp

{{-- add/update by tanmay das 10-11-26: short blue banner title (otherwise the layout falls back to the long subject) --}}
@section('banner', 'Your Login Code')

@section('content')
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Hello {{ $helloName }},
  </p>

  <div>Your One-Time Passcode: <span style="font-family:Courier,monospace;font-weight:700;font-size:32px;letter-spacing:4px;color:#18152e;">
     {{ $otp }}
  </span>
</div>

  <p>Use the code below to complete your Login.</p>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Here are your account details:</strong></p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0 16px 0;font-size:14px;">
    @if(!empty($username))
      <tr>
        <td style="padding:6px 0;width:180px;color:#6b7280;">Username</td>
        <td style="padding:6px 0;"><strong>{{ $username }}</strong></td>
      </tr>
    @endif
    <tr>
      <td style="padding:6px 0;width:180px;color:#6b7280;">Registration Date</td>
      <td style="padding:6px 0;"><strong>{{ $dateText }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:180px;color:#6b7280;">You can log in anytime at</td>
      <td style="padding:6px 0;">
        @isset($actionUrl)
          <a href="{{ $actionUrl }}">{{ $actionUrl }}</a>
        @else
          <span style="color:#6b7280;">(login link not provided)</span>
        @endisset
      </td>
    </tr>
    @isset($roleLabel)
    <tr>
      <td style="padding:6px 0;width:180px;color:#6b7280;">User ID</td>
      <td style="padding:6px 0;">
        @php
          $idLabel = (strtolower($roleLabel) === 'landlord') ? 'Landlord ID' : 'Tenant ID';
        @endphp
        <strong>{{ $userId ?? '—' }}</strong>
        <span style="color:#6b7280;">({{ $idLabel }})</span>
      </td>
    </tr>
    @endisset
  </table>

<!--   @isset($actionUrl)
    <table role="presentation" cellspacing="0" cellpadding="0" style="margin-top:8px;">
      <tr>
        <td align="center" bgcolor="#18152e" style="border-radius:8px;">
          <a href="{{ $actionUrl }}"
             class="btn"
             style="display:inline-block;padding:12px 18px;font-size:14px;font-weight:600;color:#ffffff;background:#18152e;border-radius:8px;">
            Log in
          </a>
        </td>
      </tr>
    </table>
    <p class="muted" style="margin:12px 0 0 0;font-size:12px;color:#6b7280;">
      If the button doesn’t work, copy and paste this link into your browser:<br>
      <span style="word-break:break-all;">{{ $actionUrl }}</span>
    </p>
  @endisset -->
@endsection

@section('footer-note')
  <p class="muted" style="margin:8px 0 0 0;font-size:12px;color:#6b7280;">
    We’re glad to have you with us!<br>
    — The AssuredRent Team
  </p>
@endsection
