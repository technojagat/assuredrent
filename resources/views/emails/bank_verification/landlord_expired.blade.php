<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
    A tenant's income verification request has expired.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

    <!-- Header -->
    <div style="background:#1f4b99;padding:30px;text-align:center;">
        <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
            Income Verification Expired
        </h1>
    </div>

    <!-- Body -->
    <div style="padding:35px;color:#374151;line-height:1.7;">

        <p style="margin-top:0;">
            Hello <strong>{{ $landlordName }}</strong>,
        </p>

        <p>
            The income verification request sent to <strong>{{ $tenantName }}</strong> for the rental application below has expired without being completed.
        </p>

        <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">

            <p style="margin:0 0 10px 0;">
                <strong>Property:</strong><br>
                {{ $propertyLine }}
            </p>

            <p style="margin:0;">
                <strong>Application Reference:</strong><br>
                {{ $applicationId }}
            </p>

        </div>

        <div style="background:#fdecea;border:1px solid #f5c6cb;border-radius:6px;padding:15px;margin:25px 0;">
            <strong>Expired:</strong><br>
            The verification request expired on
            <strong>{{ $expiresAt->format('M j, Y') }}</strong>.
        </div>

        <p>
            If the tenant still intends to proceed with the rental application, you may send them a new income verification request.
        </p>

        <p>
            Thank you,<br>
            <strong>{{ config('app.name') }}</strong>
        </p>

    </div>

    <!-- Footer -->
    <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
        This email was sent regarding a rental application.<br>
        © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
    </div>

</div>

