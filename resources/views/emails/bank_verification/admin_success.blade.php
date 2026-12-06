<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
    An income verification has been completed successfully.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

    <!-- Header -->
    <div style="background:#1f4b99;padding:30px;text-align:center;">
        <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
            Income Verification Completed
        </h1>
    </div>

    <!-- Body -->
    <div style="padding:35px;color:#374151;line-height:1.7;">

        <p style="margin-top:0;">
            Hello Admin,
        </p>

        <p>
            An income verification has been completed successfully and is now available for review.
        </p>

        <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">

            <p style="margin:0 0 10px 0;">
                <strong>Tenant:</strong><br>
                {{ $tenantName }}
            </p>

            <p style="margin:0 0 10px 0;">
                <strong>Property:</strong><br>
                {{ $propertyLine }}
            </p>

            <p style="margin:0 0 10px 0;">
                <strong>Application Reference:</strong><br>
                {{ $applicationId }}
            </p>

            <p style="margin:0 0 10px 0;">
                <strong>Verified On:</strong><br>
                {{ optional($verifiedAt)->format('M j, Y g:i A') }}
            </p>

            <p style="margin:0;">
                <strong>Status:</strong><br>
                {{ ucfirst($status) }}
            </p>

        </div>

        <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;padding:15px;margin:25px 0;">

            <strong>Notification:</strong><br>
            The tenant has successfully completed the income verification process. You may review the verification details in the admin dashboard if further action is required.

        </div>

        <p>
            Thank you,<br>
            <strong>{{ config('app.name') }}</strong>
        </p>

    </div>

    <!-- Footer -->
    <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
        This is an automated administrative notification.<br>
        © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
    </div>

</div>

