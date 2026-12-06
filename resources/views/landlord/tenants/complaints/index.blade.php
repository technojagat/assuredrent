@extends('layouts.admin')
@section('title','Tenant Complaints — '.($tenant->name ?? 'Tenant'))

@section('content')
@php
  use Carbon\Carbon;

  // Find the latest approved application of this tenant under the logged-in landlord
  $eligibleAppForMe = \App\Models\TenantApplication::with('property')
    ->where('tenant_id', $tenant->id)
    ->where('status', 'Approved')
    ->whereHas('property', function($q){
      $q->where('user_id', auth()->id()); // property belongs to this landlord
    })
    ->orderByDesc('final_move_on_date')
    ->first();

  // eligibility: waiting period (admin/settings) after final_move_on_date
  $eligible = false;
  if ($eligibleAppForMe && $eligibleAppForMe->final_move_on_date) {
      $final = $eligibleAppForMe->final_move_on_date instanceof Carbon
          ? $eligibleAppForMe->final_move_on_date->copy()
          : Carbon::parse($eligibleAppForMe->final_move_on_date);
      $eligible = \App\Support\Settings::feedbackOpen($final); // add/update by tanmay das 19-10-26: waiting period from admin/settings
  }

  // Has the logged-in landlord already complained for this (latest) eligible app?
  $alreadyComplained = false;
  if ($eligibleAppForMe) {
      $alreadyComplained = \App\Models\TenantComplaint::where('tenant_id', $tenant->id)
          ->where('landlord_id', auth()->id())
          ->where('tenant_application_id', $eligibleAppForMe->id)
          ->exists();
  }

  // Helper for badge class
  $statusBadge = function ($status) {
    $s = strtolower((string)$status);
    return $s === 'approved' ? 'success' : ($s === 'rejected' ? 'danger' : 'warning');
  };

  // Fetch the logged-in landlord's most recent complaint for this tenant (any status)
  $myComplaint = \App\Models\TenantComplaint::with(['application.property'])
    ->where('tenant_id', $tenant->id)
    ->where('landlord_id', auth()->id())
    ->latest()
    ->first();

  // For duplicate-avoidance (if the controller already includes approved items)
  $skipId = $myComplaint ? $myComplaint->id : null;
  $myStatus = $myComplaint ? strtolower($myComplaint->status ?? 'pending') : null;
  if ($myStatus !== 'approved') {
    $skipId = null; // only skip if approved because list below probably includes approved only
  }
