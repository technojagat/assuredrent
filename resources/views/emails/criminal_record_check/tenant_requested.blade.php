{{-- add/update by tanmay das 11-12-26: tenant notice + link for a Canadian Criminal Record Check (same layout as the
     income-verification request email) --}}
{{-- add/update by tanmay das 17-12-26: new body copy - tenant is pointed to the Credibled email instead of a button --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
  {{ $landlordName }} has requested a criminal record check for your rental application.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

  <div style="background:#1f4b99;padding:30px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
      Action required: Criminal Record Check
    </h1>
  </div>

  <div style="padding:35px;color:#374151;line-height:1.7;">

    <p style="margin-top:0;">
      Hi <strong>{{ $tenantName }}</strong>,
    </p>

    <p>
      As part of your rental application, <strong>{{ $landlordName }}</strong> has requested a
      <strong>{{ $levelLabel }}</strong>. The check is carried out securely by our screening partner, Credibled.
    </p>

    <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">
      <p style="margin:0 0 10px;"><strong>Property:</strong><br>{{ $propertyTitle }}@if($propertyCode) ({{ $propertyCode }})@endif</p>
      <p style="margin:0;"><strong>Application Reference:</strong><br>{{ $applicationRef }}</p>
    </div>

    <p>
      Please look for an email from Credibled in the inbox of the address you provided with your application, and
      follow the link in it to complete the check. If it doesn't arrive within a few minutes, check your spam or junk
      folder.
    </p>

    <div style="background:#fff8e1;border:1px solid #fde68a;border-radius:6px;padding:15px;margin:25px 0;">
      Please complete this within <strong>{{ $completeWithinHours }} hours</strong>. If the check isn't completed, your
      application may be cancelled.
    </div>

    @if($supportEmail)
    <p>
      If you have any questions, contact us at
      <a href="mailto:{{ $supportEmail }}" style="color:#1f4b99;">{{ $supportEmail }}</a>.
    </p>
    @endif

    <p>
      Thank you,<br>
      <strong>{{ config('app.name') }}</strong>
    </p>

  </div>

  <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
    This email was sent regarding a rental application.<br>
    © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
  </div>

</div>
