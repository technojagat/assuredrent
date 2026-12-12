{{-- add/update by tanmay das 11-12-26: landlord invoice for a Canadian Criminal Record Check -- same layout and invoice
     table as the income-verification invoice (emails.bank_verification.invoice) --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
  {{ $preheader }}
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

  <div style="background:#1f4b99;padding:30px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
      Payment Receipt / Invoice
    </h1>
  </div>

  <div style="padding:35px;color:#374151;line-height:1.7;">

    <p style="margin-top:0;">
      Hello <strong>{{ $landlordName }}</strong>,
    </p>

    <p>
      Thank you for your payment. Your <strong>{{ $levelLabel }}</strong> request for
      <strong>{{ $tenantName }}</strong> has been received. Your invoice details are below.
    </p>

    <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">

      <p style="margin:0 0 10px;">
        <strong>Invoice Date:</strong><br>
        {{ $invoiceDate }}
      </p>

      <p style="margin:0 0 10px;">
        <strong>Invoice Number:</strong><br>
        {{ $invoiceNo }}
      </p>

      <p style="margin:0 0 10px;">
        <strong>Order ID:</strong><br>
        {{ $orderId }}
      </p>

      <p style="margin:0 0 10px;">
        <strong>Application Reference:</strong><br>
        {{ $applicationRef }}
      </p>

      @if($propertyTitle)
      <p style="margin:0;">
        <strong>Property:</strong><br>
        {{ $propertyTitle }}@if($propertyCode) ({{ $propertyCode }})@endif
      </p>
      @endif

    </div>

    @include('emails.bank_verification.partials._invoice_table')

    <p>
      <strong>Payment Method:</strong><br>
      {{ $paidWith }}
    </p>

    <div style="background:#fff8e1;border:1px solid #fde68a;border-radius:6px;padding:15px;margin:25px 0;">
      <strong>What happens next:</strong>
      The {{ config('app.name') }} team will review your request and respond within <strong>72 hours</strong>.
      @if($submitted)
        The tenant has been sent a secure link to complete the check. We will email you when the result is ready, and
        you can follow its status on the application at any time.
      @else
        Our team is setting up the check with our screening partner and will contact you if anything else is needed.
      @endif
    </div>

    <div style="text-align:center;margin:30px 0;">
      <a href="{{ $statusUrl }}"
         style="display:inline-block;background:#1f4b99;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:6px;font-weight:600;">
        View Check Status
      </a>
    </div>

    <p style="font-size:13px;color:#6b7280;">
      {{ $issuerLine }}
    </p>

    @if(!empty($receiptUrl))
    <div style="text-align:center;margin:35px 0;">
      <a href="{{ $receiptUrl }}" target="_blank" rel="noopener noreferrer"
        style="background:#28a745;color:#fff;text-decoration:none;padding:14px 30px;border-radius:6px;display:inline-block;font-weight:600;">
        View Stripe Receipt
      </a>
    </div>
    @endif

    <p>
      Thank you,<br>
      <strong>{{ config('app.name') }}</strong>
    </p>

  </div>

  <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
    © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
  </div>

</div>
