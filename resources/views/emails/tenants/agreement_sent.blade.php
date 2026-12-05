@extends('emails.layouts.base')

{{-- add/update by tanmay das 06-10-26: "Finalize Tenant" -- agreement + move-in inspection form to the tenant.
     Landlord NAME only, no landlord contact details. --}}
@section('heading', $heading)

{{-- add/update by tanmay das 28-10-26: blue banner header; the greeting moves into the content because the layout
     hides the plain heading whenever a banner is set --}}
@section('banner')
  Rental Agreement Ready to Sign
@endsection

@section('content')
  <h2 style="margin:0 0 8px 0;font-size:22px;line-height:1.3;color:#111827;">{{ $heading }}</h2>
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Good news! <strong>{{ $landlordName }}</strong> has chosen you as the tenant for
    @if(!empty($propertyTitle))<strong>{{ $propertyTitle }}</strong>@else the property you applied for @endif
    and has sent you the rental agreement to sign.
  </p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:210px;color:#6b7280;vertical-align:top;">Application No.</td>
      <td style="padding:6px 0;"><strong>{{ $applicationNo }}</strong></td>
    </tr>
    @if(!empty($agreementNo))
    <tr>
      <td style="padding:6px 0;width:210px;color:#6b7280;vertical-align:top;">Agreement No.</td>
      <td style="padding:6px 0;"><strong>{{ $agreementNo }}</strong></td>
    </tr>
    @endif
    @if(!empty($meetingDate))
    <tr>
      <td style="padding:6px 0;width:210px;color:#6b7280;vertical-align:top;">Your meeting with the landlord</td>
      <td style="padding:6px 0;">{{ $meetingDate }}</td>
    </tr>
    @endif
    @if(!empty($moveInDate))
    <tr>
      <td style="padding:6px 0;width:210px;color:#6b7280;vertical-align:top;">Your move-in date</td>
      <td style="padding:6px 0;"><strong>{{ $moveInDate }}</strong></td>
    </tr>
    @endif
    @if(!empty($signByDate))
    <tr>
      <td style="padding:6px 0;width:210px;color:#6b7280;vertical-align:top;">Sign &amp; upload the agreement by</td>
      <td style="padding:6px 0;"><strong style="color:#b91c1c;">{{ $signByDate }}</strong></td>
    </tr>
    @endif
  </table>

  @if($hasAgreement || $hasInspection)
  <p style="margin:0 0 6px 0;font-size:14px;line-height:1.6;"><strong>Attached to this email:</strong></p>
  <ul style="margin:0 0 16px 18px;padding:0;font-size:14px;line-height:1.7;">
    @if($hasAgreement)<li>Your rental agreement (lease). Please read it carefully before you sign.</li>@endif
    @if($hasInspection)<li>Move-in inspection form. Fill it in with your landlord on move-in day to record the condition of the unit.</li>@endif
  </ul>
  @endif

  <p style="margin:0 0 6px 0;font-size:14px;line-height:1.6;"><strong>What to do next:</strong></p>
  <ol style="margin:0 0 16px 18px;padding:0;font-size:14px;line-height:1.7;">
    <li>Read the attached agreement carefully.</li>
    <li>Sign the agreement.</li>
    <li>Upload the signed copy on the <strong>Agreement</strong> tab of your application{!! !empty($signByDate) ? ' by <strong>' . e($signByDate) . '</strong>' : '' !!}.</li>
    @if($hasInspection)<li>On move-in day, fill in the inspection form with your landlord and upload it on the same <strong>Agreement</strong> tab.</li>@endif
  </ol>

  <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">
    Your landlord will issue your agreement number once they have reviewed your signed copy.
  </p>

  @if(!empty($applicationUrl))
  <p style="margin:0 0 16px 0;font-size:14px;line-height:1.6;">
    <a href="{{ $applicationUrl }}" style="display:inline-block;padding:10px 18px;background:#1c79c7;color:#ffffff;text-decoration:none;border-radius:6px;">Upload your signed agreement</a>
  </p>
  @endif

  <p style="margin:0;font-size:13px;line-height:1.6;color:#6b7280;">
    Questions? Reply to this email{{ !empty($supportEmail) ? ' or write to ' . $supportEmail : '' }} and the AssuredRent team will help.
  </p>
@endsection
