{{-- add/update by tanmay das 11-12-26: admin alert for a new Canadian Criminal Record Check (same layout as the
     income-verification emails) --}}
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">
  {{ $landlordName }} requested a {{ $levelShort }} Canadian Criminal Record Check for {{ $tenantName }}.
</div>

<div style="max-width:650px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;">

  <div style="background:#1f4b99;padding:30px;text-align:center;">
    <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:600;">
      New Criminal Record Check Request
    </h1>
  </div>

  <div style="padding:35px;color:#374151;line-height:1.7;">

    <p style="margin-top:0;">
      Landlord <strong>{{ $landlordName }}</strong> (ID {{ $landlordCode }}) requested a
      <strong>{{ $levelShort }}</strong> Canadian Criminal Record Check for tenant
      <strong>{{ $tenantName }}</strong> (ID {{ $tenantCode }}).
    </p>

    @if(!$checkUuid)
    <div style="background:#fdecea;border:1px solid #f5c2c7;border-radius:6px;padding:15px;margin:25px 0;color:#842029;">
      <strong>Action needed:</strong> the payment succeeded but the check could not be created at Credibled.
      @if($credibledError)<br><span style="font-size:13px;">{{ $credibledError }}</span>@endif
      <br>Please retry it from the admin panel or create it manually, and reply to the landlord within 72 hours.
    </div>
    @endif

    <div style="background:#f9fafb;border-left:4px solid #1f4b99;padding:15px 20px;margin:25px 0;">
      <p style="margin:0 0 10px;"><strong>Check Level:</strong><br>{{ $levelLabel }}</p>
      <p style="margin:0 0 10px;"><strong>Application Reference:</strong><br>{{ $applicationRef }}</p>
      @if($propertyTitle)
      <p style="margin:0 0 10px;"><strong>Property:</strong><br>{{ $propertyTitle }}@if($propertyCode) ({{ $propertyCode }})@endif</p>
      @endif
      <p style="margin:0 0 10px;"><strong>Invoice / Order:</strong><br>{{ $invoiceNo }} / {{ $orderId }}</p>
      <p style="margin:0 0 10px;"><strong>AssuredRent Price (pre-tax):</strong><br>${{ $assuredAmount }} CAD &nbsp;<span style="color:#6b7280;">(charged ${{ $total }} incl. tax)</span></p>
      <p style="margin:0 0 10px;"><strong>Credibled Cost:</strong><br>${{ $credibledAmount }} CAD</p>
      <p style="margin:0 0 10px;"><strong>Margin (pre-tax):</strong><br>${{ $marginAmount }} CAD</p>
      <p style="margin:0;"><strong>Credibled Check:</strong><br>
        @if($checkUuid)
          {{ $checkUuid }} &mdash; {{ $credibledStatus ?: 'Submitted' }}
        @else
          Not created
        @endif
      </p>
    </div>

    <div style="text-align:center;margin:30px 0;">
      <a href="{{ $adminUrl }}"
         style="display:inline-block;background:#1f4b99;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:6px;font-weight:600;">
        Open in Admin Panel
      </a>
    </div>

    <p>
      Thank you,<br>
      <strong>{{ config('app.name') }}</strong>
    </p>

  </div>

  <div style="background:#f3f4f6;padding:20px;text-align:center;font-size:12px;color:#6b7280;">
    © {{ now()->year }} {{ config('app.name') }}. All rights reserved.
  </div>

</div>
