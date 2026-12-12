{{-- add/update by tanmay das 11-12-26: tenant notice + link for a Canadian Criminal Record Check (same layout as the
     income-verification request email) --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
  {{ $landlordName }} has requested a criminal record check for your rental application.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

  <div style="background:#1f4b99;padding:30px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
      Criminal Record Check Request
    </h1>
  </div>

  <div style="padding:35px;color:#374151;line-height:1.7;">

    <p style="margin-top:0;">
      Hello <strong>{{ $tenantName }}</strong>,
    </p>

    <p>
      <strong>{{ $landlordName }}</strong> has requested a <strong>{{ $levelLabel }}</strong> as part of your rental
      application. The check is carried out securely by our screening partner, Credibled.
    </p>

    <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">
      <p style="margin:0 0 10px;"><strong>Property:</strong><br>{{ $propertyTitle }}@if($propertyCode) ({{ $propertyCode }})@endif</p>
      <p style="margin:0;"><strong>Application Reference:</strong><br>{{ $applicationRef }}</p>
    </div>

    @if($checkUrl)
    <p>Please use the button below to give your consent and complete the check:</p>

    <div style="text-align:center;margin:30px 0;">
      <a href="{{ $checkUrl }}" target="_blank" rel="noopener noreferrer"
         style="display:inline-block;background:#1f4b99;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:6px;font-weight:600;">
        Complete Criminal Record Check
      </a>
    </div>
    @endif

    <div style="background:#fff8e1;border:1px solid #fde68a;border-radius:6px;padding:15px;margin:25px 0;">
      Credibled will also email you directly with the same link. There is no charge to you for this check.
    </div>

    <p>
      If you did not apply for this property or have questions, please contact {{ config('app.name') }} support.
    </p>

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
