{{-- add/update by tanmay das 22-12-26: landlord invoice for a rent payment report -- same layout and invoice table as
     the criminal record check invoice --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
  {{ $preheader }}
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

  <div style="background:#1f4b99;padding:30px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">Payment Receipt / Invoice</h1>
  </div>

  <div style="padding:35px;color:#374151;line-height:1.7;">

    <p style="margin-top:0;">Hello <strong>{{ $landlordName }}</strong>,</p>

    <p>
      Thank you for your payment. Your <strong>Rent Payment Reporting</strong> request for
      <strong>{{ $tenantName }}</strong> has been received. Your invoice details are below.
    </p>

    <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">
      <p style="margin:0 0 10px;"><strong>Invoice Date:</strong><br>{{ $invoiceDate }}</p>
      <p style="margin:0 0 10px;"><strong>Invoice Number:</strong><br>{{ $invoiceNo }}</p>
      <p style="margin:0 0 10px;"><strong>Order ID:</strong><br>{{ $orderId }}</p>
      <p style="margin:0 0 10px;"><strong>Agreement Number:</strong><br>{{ $agreementNo ?: '—' }}</p>
      <p style="margin:0 0 10px;"><strong>Application Reference:</strong><br>{{ $applicationRef }}</p>
      {{-- add/update by tanmay das 22-12-26: each month with its due date and grace period end --}}
      <p style="margin:0 0 10px;"><strong>Unpaid Month(s) Reported:</strong><br>
        @foreach($monthDetails as $md)
          {{ $md['label'] }} &mdash; due {{ $md['due'] }}, grace period ends {{ $md['grace'] }}<br>
        @endforeach
      </p>
      <p style="margin:0 0 10px;"><strong>Report Submitted:</strong><br>{{ $submittedLocal }}@if($submittedIp) from IP {{ $submittedIp }}@endif</p>
      @if($paymentEvent)
      <p style="margin:0 0 10px;"><strong>Payment Received:</strong><br>{{ $paymentEvent->occurred_local }}@if($paymentEvent->ip) from IP {{ $paymentEvent->ip }}@endif</p>
      @endif
      @if($propertyTitle)
      <p style="margin:0;"><strong>Property:</strong><br>{{ $propertyTitle }}@if($propertyCode) ({{ $propertyCode }})@endif</p>
      @endif
    </div>

    @include('emails.bank_verification.partials._invoice_table')

    <p><strong>Payment Method:</strong><br>{{ $paidWith }}</p>

    <div style="background:#fff8e1;border:1px solid #fde68a;border-radius:6px;padding:15px;margin:25px 0;">
      <strong>What happens next:</strong>
      The {{ config('app.name') }} team will check your report, file it with FrontLobby and update you within
      <strong>{{ $slaHours }} hours</strong>.
    </div>

    <div style="text-align:center;margin:30px 0;">
      <a href="{{ $statusUrl }}"
         style="display:inline-block;background:#1f4b99;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:6px;font-weight:600;">
        View Report Status
      </a>
    </div>

    <p style="font-size:13px;color:#6b7280;">{{ $issuerLine }}</p>

    @if(!empty($receiptUrl))
    <div style="text-align:center;margin:35px 0;">
      <a href="{{ $receiptUrl }}" target="_blank" rel="noopener noreferrer"
        style="background:#28a745;color:#fff;text-decoration:none;padding:14px 30px;border-radius:6px;display:inline-block;font-weight:600;">
        View Stripe Receipt
      </a>
    </div>
    @endif

    <p>Thank you,<br><strong>{{ config('app.name') }}</strong></p>
  </div>

  <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
    © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
  </div>
</div>
