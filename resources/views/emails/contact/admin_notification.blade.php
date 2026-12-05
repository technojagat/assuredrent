{{-- add/update by tanmay das 01-08-26 --}}
@extends('emails.layouts.base')

@section('heading', $heading)
@section('subheading', $subheading)

@section('content')
  <table width="100%" role="presentation" style="margin:12px 0;">
    <tr>
      <td style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:16px;">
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
          {{-- add/update by tanmay das 29-08-26 --}}
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Mobile:</strong> <a href="tel:{{ $senderMobile }}">{{ $senderMobile }}</a>
            </td>
          </tr>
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
@endsection
