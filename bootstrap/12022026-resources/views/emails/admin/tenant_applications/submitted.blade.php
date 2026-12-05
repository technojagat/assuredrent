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
              <strong>Tenant:</strong> {{ $user->name }} (ID: {{ $profile->application_id }})
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Status:</strong> {{ $profile->status ?? '—' }}
            </td>
          </tr>
<!--           <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>References:</strong> {{ $referencesCount }}
            </td>
          </tr>
          <tr>
            <td style="font-size:14px;color:#111827;padding:2px 0;">
              <strong>Documents:</strong> {{ $documentsCount }}
            </td>
          </tr> -->
        </table>
      </td>
    </tr>
  </table>

  @if(!empty($profile->living_address_line1) || !empty($profile->living_city_id))
    <p style="margin:12px 0 0;font-size:13px;color:#6b7280;">
      Some address/profile details may be available on the review page.
    </p>
  @endif
@endsection
