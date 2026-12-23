{{-- add/update by tanmay das 22-12-26: admin alert for a rent payment report -- submitted (payment pending) or paid
     (file on FrontLobby and update the landlord within 72 hours) --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
  @if($paid)
    Rent payment report {{ $invoiceNo }} is paid. File it on FrontLobby and update the landlord by {{ $dueAt }}.
  @else
    {{ $landlordName }} submitted a rent payment report for {{ $tenantName }}. Payment is pending.
  @endif
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

  <div style="background:#1f4b99;padding:30px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
      {{ $paid ? 'Rent Payment Report Paid' : 'New Rent Payment Report' }}
    </h1>
  </div>

  <div style="padding:35px;color:#374151;line-height:1.7;">

    @if($paid)
    <div style="background:#fdecea;border:1px solid #f5c2c7;border-radius:6px;padding:15px;margin:0 0 25px;color:#842029;">
      <strong>Action needed:</strong> the landlord has paid for this report. Please check and file it on
      <strong>FrontLobby</strong>, then update the landlord from the admin panel
      by <strong>{{ $dueAt }}</strong> (within 72 hours of payment).
    </div>
    @else
    <p style="margin-top:0;">
      Landlord <strong>{{ $landlordName }}</strong> (ID {{ $landlordCode }}) submitted a rent payment report for tenant
      <strong>{{ $tenantName }}</strong> (ID {{ $tenantCode }}). <strong>Payment is pending</strong>; nothing needs to be
      filed until it is paid.
    </p>
    @endif

    <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">
      <p style="margin:0 0 10px;"><strong>Landlord:</strong><br>{{ $landlordName }} (ID {{ $landlordCode }})@if($landlordEmail)<br>{{ $landlordEmail }}@endif</p>
      <p style="margin:0 0 10px;"><strong>Tenant:</strong><br>{{ $tenantName }} (ID {{ $tenantCode }})@if($tenantEmail)<br>{{ $tenantEmail }}@endif</p>
      @if($propertyTitle)
      <p style="margin:0 0 10px;"><strong>Property:</strong><br>{{ $propertyTitle }}@if($propertyCode) ({{ $propertyCode }})@endif</p>
      @endif
      <p style="margin:0 0 10px;"><strong>Agreement Number:</strong><br>{{ $agreementNo ?: '—' }}</p>
      <p style="margin:0 0 10px;"><strong>Application Reference:</strong><br>{{ $applicationRef }}</p>
      @if($rentTerms)
      <p style="margin:0 0 10px;"><strong>Rent Terms:</strong><br>{{ $rentTerms }}</p>
      @endif
      {{-- add/update by tanmay das 22-12-26: each month with its due date and grace period end --}}
      <p style="margin:0 0 10px;"><strong>Unpaid Month(s):</strong><br>
        @foreach($monthDetails as $md)
          {{ $md['label'] }} &mdash; due {{ $md['due'] }}, grace period ends {{ $md['grace'] }}<br>
        @endforeach
      </p>
      <p style="margin:0 0 10px;"><strong>Landlord Note:</strong><br>{!! nl2br(e($note ?: '—')) !!}</p>
      <p style="margin:0 0 10px;"><strong>Invoice / Order:</strong><br>{{ $invoiceNo }} / {{ $orderId }}</p>
      <p style="margin:0 0 10px;"><strong>Fee:</strong><br>${{ $feeAmount }} CAD &nbsp;<span style="color:#6b7280;">(${{ $totalAmount }} incl. tax)</span></p>
      {{-- add/update by tanmay das 22-12-26: IP + local date/time of each step --}}
      <p style="margin:0 0 10px;"><strong>Tenant Consent:</strong><br>Approved {{ $consentLocal }}@if($consentIp) &mdash; IP {{ $consentIp }}@endif</p>
      <p style="margin:0 0 10px;"><strong>Report Submitted:</strong><br>By the landlord on {{ $submittedLocal }}@if($submittedIp) from IP {{ $submittedIp }}@endif (declaration accepted)</p>
      <p style="margin:0;"><strong>Payment:</strong><br>
        @if($paid)
          Paid {{ $paymentEvent ? $paymentEvent->occurred_local : $paidAt }}@if($paymentEvent?->ip) from IP {{ $paymentEvent->ip }}@endif
          &mdash; update due by <strong>{{ $dueLocal ?? $dueAt }}</strong>
        @else
          Pending
        @endif
      </p>
    </div>

    <div style="text-align:center;margin:30px 0;">
      <a href="{{ $adminUrl }}"
         style="display:inline-block;background:#1f4b99;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:6px;font-weight:600;">
        Open in Admin Panel
      </a>
    </div>

    <p>Thank you,<br><strong>{{ config('app.name') }}</strong></p>
  </div>

  <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
    © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
  </div>
</div>
