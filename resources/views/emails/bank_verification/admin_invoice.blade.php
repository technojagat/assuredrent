<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
  Financial Check payment notification.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

  <div style="background:#1f4b99;padding:30px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
      Financial Check Payment
    </h1>
    <p style="margin:10px 0 0;color:#dbeafe;">
      Admin Notification
    </p>
  </div>

  <div style="padding:35px;color:#374151;line-height:1.7;">

    <p>
      A Financial check payment has been completed.
    </p>

    <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">

      <p style="margin:0 0 10px;">
        <strong>Landlord:</strong><br>
        {{ $landlordName }} ({{ $landlordIdText }})
      </p>

      <p style="margin:0 0 10px;">
        <strong>Tenant:</strong><br>
        {{ $tenantName }} ({{ $tenantIdText }})
      </p>

      <p style="margin:0 0 10px;">
        <strong>Application ID:</strong><br>
        {{ $applicationIdText }}
      </p>

      <p style="margin:0 0 10px;">
        <strong>Property ID:</strong><br>
        {{ $propertyIdentifierText }}
      </p>

      <p style="margin:0 0 10px;">
        <strong>Invoice Number:</strong><br>
        {{ $invoiceNo }}
      </p>

      <p style="margin:0 0 10px;">
        <strong>Invoice Date:</strong><br>
        {{ $invoiceDate }}
      </p>

      <p style="margin:0;">
        <strong>Order ID:</strong><br>
        {{ $orderId }}
      </p>

    </div>

    @include('emails.bank_verification.partials._invoice_table')

    <p>
      <strong>Payment Method:</strong><br>
      {{ $paidWith }}
    </p>

    @isset($receiptUrl)

    <div style="text-align:center;margin:35px 0;">

      <a href="{{ $receiptUrl }}"
        target="_blank"
        rel="noopener noreferrer"
        style="background:#28a745;color:#fff;text-decoration:none;padding:14px 30px;border-radius:6px;display:inline-block;font-weight:600;">

        View Stripe Receipt

      </a>

    </div>

    @endisset

    <p>
      <strong>{{ config('app.name') }} System</strong>
    </p>

  </div>

  <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
    Internal payment notification.<br>
    © {{ now()->year }} {{ config('app.name') }}.
  </div>

</div>