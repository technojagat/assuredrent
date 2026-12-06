{{-- add/update by tanmay das 28-10-26: header + details border green (#28a745) -> AssuredRent blue (#1f4b99), like the other emails --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
    Your income verification has been completed successfully.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

    <!-- Header -->
    <div style="background:#1f4b99;padding:30px;text-align:center;">
        <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
            Income Verification Complete
        </h1>
    </div>

    <!-- Body -->
    <div style="padding:35px;color:#374151;line-height:1.7;">

        <p style="margin-top:0;">
            Hello <strong>{{ $tenantName }}</strong>,
        </p>

        <p>
            Thank you! Your income verification has been completed successfully{{ !empty($selfRequested) ? ' and saved on your tenant profile.' : ' and submitted as part of your rental application.' }}
        </p>

        <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">

            @if(!empty($propertyLine))
            <p style="margin:0 0 10px 0;">
                <strong>Property:</strong><br>
                {{ $propertyLine }}
            </p>
            @endif

            <p style="margin:0 0 10px 0;">
                <strong>{{ !empty($selfRequested) ? 'Reference' : 'Application Reference' }}:</strong><br>
                {{ $applicationId }}
            </p>

            <p style="margin:0;">
                <strong>Verified On:</strong><br>
                {{ optional($verifiedAt)->format('M j, Y g:i A') }}
            </p>

        </div>

        @unless(!empty($selfRequested))
        <p>
            Your landlord has been notified that your income verification has been completed. No further action is required unless they contact you for additional information.
        </p>
        @endunless

        <p>
            Thank you,<br>
            <strong>{{ config('app.name') }}</strong>
        </p>

    </div>

    <!-- Footer -->
    <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
        This email was sent regarding {{ !empty($selfRequested) ? 'your income verification' : 'your rental application' }}.<br>
        © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
    </div>

</div>