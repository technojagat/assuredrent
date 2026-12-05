@extends('emails.layouts.base')

{{-- add/update by tanmay das 04-12-26: income verification failed -- one view for the tenant and the landlord --}}
@section('heading', $heading)

@section('banner')
  Income Verification Not Completed
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>

  @if($isLandlord)
    <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
      The income verification you requested for <strong>{{ $tenantName }}</strong> could not be completed.
      Inverite reported it as unsuccessful, so no income report is available for this request.
    </p>
  @else
    <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
      Your income verification could not be completed. This can happen when the bank connection is cancelled,
      times out or is declined by the bank.
    </p>
  @endif

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 16px 0;font-size:14px;">
    @if($isLandlord)
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Tenant</td>
      <td style="padding:6px 0;"><strong>{{ $tenantName }}</strong>@if($tenantCode) ({{ $tenantCode }})@endif</td>
    </tr>
    @endif
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Application No.</td>
      <td style="padding:6px 0;"><strong>{{ $applicationNo }}</strong></td>
    </tr>
    @if(!empty($propertyTitle))
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Property</td>
      <td style="padding:6px 0;">{{ $propertyTitle }}@if(!empty($propertyId)) ({{ $propertyId }})@endif</td>
    </tr>
    @endif
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Status</td>
      <td style="padding:6px 0;color:#b91c1c;"><strong>Not completed</strong> &middot; {{ $failedAt }}</td>
    </tr>
  </table>

  <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">
    @if($isLandlord)
      You can send a new income verification request to the tenant from the application page.
    @else
      @if($selfRequested ?? false)
        You can start a new income verification from the Income Verification tab on your profile.
      @else
        If you still want to complete it, please ask your landlord to send you a new verification link.
      @endif
    @endif
  </p>

  {{-- the button comes from the layout ($actionUrl / $actionText) --}}
@endsection
