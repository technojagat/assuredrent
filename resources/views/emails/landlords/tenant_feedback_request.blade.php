@extends('emails.layouts.base')

@section('heading', $heading)

{{-- add/update by tanmay das 28-10-26: blue banner header; the greeting moves into the content because the layout
     hides the plain heading whenever a banner is set --}}
@section('banner')
  Tenant Reference Request
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    <strong>{{ $tenantName }}</strong> is completing a rental profile on <strong>AssuredRent</strong> and has listed you as
    their current landlord. As part of our tenant verification, we would be grateful for a short reference about their tenancy.
  </p>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;"><strong>Tenant details</strong></p>
  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Name</td>
      <td style="padding:6px 0;"><strong>{{ $tenantName }}</strong></td>
    </tr>
    @if(!empty($tenantId))
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Tenant ID</td>
      <td style="padding:6px 0;">{{ $tenantId }}</td>
    </tr>
    @endif
    @if(!empty($tenantMobile))
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Contact number</td>
      <td style="padding:6px 0;"><a href="tel:{{ preg_replace('/[^\d+]/', '', $tenantMobile) }}">{{ $tenantMobile }}</a></td>
    </tr>
    @endif
    @if(!empty($tenantEmail))
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Email</td>
      <td style="padding:6px 0;"><a href="mailto:{{ $tenantEmail }}">{{ $tenantEmail }}</a></td>
    </tr>
    @endif
    @if(!empty($rentalAddress))
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Rental address</td>
      <td style="padding:6px 0;">{{ $rentalAddress }}</td>
    </tr>
    @endif
    @if(!empty($livingSince))
    <tr>
      <td style="padding:6px 0;width:170px;color:#6b7280;vertical-align:top;">Living there since</td>
      <td style="padding:6px 0;">{{ $livingSince }}</td>
    </tr>
    @endif
  </table>

  <p style="margin:16px 0 8px 0;font-size:14px;line-height:1.6;">
    <strong>Please reply to this email with your answers to the following:</strong>
  </p>
  {{-- add/update by tanmay das 07-10-26: questions + 0-10 scale as in the reference email format; answered on the
       page the Reply button opens (no login, confirmed with a code sent to this address) --}}
  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 16px 0;font-size:13px;">
    @foreach($questions as $question)
    <tr>
      <td style="padding:8px 0 2px 0;color:#111827;">{{ $question }}</td>
    </tr>
    <tr>
      <td style="padding:0 0 8px 0;color:#374151;font-family:Consolas,Menlo,monospace;letter-spacing:1px;">|@for($i = 0; $i <= 10; $i++){{ $i }}|@endfor</td>
    </tr>
    @endforeach
    <tr>
      <td style="padding:8px 0 2px 0;color:#111827;">{{ $commentsQuestion }}</td>
    </tr>
    <tr>
      <td style="padding:0 0 8px 0;color:#374151;">({{ $commentsMax }} Char Text Box)</td>
    </tr>
  </table>

  <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 18px 0;">
    <tr>
      <td style="border-radius:8px;background:#13806b;">
        <a href="{{ $replyUrl }}" target="_blank" rel="noopener"
           style="display:inline-block;padding:12px 32px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:8px;">Reply</a>
      </td>
    </tr>
  </table>
  <p style="margin:0 0 12px 0;font-size:12px;line-height:1.5;color:#6b7280;">
    If the button doesn't work, copy this link into your browser:<br>
    <a href="{{ $replyUrl }}" style="word-break:break-all;">{{ $replyUrl }}</a>
  </p>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    Simply hit <strong>Reply</strong> — your response comes straight to the AssuredRent team and is used only to verify
    this tenant's rental history. You'll be asked for a one-time code sent to this email address before your answers are submitted.
  </p>

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    If you do not know this person or did not rent to them, please let us know at
    <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>.
  </p>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Thank you for your time,<br>
    The AssuredRent Team
  </p>
@endsection
