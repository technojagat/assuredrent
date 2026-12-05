{{-- add/update by tanmay das 01-07-26 --}}
@extends('emails.layouts.base')

@section('banner', $heading)

@section('subheading')
  Hello {{ $landlordName }},
@endsection

@section('content')
  <p style="margin:0 0 14px 0;font-size:14px;line-height:1.6;">
    Good news — the background check for your tenant's application has been completed by our review team.
    You may now proceed with the next steps in your rental process.
  </p>

  <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0 16px 0;font-size:14px;">
    <tr>
      <td style="padding:6px 0;width:180px;color:#6b7280;">Application #</td>
      <td style="padding:6px 0;"><strong>{{ $applicationIdText }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:180px;color:#6b7280;">Tenant</td>
      <td style="padding:6px 0;"><strong>{{ $tenantName }}</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:180px;color:#6b7280;">Background Check Status</td>
      <td style="padding:6px 0;"><strong>Checked</strong></td>
    </tr>
    <tr>
      <td style="padding:6px 0;width:180px;color:#6b7280;">Reviewed On</td>
      <td style="padding:6px 0;"><strong>{{ $reviewedOn }}</strong></td>
    </tr>
  </table>

  @if(!empty($note))
    <p style="margin:0 0 8px 0;font-size:14px;line-height:1.6;color:#6b7280;">Reviewer's note:</p>
    <p style="margin:0 0 16px 0;padding:10px 14px;background:#f9fafb;border-left:3px solid #18152e;font-size:14px;line-height:1.6;">
      {{ $note }}
    </p>
  @endif

  <p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">
    You can view the application and proceed with the next steps here:
    <a href="{{ $applicationUrl }}">{{ $applicationUrl }}</a>
  </p>

  <p style="margin:16px 0 0;font-size:14px;line-height:1.6;">
    Thank you for using AssuredRent.
  </p>

  <p style="margin:8px 0 0;font-size:14px;line-height:1.6;">
    Best regards,<br>
    The AssuredRent Team
  </p>
@endsection
