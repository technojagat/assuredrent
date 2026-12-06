@extends('emails.layouts.base')

@section('heading', $heading)
@section('subheading', $subheading)

@section('content')
  <p style="margin:0 0 14px 0;font-size:14px;color:#111827;">
    Hello,
  </p>

  <p style="margin:0 0 14px 0;font-size:14px;color:#111827;">
    Your complaint <strong>has been {{ $status }}</strong>.
  </p>

  @if($status === 'Rejected' && !empty($rejectReason))
    <div style="margin:8px 0 16px;background:#fff7f7;border:1px solid #fde2e2;border-radius:10px;padding:12px;">
      <strong>Reason for Rejection:</strong>
      <div style="margin-top:6px;">{{ $rejectReason }}</div>
    </div>
  @endif

  <table width="100%" role="presentation" style="margin:12px 0;">
    <tr>
      <td style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:16px;">
        <table role="presentation" width="100%">
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Complaint ID:</strong> {{ $complaint->complaint_id ?? '—' }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Date:</strong> {{ $dateStr ?? '—' }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Status:</strong> {{ ucfirst($complaint->status ?? 'pending') }}
            </td>
          </tr>
          @php
            $against = $isLandlordCase ? 'Landlord/Property' : 'Tenant';
          @endphp
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Type:</strong> Against {{ $against }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Remark:</strong> {{ $complaint->remark ?? '—' }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Document:</strong>
              @if(!empty($complaint->document_path))
                <a href="{{ asset('public/'.$complaint->document_path) }}" target="_blank">View</a>
              @else
                —
              @endif
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  {{-- Parties --}}
  <h4 style="margin:16px 0 8px;font-size:16px;">Parties</h4>
  <table width="100%" role="presentation" style="margin:8px 0;">
    <tr>
      <td style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:16px;">
        @if($isLandlordCase)
          <div style="font-size:14px;color:#111827;padding:2px 0;">
            <strong>Tenant:</strong>
            {{ $complaint->tenant->name ?? '—' }}
            <span class="muted" style="color:#6b7280;">{{ $complaint->tenant->email ?? '' }}</span>
          </div>
          <div style="font-size:14px;color:#111827;padding:2px 0;">
            <strong>Landlord:</strong>
            {{ $complaint->landlord->name ?? '—' }}
            <span class="muted" style="color:#6b7280;">{{ $complaint->landlord->email ?? '' }}</span>
          </div>
        @else
          <div style="font-size:14px;color:#111827;padding:2px 0;">
            <strong>Tenant:</strong>
            {{ $complaint->tenant->name ?? '—' }}
            <span class="muted" style="color:#6b7280;">{{ $complaint->tenant->email ?? '' }}</span>
          </div>
          <div style="font-size:14px;color:#111827;padding:2px 0;">
            <strong>Landlord (Complainant):</strong>
            {{ $complaint->landlord->name ?? '—' }}
            <span class="muted" style="color:#6b7280;">{{ $complaint->landlord->email ?? '' }}</span>
          </div>
        @endif
        <div style="font-size:14px;color:#111827;padding:2px 0;">
          <strong>Property:</strong>
          {{ $complaint->property->property_title ?? $complaint->property->title ?? '—' }}
        </div>
      </td>
    </tr>
  </table>
@endsection
