<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
  Reminder: Complete your income verification before it expires.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">


  <!-- Header -->
  <div style="background:#1f4b99;padding:30px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
      Reminder: Complete Your Income Verification
    </h1>
  </div>

  <!-- Body -->
  <div style="padding:35px;color:#374151;line-height:1.7;">

    <p style="margin-top:0;">
      Hello <strong>{{ $tenantName }}</strong>,
    </p>

    <p>
      @if(!empty($selfRequested))
        {{-- add/update by tanmay das 04-12-26 --}}
        This is a friendly reminder that the income verification you started on {{ config('app.name') }} is not finished yet.
      @else
        This is a friendly reminder that your landlord <strong>{{ $landlordName }}</strong>
        is still waiting for you to complete your income and banking verification for your rental application.
      @endif
    </p>

    <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">

      @if(!empty($propertyLine))
      <p style="margin:0 0 10px 0;">
        <strong>Property:</strong><br>
        {{ $propertyLine }}
      </p>
      @endif

      <p style="margin:0;">
        <strong>{{ !empty($selfRequested) ? 'Reference' : 'Application Reference' }}:</strong><br>
        {{ $applicationId }}
      </p>

    </div>

    <p>
      Please complete your income verification using the secure link below before it expires.
    </p>

    <div style="text-align:center;margin:35px 0;">

      <a href="{{ $verificationUrl }}"
        target="_blank"
        rel="noopener noreferrer"
        style="background:#28a745;color:#fff;text-decoration:none;padding:14px 30px;border-radius:6px;display:inline-block;font-size:16px;font-weight:600;">
        Complete Income Verification
      </a>

    </div>

    <p>
      Verification is securely powered by Inverite and is used only for rental assessment purposes.
    </p>

    <div style="background:#fff8e1;border:1px solid #ffe082;border-radius:6px;padding:15px;margin:25px 0;">

      <strong>Reminder:</strong>
      Please complete your verification before
      <strong>{{ $expiresAt->format('M j, Y') }}</strong>.
      After this date, the verification link will expire.

    </div>

    <p style="word-break:break-all;font-size:13px;color:#4b5563;">
      {{ $verificationUrl }}
    </p>

    <p>
      Thank you,<br>
      <strong>{{ config('app.name') }}</strong>
    </p>

  </div>

  <!-- Footer -->
  <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
    This is a reminder regarding {{ !empty($selfRequested) ? 'your income verification' : 'your rental application' }}.<br>
    © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
  </div>


</div>