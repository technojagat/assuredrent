{{-- add/update by tanmay das 22-12-26: tenant's answer to the rent payment reporting consent request --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
  {{ $tenantName }} {{ $approved ? 'approved' : 'declined' }} rent payment reporting.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

  <div style="background:#1f4b99;padding:30px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
      Rent Payment Reporting {{ $approved ? 'Approved' : 'Declined' }}
    </h1>
  </div>

  <div style="padding:35px;color:#374151;line-height:1.7;">

    <p style="margin-top:0;">Hello <strong>{{ $landlordName }}</strong>,</p>

    @if($approved)
    <p>
      <strong>{{ $tenantName }}</strong> has <strong style="color:#15803d;">approved</strong> rent payment reporting to
      FrontLobby. You can now report missed rent payments for this tenancy from the applicants page.
    </p>

    {{-- add/update by tanmay das 22-12-26: the reporting window --}}
    <div style="background:#fff8e1;border:1px solid #fde68a;border-radius:6px;padding:15px;margin:25px 0;">
      <strong>Reporting window:</strong> a missed rent payment can be reported for a month only <strong>after its due date</strong>
      and <strong>before its {{ $graceDays }}-day grace period ends</strong> (end of that day, in the property's time zone).
      If you do not report it by then, the month is <strong>automatically recorded as paid by the tenant</strong> and can no
      longer be reported. Months are tracked from the first due date after the tenant's approval.
      @if($firstWindow)
        <br><br><strong>First reporting window:</strong> {{ $firstWindow }}
      @endif
    </div>
    @else
    <p>
      <strong>{{ $tenantName }}</strong> has <strong style="color:#b91c1c;">declined</strong> rent payment reporting, so
      rent payments for this tenancy cannot be reported to FrontLobby.
    </p>
    @endif

    <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">
      <p style="margin:0 0 10px;"><strong>Property:</strong><br>{{ $propertyTitle }}@if($propertyCode) ({{ $propertyCode }})@endif</p>
      <p style="margin:0 0 10px;"><strong>Agreement Number:</strong><br>{{ $agreementNo }}</p>
      <p style="margin:0 0 10px;"><strong>Application Reference:</strong><br>{{ $applicationRef }}</p>
      @if($rentTerms)
      <p style="margin:0 0 10px;"><strong>Rent Terms:</strong><br>{{ $rentTerms }}</p>
      @endif
      <p style="margin:0;"><strong>Responded On:</strong><br>{{ $respondedLocal }}@if($respondedIp) &mdash; IP {{ $respondedIp }}@endif</p>
    </div>

    <div style="text-align:center;margin:30px 0;">
      <a href="{{ $actionUrl }}"
         style="display:inline-block;background:#1f4b99;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:6px;font-weight:600;">
        Open Applicants
      </a>
    </div>

    <p>Thank you,<br><strong>{{ config('app.name') }}</strong></p>
  </div>

  <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
    © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
  </div>
</div>
