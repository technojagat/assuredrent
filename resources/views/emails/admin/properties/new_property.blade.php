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
              <strong>Submitted by:</strong> {{ optional($property->user)->name ?? '—' }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Address:</strong> {{ $property->property_address }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>City / State:</strong> {{ $property->property_city }}, {{ $property->property_state }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Price:</strong> {{ $property->property_price }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Status:</strong> {{ ucfirst($property->property_status) }}
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  @if($property->images->count())
    <p style="margin:8px 0 0;font-size:13px;color:#6b7280;">
      {{ $property->images->count() }} image(s) uploaded.
    </p>
  @endif
@endsection
