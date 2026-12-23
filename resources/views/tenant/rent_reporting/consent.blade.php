{{-- add/update by tanmay das 22-12-26: tenant approves / declines Rent Payment Reporting (FrontLobby) --}}
@extends('layouts.admin')
@section('title', 'Rent Payment Reporting Consent')

@section('content')
@php
  $property = $application?->property;
  $rentTerms = \App\Models\TenantApplication::rentTermsText($application?->final_rent_amount, $application?->rent_due_day);
  [$cClass, $cText] = \App\Models\RentReportingConsent::badgeFor($consent);
@endphp
<div class="container">
  <div class="card card-outline card-info">
    <div class="card-header d-flex align-items-center flex-wrap">
      <h3 class="card-title mb-0"><i class="fas fa-file-invoice-dollar mr-2" aria-hidden="true"></i>Rent Payment Reporting Consent</h3>
      <span class="badge badge-{{ $cClass }} ml-auto">{{ $cText }}</span>
    </div>
    <div class="card-body">
      <p>
        Your landlord <strong>{{ $landlord?->display_name ?: ($landlord?->name ?? 'Landlord') }}</strong> would like your permission
        to report the rent payments for this tenancy to <strong>FrontLobby</strong>, a rent reporting bureau, through {{ config('app.name') }}.
      </p>

      <dl class="row mb-3">
        <dt class="col-sm-4">Landlord</dt>
        <dd class="col-sm-8">{{ $landlord?->display_name ?: ($landlord?->name ?? '—') }}</dd>
        <dt class="col-sm-4">Property</dt>
        <dd class="col-sm-8">{{ $property?->property_title ?? '—' }} @if($property?->property_identifier)<span class="badge badge-dark">{{ $property->property_identifier }}</span>@endif</dd>
        @if($property?->property_address ?? null)
        <dt class="col-sm-4">Address</dt>
        <dd class="col-sm-8">{{ $property->property_address }}</dd>
        @endif
        <dt class="col-sm-4">Agreement Number</dt>
        <dd class="col-sm-8"><span class="application-no">{{ $application?->agreement_id }}</span></dd>
        <dt class="col-sm-4">Rent Terms</dt>
        <dd class="col-sm-8">{{ $rentTerms ?? '—' }}</dd>
        <dt class="col-sm-4">Application</dt>
        <dd class="col-sm-8">
          <a href="{{ route('tenant.applications.show', $application->id) }}">{{ $application->application_id ?: '#' . $application->id }}</a>
        </dd>
        <dt class="col-sm-4">Requested On</dt>
        <dd class="col-sm-8">{{ optional($consent->requested_at)->format('d M Y, g:i A') ?? '—' }}</dd>
      </dl>

      @if($consent->isPending())
        <form method="POST" action="{{ route('tenant.rent-reporting.consent.respond', $token) }}" id="rprConsentForm">
          @csrf
          @include('rent_reporting._tz_input')
          {{-- add/update by tanmay das 22-12-26: how the grace period works --}}
          <div class="alert alert-info small">
            Your landlord can report a missed rent payment only after the rent due date and before the grace period ends
            ({{ \App\Services\RentPaymentScheduleService::graceDays() }} days after the due date). If nothing is reported by the end of the
            grace period, that month is automatically recorded as <strong>paid</strong>.
          </div>
          <div class="alert alert-light border">
            <div class="custom-control custom-checkbox">
              <input type="checkbox" class="custom-control-input @error('confirm') is-invalid @enderror" id="rprConfirm" name="confirm" value="1">
              <label class="custom-control-label" for="rprConfirm">{{ \App\Models\RentReportingConsent::CONSENT_TEXT }}</label>
              @error('confirm')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
          </div>
          @error('decision')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
          <div class="d-flex flex-wrap">
            <button type="submit" name="decision" value="approve" class="btn btn-success mr-2 mb-2">
              <i class="fas fa-check mr-1" aria-hidden="true"></i> Approve
            </button>
            <button type="submit" name="decision" value="decline" class="btn btn-outline-danger mb-2"
              onclick="return confirm('Decline rent payment reporting for this tenancy?');">
              <i class="fas fa-times mr-1" aria-hidden="true"></i> Decline
            </button>
          </div>
        </form>
      @else
        <div class="alert {{ $consent->isApproved() ? 'alert-success' : 'alert-secondary' }} mb-0">
          You {{ $consent->isApproved() ? 'approved' : 'declined' }} this request on
          {{ optional($consent->responded_at)->format('d M Y, g:i A') }}.
          @if($consent->isApproved() && $consent->consent_text)
            <div class="small mt-2"><em>{{ $consent->consent_text }}</em></div>
          @endif
        </div>
      @endif
    </div>
  </div>
</div>
@endsection
