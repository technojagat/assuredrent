{{-- add/update by tanmay das 28-10-26: landlord's copy of an income-verification request -- same look as the
     tenant's "Income Verification Request" email (emails.bank_verification.*) --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
    Your income verification request for {{ $tenantName }} has been sent.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

    <!-- Header -->
    <div style="background:#1f4b99;padding:30px;text-align:center;">
        <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
            Income Verification Request Sent
        </h1>
    </div>

    <!-- Body -->
    <div style="padding:35px;color:#374151;line-height:1.7;">

        <p style="margin-top:0;">
            Hello <strong>{{ $landlordName }}</strong>,
        </p>

        <p>
            Your request has been sent. <strong>{{ $tenantName }}</strong> has been emailed a secure link to verify their
            income and banking information through our banking partner, and the request is also shown on their dashboard.
        </p>

        <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">

            <p style="margin:0 0 10px 0;">
                <strong>Tenant:</strong><br>
                {{ $tenantName }}@if($tenantCode) ({{ $tenantCode }})@endif
            </p>

            <p style="margin:0 0 10px 0;">
                <strong>Property:</strong><br>
                {{ $propertyTitle }}@if($propertyCode) ({{ $propertyCode }})@endif
                @if($propertyAddress)<br><span style="color:#6b7280;">{{ $propertyAddress }}</span>@endif
            </p>

            <p style="margin:0 0 10px 0;">
                <strong>Application Reference:</strong><br>
                {{ $applicationId }}
            </p>

            <p style="margin:0;">
                <strong>Request Sent On:</strong><br>
                {{ optional($sentAt)->format('M j, Y g:i A') ?? now()->format('M j, Y g:i A') }}
            </p>

        </div>

        @if($expiresAt)
        <div style="background:#fff8e1;border:1px solid #fde68a;border-radius:6px;padding:15px;margin:25px 0;">
            <strong>Link valid until:</strong> {{ $expiresAt->format('M j, Y g:i A') }}<br>
            If the tenant does not complete it by then, you can send a new request.
        </div>
        @endif

        <p>
            We will email you as soon as the tenant completes the verification. You can follow its status on the application:
        </p>

        <div style="text-align:center;margin:30px 0;">
            <a href="{{ $applicationUrl }}"
               style="display:inline-block;background:#1f4b99;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:6px;font-weight:600;">
                View Application
            </a>
        </div>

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
