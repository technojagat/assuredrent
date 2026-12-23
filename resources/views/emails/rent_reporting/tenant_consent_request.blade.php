{{-- add/update by tanmay das 22-12-26: asks the tenant to approve rent payment reporting to FrontLobby (same layout as
     the criminal record check emails) --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
  {{ $landlordName }} is asking for your permission to report your rent payments to FrontLobby.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

  <div style="background:#1f4b99;padding:30px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
      Your approval is needed: Rent Payment Reporting
    </h1>
  </div>

  <div style="padding:35px;color:#374151;line-height:1.7;">

    <p style="margin-top:0;">Hi <strong>{{ $tenantName }}</strong>,</p>

    <p>
      <strong>{{ $landlordName }}</strong> would like your permission to report the rent payments for your tenancy to
      <strong>FrontLobby</strong>, a rent reporting bureau, through {{ config('app.name') }}.
    </p>

    <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">
      <p style="margin:0 0 10px;"><strong>Property:</strong><br>{{ $propertyTitle }}@if($propertyCode) ({{ $propertyCode }})@endif</p>
      <p style="margin:0 0 10px;"><strong>Agreement Number:</strong><br>{{ $agreementNo }}</p>
      @if($rentTerms)
      <p style="margin:0 0 10px;"><strong>Rent Terms:</strong><br>{{ $rentTerms }}</p>
      @endif
      <p style="margin:0 0 10px;"><strong>Application Reference:</strong><br>{{ $applicationRef }}</p>
      <p style="margin:0;"><strong>Requested On:</strong><br>{{ $requestedAt }}</p>
    </div>

    {{-- add/update by tanmay das 22-12-26: how the reporting window and the automatic "paid" record work --}}
    <div style="background:#fff8e1;border:1px solid #fde68a;border-radius:6px;padding:15px;margin:25px 0;">
      <strong>How it works:</strong>
      <ul style="margin:8px 0 0;padding-left:20px;">
        <li>Your landlord can report a missed rent payment only after the rent due date and before the
          <strong>{{ $graceDays }}-day grace period</strong> ends.</li>
        <li>If your landlord does not report a missed payment by the end of the grace period, that month is
          <strong>automatically recorded as paid</strong>.</li>
        <li>Months are tracked only from the first rent due date after you approve.</li>
      </ul>
    </div>

    <p style="font-size:14px;color:#4b5563;"><em>{{ $consentText }}</em></p>

    <div style="text-align:center;margin:30px 0;">
      <a href="{{ $consentUrl }}"
         style="display:inline-block;background:#1f4b99;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:6px;font-weight:600;">
        Review and Respond
      </a>
    </div>

    <p style="font-size:13px;color:#6b7280;">
      You will be asked to log in to your {{ config('app.name') }} tenant account. You can approve or decline on that page.
    </p>

    @if($supportEmail)
    <p>
      If you have any questions, contact us at
      <a href="mailto:{{ $supportEmail }}" style="color:#1f4b99;">{{ $supportEmail }}</a>.
    </p>
    @endif

    <p>Thank you,<br><strong>{{ config('app.name') }}</strong></p>
  </div>

  <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
    This email was sent regarding your rental agreement.<br>
    © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
  </div>
</div>
