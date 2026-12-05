@extends('layouts.admin')
@section('title','Tenant Ratings — '.($tenant->name ?? 'Tenant'))

@section('content')
@php
  use Carbon\Carbon;

  // Find the latest approved application between this tenant & logged-in landlord
  $eligibleApp = \App\Models\TenantApplication::with('property')
      ->where('tenant_id', $tenant->id)
      ->where('status', 'Approved')
      ->whereHas('property', function($q){
          $q->where('user_id', auth()->id()); // only landlord’s own properties
      })
      ->orderByDesc('final_move_on_date')
      ->first();

  // Check eligibility (waiting period from admin/settings)
  $eligible = false;
  if ($eligibleApp && $eligibleApp->final_move_on_date) {
      $final = $eligibleApp->final_move_on_date instanceof Carbon
          ? $eligibleApp->final_move_on_date->copy()
          : Carbon::parse($eligibleApp->final_move_on_date);
      $eligible = \App\Support\Settings::feedbackOpen($final); // add/update by tanmay das 19-10-26: waiting period from admin/settings
  }

  // Check if landlord has already rated this tenant for that app
  $alreadyRated = false;
  if ($eligibleApp) {
      $alreadyRated = \App\Models\TenantRating::where('tenant_id', $tenant->id)
          ->where('landlord_id', auth()->id())
          ->where('tenant_application_id', $eligibleApp->id)
          ->exists();
  }
@endphp

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center flex-wrap">
    <h4 class="mb-0">
      <i class="fas fa-star mr-2"></i>
      Ratings for {{ $tenant->name ?? 'Tenant' }}
    </h4>

    <div class="ml-auto d-flex align-items-center">
      {{-- Show "Rate Now" button only if eligible and not already rated --}}
      @if($eligible && !$alreadyRated && $eligibleApp)
        <a href="{{ route('landlord.tenants.rate.create', $eligibleApp->id) }}"
           class="btn btn-sm btn-outline-success mr-2"
           title="Rate this Tenant">
          <i class="fas fa-star mr-1"></i> Rate Now
        </a>
      @endif

      <a href="{{ url()->previous() }}" class="btn btn-light btn-sm">
        <i class="fas fa-arrow-left mr-1"></i> Back
      </a>
    </div>
  </div>

  <div class="card-body">

    {{-- Summary --}}
    <div class="d-flex align-items-center mb-3">
      @php $filled = (int) floor($avg); @endphp
      <div class="mr-3">
        @for($i=1;$i<=5;$i++)
          <i class="{{ $i <= $filled ? 'fas' : 'far' }} fa-star text-warning"></i>
        @endfor
      </div>
      <div>
        <strong>{{ number_format((float)$avg, 2) }}</strong>
        <span class="text-muted">/ 5</span>
        <span class="text-muted ml-2">({{ $count }} rating{{ $count===1?'':'s' }})</span>
      </div>
    </div>

    {{-- Ratings list --}}
    @forelse($ratings as $r)
      @php $isYou = (int)$r->landlord_id === (int)auth()->id(); @endphp

      <div class="border rounded p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            @for($i=1;$i<=5;$i++)
              <i class="{{ $i <= (int)$r->rating ? 'fas' : 'far' }} fa-star text-warning"></i>
            @endfor
            <span class="ml-2 font-weight-bold">{{ $r->rating }}/5</span>
          </div>
          <div class="small text-muted">
            {{ optional($r->rated_at)->format('d M Y') ?? optional($r->created_at)->format('d M Y') }}
          </div>
        </div>

        <div class="mt-2 text-muted small">
          From:
          <strong>
            {{ optional($r->landlord)->name ?? 'Unknown Landlord' }}
            @if($isYou)
              <span class="text-success">(you)</span>
            @endif
          </strong>
        </div>

        @if(!empty($r->comment))
          <div class="mt-2">{{ $r->comment }}</div>
        @endif
      </div>
    @empty
      <div class="alert alert-light border">
        No ratings found for this tenant yet.
      </div>
    @endforelse

    {{-- Pagination --}}
    <div class="mt-3">
      {{ $ratings->links('pagination::bootstrap-4') }}
    </div>
  </div>
</div>
@endsection
