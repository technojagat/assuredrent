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
              <strong>Submitted By:</strong> 
              {{ $ticket->user->name ?? '—' }}
              <span class="muted" style="color:#6b7280;">({{ ucfirst($ticket->user_role) }})</span>
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Email:</strong> {{ $ticket->user->email ?? '—' }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Phone:</strong> {{ $ticket->user->mobile ?? '—' }}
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
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Status:</strong> 
              <span style="color:#f59e0b;">{{ ucfirst($ticket->status) }}</span>
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0; margin-top:8px;">
              <strong>Description:</strong><br>
              <div style="margin-top:4px; padding:8px; background:#fff; border:1px solid #e5e7eb; border-radius:6px;">
                {{ $ticket->description }}
              </div>
            </td>
          </tr>
          @if(!empty($ticket->document_path))
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Document:</strong>
              <a href="{{ asset('public/'.$ticket->document_path) }}" target="_blank" style="color:#2563eb;">
                View Document
              </a>
            </td>
          </tr>
          @endif
        </table>
      </td>
    </tr>
  </table>
@endsection