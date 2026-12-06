@extends('emails.layouts.base')

@php
  $subject    = 'Profile Approved';
  $heading    = "Congratulations, {$user->name}!";
  $subheading = 'Your tenant profile has been approved.';
  $actionUrl  = url('/tenant/properties');
  $actionText = 'Browse Properties';
  $preheader  = 'Your tenant profile has been approved. You can now apply to properties right away.';
@endphp

@section('heading', $heading)
@section('subheading', $subheading)

@section('content')
  <table width="100%" role="presentation" style="margin:16px 0;">
    <tr>
      <td style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;padding:16px;font-size:14px;color:#111827;">
        <strong>Approved on:</strong> {{ now()->format('d M Y') }}
      </td>
    </tr>
  </table>

  <p style="margin:0 0 20px;font-size:15px;color:#374151;">
    You can now apply to properties right away.
  </p>

  <p style="margin:24px 0 0;font-size:14px;color:#374151;">
    Thanks,<br>{{ config('app.name', 'AssuredRent') }}
  </p>
@endsection
