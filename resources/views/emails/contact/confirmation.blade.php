{{-- add/update by tanmay das 01-08-26 --}}
@extends('emails.layouts.base')

@section('heading', $heading)
@section('subheading', $subheading)

@section('content')
  <p style="margin:0 0 16px;font-size:14px;color:#111827;">
    Hi {{ $senderName }},
  </p>
  <p style="margin:0 0 16px;font-size:14px;color:#111827;">
    Thank you for contacting AssuredRent. Our team has received your message and will get back to you within 24 hours.
  </p>

  {{-- add/update by tanmay das 29-08-26: was the message body alone; the sender now gets back
       every detail they submitted, laid out like the admin notification. --}}
  <table width="100%" role="presentation" style="margin:12px 0;">
    <tr>
      <td style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:16px;">
        <div style="font-size:13px;color:#6b7280;margin-bottom:8px;">What you sent us:</div>

        <table role="presentation" width="100%">
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Name:</strong> {{ $senderName }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Email:</strong> <a href="mailto:{{ $senderEmail }}">{{ $senderEmail }}</a>
            </td>
          </tr>
          @if(!empty($senderMobile))
            <tr>
              <td style="font-size:14px;color:#111827;padding:2px 0;">
                <strong>Mobile:</strong> <a href="tel:{{ $senderMobile }}">{{ $senderMobile }}</a>
              </td>
            </tr>
          @endif
          <tr>
            <td style="font-size:14px;color:#111827;padding:8px 0 2px;">
              <strong>Message:</strong><br>
              <div style="margin-top:4px;padding:8px;background:#fff;border:1px solid #e5e7eb;border-radius:6px;white-space:pre-line;">
                {{ $messageBody }}
              </div>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <p style="margin:16px 0 0;font-size:13px;color:#6b7280;">
    If any of these details are wrong, just reply to this email with the correction.
  </p>
@endsection
