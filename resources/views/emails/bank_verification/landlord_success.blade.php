{{-- add/update by tanmay das 28-10-26: header + details border green (#28a745) -> AssuredRent blue (#1f4b99), like the other emails --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
    A tenant has successfully completed their income verification.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

    <!-- Header -->
    <div style="background:#1f4b99;padding:30px;text-align:center;">
        <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
            Tenant Income Verification Completed
        </h1>
    </div>

    <!-- Body -->
    <div style="padding:35px;color:#374151;line-height:1.7;">

        <p style="margin-top:0;">
            Hello <strong>{{ $landlordName }}</strong>,
        </p>

        <p>
            Good news! Your tenant <strong>{{ $tenantName }}</strong> has successfully completed their income verification for the rental application below.
        </p>

        <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">

            <p style="margin:0 0 10px 0;">
                <strong>Property:</strong><br>
                {{ $propertyLine }}
            </p>

            <p style="margin:0 0 10px 0;">
                <strong>Application Reference:</strong><br>
                {{ $applicationId }}
            </p>

            <p style="margin:0;">
                <strong>Verified On:</strong><br>
                {{ optional($verifiedAt)->format('M j, Y g:i A') }}
            </p>

        </div>

        <div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:6px;padding:15px;margin:25px 0;">

            <strong>Status:</strong><br>
            The tenant's income has been successfully verified.

        </div>

        <p>
            You may now continue reviewing the rental application and proceed with your normal approval process.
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

