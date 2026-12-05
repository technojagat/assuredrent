@extends('layouts.admin')
@section('title','Landlord Complaints')

@section('content')
@php
  use Carbon\Carbon;
  // Find the current tenant's approved application for THIS property
  $appForUser = \App\Models\TenantApplication::where('tenant_id', auth()->id())
      ->where('property_id', $property->id)
      ->where('status', 'Approved')
      ->first();

  $eligible = false;
  if ($appForUser && $appForUser->final_move_on_date) {
      $final = $appForUser->final_move_on_date instanceof Carbon
          ? $appForUser->final_move_on_date->copy()
          : Carbon::parse($appForUser->final_move_on_date);
      $eligible = \App\Support\Settings::feedbackOpen($final); // add/update by tanmay das 19-10-26: waiting period from admin/settings
  }

  // This tenant's complaint for this specific application (any status)
  $myComplaint = $appForUser
      ? \App\Models\LandlordComplaint::where('tenant_id', auth()->id())
            ->where('tenant_application_id', $appForUser->id)
            ->latest()
            ->first()
      : null;

  // Helper to render a status badge
  function complaint_badge_class($status) {
      $s = strtolower((string)$status);
      return $s === 'approved' ? 'success' : ($s === 'rejected' ? 'danger' : 'warning');
  }
@endphp

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0">
      <i class="fas fa-exclamation-circle mr-2"></i>
      Complaints for <span class="property-name">{{ $property->property_title ?? 'Property' }}</span>
    </h4>

    {{-- CTAs (right) --}}
    <div class="ml-auto d-flex align-items-center">
      @if($eligible)
        {{-- Raise complaint (only if you haven't submitted one yet) --}}
        @if(!$myComplaint)
          <a href="{{ route('tenant.complaints.create', $appForUser->id) }}"
             class="btn btn-sm btn-outline-danger mr-2" title="Raise a complaint against this landlord / property">
            <i class="fas fa-exclamation-triangle mr-1"></i> Complain Now
          </a>
        @endif
      @endif

      <a href="{{ route('tenant.properties.index') }}" class="btn btn-sm btn-light">
        <i class="fas fa-arrow-left"></i> Back to Properties
      </a>
    </div>
  </div>

  <div class="card-body">
    {{-- Landlord & Property Info --}}
    <div class="row mb-3">
      
      <div class="col-md-12">
        <div class="card h-100">
          <div class="card-header"><i class="fas fa-home mr-1"></i> Property Info</div>
          <div class="card-body p-0">
            <table class="table mb-0">
              <tr><th style="width:40%">Title</th><td><span class="property-name">{{ $property->property_title ?? '—' }}</span></td></tr>
              <tr><th>City</th><td>{{ $property->cityRelation->name ?? $property->property_city ?? '—' }}</td></tr>
              <tr><th>Rent</th><td>${{ number_format((float)($property->property_price ?? 0), 2) }}</td></tr>
            </table>
          </div>
        </div>
      </div>
    </div>

    {{-- ===========================
         YOUR COMPLAINT (always shown if exists)
         =========================== --}}
    @if($myComplaint)
      @php
        $mineStatus = strtolower($myComplaint->status ?? 'pending');
        $mineBadge  = complaint_badge_class($mineStatus);
        $rawMineDate = $myComplaint->complaint_date ?? $myComplaint->created_at;
        $mineDate   = $rawMineDate ? Carbon::parse($rawMineDate)->format('d M Y') : '—';
      @endphp

      <div class="border rounded p-3 mb-4" style="border-color:#bee5eb;background:#f8fdff;">
        <div class="d-flex justify-content-between align-items-center">
          <div class="small">
            @if($myComplaint->status == 'pending' || $myComplaint->status == 'rejected')
            <span class="badge badge-{{ $mineBadge }}">{{ ucfirst($mineStatus) }}</span>
            @endif
            
            <span class="ml-2 font-weight-bold">Your complaint</span>

      <!--       @if(!empty($myComplaint->complaint_id))
              <span class="ml-2">· ID:
                <span class="badge badge-dark">{{ $myComplaint->complaint_id }}</span>
              </span>
            @endif -->
          </div>
          <div class="small text-muted">{{ $mineDate }}</div>
        </div>

        @if($mineStatus !== 'approved')
          <div class="mt-2 small text-muted">
            @if($mineStatus === 'pending')
              <i class="fas fa-hourglass-half mr-1"></i>
              <strong>Pending!</strong> waiting for Admin approval to publish
            @elseif($mineStatus === 'rejected')
              <i class="fas fa-ban mr-1"></i>
              <strong>Rejected by Admin</strong> (not published)
            @endif
          </div>
        @endif

        <div class="mt-2">
          <strong>Document:</strong>
          @if (\App\Support\StoredFile::exists($myComplaint->document_path))
            <a href="{{ asset('public/'.$myComplaint->document_path) }}" target="_blank">View</a>
          @else
            —
          @endif
        </div>

        @if(!empty($myComplaint->remark))
          <div class="mt-2">{{ $myComplaint->remark }}</div>
        @endif
      </div>
    @endif

    {{-- ===========================
         APPROVED COMPLAINTS (others)
         =========================== --}}
    @php
      // Prevent duplicate rendering if your approved complaint is already in the list
      $skipId = $myComplaint && strtolower($myComplaint->status) === 'approved' ? $myComplaint->id : null;
    @endphp

    @php $shownAny = false; @endphp
    @foreach($complaints as $c)
      @continue($skipId && $c->id == $skipId)
      @php
        $isYou   = (int)$c->tenant_id === (int)auth()->id();
        $rawDate = $c->complaint_date ?? $c->created_at;
        $date    = $rawDate ? Carbon::parse($rawDate)->format('d M Y') : '—';
      @endphp
      @php $shownAny = true; @endphp

      <div class="border rounded p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center">
          {{-- All items here are approved by design of the data fed in --}}
          <div class="small">
            <span class="badge badge-success">Approved</span>

            @if(!empty($c->complaint_id))
              <span class="ml-2">· ID:
                <span class="badge badge-dark">{{ $c->complaint_id }}</span>
              </span>
            @endif
          </div>
          <div class="small text-muted">{{ $date }}</div>
        </div>

        <div class="mt-2 text-muted small">
          <strong>
            {{ optional($c->tenant)->name ?? '—' }}
            @if($isYou)<span class="text-success">(you)</span>@endif
          </strong>
        </div>

        <div class="mt-2">
          <strong>Document:</strong>
          @if (\App\Support\StoredFile::exists($c->document_path))
            <a href="{{ asset('public/'.$c->document_path) }}" target="_blank">View</a>
          @else
            —
          @endif
        </div>

        @if(!empty($c->remark))
          <div class="mt-2">{{ $c->remark }}</div>
        @endif
      </div>
    @endforeach

    @if(!$shownAny && !$myComplaint)
      <div class="alert alert-light border">No complaints found.</div>
    @endif

    <div class="mt-3 d-flex justify-content-center">
      {{ $complaints->links('pagination::bootstrap-4') }}
    </div>
  </div>
</div>
@endsection
