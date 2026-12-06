@extends('layouts.admin')
@section('title','Landlord Ratings')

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

  // Has the logged-in tenant already rated / complained for this application?
  $hasMyRating = $appForUser
      ? \App\Models\LandlordRating::where('tenant_id', auth()->id())
            ->where('tenant_application_id', $appForUser->id)
            ->exists()
      : false;

  $myComplaint = $appForUser
      ? \App\Models\LandlordComplaint::where('tenant_id', auth()->id())
            ->where('tenant_application_id', $appForUser->id)
            ->first()
      : null;
@endphp

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0">
      <i class="fas fa-star mr-2"></i> Ratings for <span class="property-name">{{ $property->property_title ?? 'Property' }}</span>
    </h4>

    {{-- CTAs (right) --}}
    <div class="ml-auto d-flex align-items-center">
      @if($eligible)
        @if(!$hasMyRating)
          <a href="{{ route('tenant.rate-landlord.create', $appForUser->id) }}"
             class="btn btn-sm btn-outline-success mr-2" title="Rate Now">
            <i class="fas fa-star mr-1"></i> Rate Now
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
              <tr><th style="width:20%">Title</th><td><span class="property-name">{{ $property->property_title ?? '—' }}</span></td></tr>
              <tr><th>City</th><td>{{ $property->cityRelation->name ?? $property->property_city ?? '—' }}</td></tr>
              <tr><th>Rent</th><td>${{ number_format((float)($property->property_price ?? 0), 2) }}</td></tr>
            </table>
          </div>
        </div>
      </div>
    </div>

    {{-- Summary --}}
    @php $filled = (int) floor($avg); @endphp
    <div class="d-flex align-items-center mb-3">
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

    {{-- List --}}
    @forelse($ratings as $r)
      @php $isYou = (int)$r->tenant_id === (int)auth()->id(); @endphp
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
          <!-- Tenant:  --><strong>{{ optional($r->tenant)->name ?? '—' }} @if($isYou)<span class="text-success">(you)</span>@endif</strong>
         <!--  @if($r->application)
            · App ID: <span class="badge badge-dark">{{ optional($r->application)->application_id }}</span>
          @endif -->
        </div>
        @if(!empty($r->comment))
          <div class="mt-2">{{ $r->comment }}</div>
        @endif
      </div>
    @empty
      <div class="alert alert-light border">No ratings yet.</div>
    @endforelse

    <div class="mt-3 d-flex justify-content-center">
      {{ $ratings->links('pagination::bootstrap-4') }}
    </div>
  </div>
</div>
@endsection
