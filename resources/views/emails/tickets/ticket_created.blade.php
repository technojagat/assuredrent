{{-- add/update by tanmay das 18-07-26 --}}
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
              <strong>Ticket Number:</strong> {{ $ticket->ticket_number }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Issue Type:</strong> {{ $ticket->issue_type }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Submitted Date:</strong> {{ $dateStr }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0; margin-top:8px;">
              <strong>Your Description:</strong><br>
              <div style="margin-top:4px; padding:8px; background:#fff; border:1px solid #e5e7eb; border-radius:6px;">
                {{ $ticket->description }}
              </div>
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Status:</strong>
              <span style="color:#f59e0b;">Open</span>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <div style="margin-top: 16px; padding: 12px; background: #fef3c7; border: 1px solid #f59e0b; border-radius: 8px;">
    <p style="margin: 0; font-size: 14px;">
      <strong>💡 What happens next?</strong><br>
      Our support team will review your ticket and reply as soon as possible. You'll receive an email once it's resolved.
    </p>
  </div>
@endsection
