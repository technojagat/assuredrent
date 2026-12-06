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
              <strong>Date:</strong> {{ $dateStr ?? '—' }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Rating:</strong> {{ $rating->rating }}/5
            </td>
          </tr>
          @if(!empty($rating->comment))
            <tr>
              <td style="font-size:14px;color:#111827;padding:2px 0;">
                <strong>Comment:</strong> {{ $rating->comment }}
              </td>
            </tr>
          @endif
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>From (Landlord):</strong> {{ optional($rating->landlord)->name ?? '—' }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Property:</strong> {{ optional($rating->property)->property_title ?? '—' }}
            </td>
          </tr>
          @if(!empty($rating->application?->application_id))
            <tr>
              <td style="font-size:14px;color:#111827;padding:2px 0;">
                <strong>Application ID:</strong> {{ $rating->application->application_id }}
              </td>
            </tr>
          @endif
        </table>
      </td>
    </tr>
  </table>
@endsection