@endphp

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0">
      <i class="fas fa-exclamation-circle mr-2 text-danger"></i>
      Complaints for {{ $tenant->name ?? 'Tenant' }}
    </h4>

    <div class="ml-auto d-flex align-items-center">
      {{-- Show CTA only if eligible and not already complained --}}
      @if($eligible && !$alreadyComplained && $eligibleAppForMe)
        <a href="{{ route('landlord.tenants.complaints.create', $eligibleAppForMe->id) }}"
           class="btn btn-sm btn-outline-danger mr-2"
           title="Raise a complaint for this tenant">
          <i class="fas fa-exclamation-triangle mr-1"></i> Complaint Now
        </a>
      @endif

      <a href="{{ url()->previous() }}" class="btn btn-light btn-sm">
        <i class="fas fa-arrow-left mr-1"></i> Back
      </a>
    </div>
  </div>

  <div class="card-body">

    {{-- Tenant summary --}}
    <div class="mb-3">
      <table class="table table-kv mb-0">
        <tbody>
          <tr>
            <th style="width:22%">Tenant</th>
            <td>{{ $tenant->name ?? '—' }}</td>
          </tr>
          <tr>
            <th>Email</th>
            <td>{{ $tenant->email ?? '—' }}</td>
          </tr>
          <tr>
            <th>Phone</th>
            <td>{{ $tenant->mobile ?? '—' }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    {{-- ================
         YOUR complaint
         ================ --}}
    @if($myComplaint)
      @php
        $bClass = $statusBadge($myComplaint->status ?? 'pending');
        $rawMyDate = $myComplaint->complaint_date ?? $myComplaint->created_at;
        $date      = $rawMyDate ? Carbon::parse($rawMyDate)->format('d M Y') : '—';
        $prop      = optional($myComplaint->application)->property ?? ($myComplaint->property ?? null);
        $isPendingOrRejected = in_array(strtolower($myComplaint->status ?? 'pending'), ['pending','rejected'], true);
      @endphp

      <div class="border rounded p-3 mb-4" style="border-color:#bee5eb;background:#f8fdff;">
        <div class="d-flex justify-content-between align-items-center">
          <div class="small">
           @if($myComplaint->status == 'pending' || $myComplaint->status == 'rejected')
            <span class="badge badge-{{ $bClass }}">{{ ucfirst(strtolower($myComplaint->status ?? 'pending')) }}</span>
            @endif
            <span class="ml-2 font-weight-bold">Your complaint</span>

<!--             @if(!empty($myComplaint->complaint_id))
              <span class="ml-2">· ID:
                <span class="badge badge-dark">{{ $myComplaint->complaint_id }}</span>
              </span>
            @endif -->

<!--             @if($prop)
              <span class="ml-2">
                <i class="fas fa-home text-muted mr-1"></i><span class="property-name">{{ $prop->property_title }}</span>
              </span>
            @endif -->
          </div>
          <div class="small text-muted">{{ $date }}</div>
        </div>

        @if($isPendingOrRejected)
          <div class="mt-2 small text-muted">
            @if(strtolower($myComplaint->status ?? 'pending') === 'pending')
              <i class="fas fa-hourglass-half mr-1"></i>
              <strong>Pending!</strong> waiting for Admin approval to publish.
            @else
              <i class="fas fa-ban mr-1"></i>
              <strong>Rejected by Admin</strong> (not published).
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
         The rest (usually approved-only)
         =========================== --}}
    @php $shownAny = false; @endphp
    @forelse($complaints as $c)
      @continue($skipId && $c->id == $skipId) {{-- avoid double-show if your approved complaint is in the list --}}
      @php
        $status = strtolower($c->status ?? 'approved');
        $badge  = $statusBadge($status);
        $rawDate = $c->complaint_date ?? $c->created_at;
        $date    = $rawDate ? Carbon::parse($rawDate)->format('d M Y') : '—';
        $prop    = optional($c->application)->property ?? ($c->property ?? null);
        $isYou   = (int)($c->landlord_id) === (int)auth()->id();
      @endphp
      @php $shownAny = true; @endphp

      <div class="border rounded p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center">
          <div class="small">
            <span class="badge badge-{{ $badge }}">{{ ucfirst($status) }}</span>

            @if(!empty($c->complaint_id))
              <span class="ml-2">· ID:
                <span class="badge badge-dark">{{ $c->complaint_id }}</span>
              </span>
            @endif

            @if($prop)
              <span class="ml-2">
                <i class="fas fa-home text-muted mr-1"></i><span class="property-name">{{ $prop->property_title }}</span>
              </span>
            @endif
          </div>
          <div class="small text-muted">{{ $date }}</div>
        </div>

        <div class="mt-2 small text-muted">
          From: <strong>{{ optional($c->landlord)->name ?? '—' }}</strong>
          @if($isYou)<span class="text-success">(you)</span>@endif
          @if(!empty($c->application?->application_id))
            <span class="ml-2">· App ID:
              <span class="badge badge-dark">{{ $c->application->application_id }}</span>
            </span>
          @endif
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
    @empty
      @if(!$myComplaint)
        <div class="alert alert-light border mb-0">
          No complaints for this tenant yet.
        </div>
      @endif
    @endforelse

    @if($complaints instanceof \Illuminate\Pagination\LengthAwarePaginator)
      <div class="mt-3">
        {{ $complaints->links('pagination::bootstrap-4') }}
      </div>
    @endif
  </div>
</div>
@endsection
