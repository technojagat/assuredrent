{{-- add/update by tanmay das 22-12-26: admin's FrontLobby update on a rent payment report --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
  Your rent payment report {{ $invoiceNo }}: {{ $statusLabel }}.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

  <div style="background:#1f4b99;padding:30px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">Rent Payment Report Update</h1>
  </div>

  <div style="padding:35px;color:#374151;line-height:1.7;">

    <p style="margin-top:0;">Hello <strong>{{ $landlordName }}</strong>,</p>

    <p>
      There is an update on your rent payment report for <strong>{{ $tenantName }}</strong>:
      <strong style="color:{{ $reported ? '#15803d' : '#b91c1c' }};">{{ $statusLabel }}</strong>.
    </p>

    <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">
      @if($propertyTitle)
      <p style="margin:0 0 10px;"><strong>Property:</strong><br>{{ $propertyTitle }}</p>
      @endif
      <p style="margin:0 0 10px;"><strong>Agreement Number:</strong><br>{{ $agreementNo ?: '—' }}</p>
      <p style="margin:0 0 10px;"><strong>Invoice Number:</strong><br>{{ $invoiceNo }}</p>
      {{-- add/update by tanmay das 22-12-26: each month with its due date and grace period end --}}
      <p style="margin:0 0 10px;"><strong>Unpaid Month(s):</strong><br>
        @foreach($monthDetails as $md)
          {{ $md['label'] }} &mdash; due {{ $md['due'] }}, grace period ends {{ $md['grace'] }}<br>
        @endforeach
      </p>
      <p style="margin:0 0 10px;"><strong>Report Submitted:</strong><br>{{ $submittedLocal }}@if($submittedIp) from IP {{ $submittedIp }}@endif</p>
      <p style="margin:0 0 10px;"><strong>Update Posted:</strong><br>{{ $updatedLocal }}</p>
      <p style="margin:0;"><strong>Message from {{ config('app.name') }}:</strong><br>{!! nl2br(e($adminMessage)) !!}</p>
    </div>

    <div style="text-align:center;margin:30px 0;">
      <a href="{{ $statusUrl }}"
         style="display:inline-block;background:#1f4b99;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:6px;font-weight:600;">
        View Report
      </a>
    </div>

    <p>Thank you,<br><strong>{{ config('app.name') }}</strong></p>
  </div>

  <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
    © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
  </div>
</div>
