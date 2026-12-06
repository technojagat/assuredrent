@extends('layouts.admin')
@section('title', 'Available Properties')

@push('styles')
<style>
  /* add/update by tanmay das 29-09-26: latest-properties cards. Own class names -- custom-style.css turns
     .d-flex.align-items-center into a column on phones. */
  .property-card { background: #fff; border: 1px solid #e3e7ed; border-radius: .75rem; overflow: hidden;
                   box-shadow: 0 1px 3px rgba(0,0,0,.06); display: flex; flex-direction: column; }
  .property-card-media { position: relative; display: block; aspect-ratio: 16 / 10; background: #e9ecef; overflow: hidden; margin: .75rem .75rem 0; border-radius: .5rem; }
  .property-card-media img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; z-index: 1; transition: transform .35s ease; }
  .property-card-placeholder { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: #adb5bd; }
  .property-card-badges { position: absolute; top: .6rem; left: .6rem; right: .6rem; z-index: 2; display: flex; flex-wrap: wrap; gap: .35rem; }
  .property-chip { display: inline-flex; align-items: center; gap: .3rem; font-size: .75rem; font-weight: 600; padding: .3rem .6rem; border-radius: .4rem; line-height: 1; }
  .property-chip-light { background: rgba(255,255,255,.92); color: #1C2E4A; }
  .property-chip.badge-warning { color: #212529; }
  .property-card-cta { position: absolute; left: .75rem; right: .75rem; bottom: .75rem; z-index: 2; text-align: center;
                       background: #13806b; color: #fff; font-weight: 700; padding: .6rem; border-radius: .4rem;
                       opacity: 0; transform: translateY(8px); transition: opacity .2s ease, transform .2s ease; }
  .property-card-media:hover .property-card-cta,
  .property-card-media:focus-visible .property-card-cta { opacity: 1; transform: none; }
  .property-card-media:hover img { transform: scale(1.04); }
  .property-card-media:focus-visible { outline: 3px solid #13806b; outline-offset: 2px; }
  .property-card-body { padding: .9rem 1rem 1rem; display: flex; flex-direction: column; gap: .5rem; flex: 1; }
  .property-card-top { display: flex; flex-direction: row; justify-content: space-between; align-items: flex-start; gap: .75rem; }
  .property-card-title { font-size: 1rem; font-weight: 600; margin: 0; line-height: 1.35; min-width: 0;
                         display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
  .property-card-title a { color: #1C2E4A; }
  .property-card-price { font-weight: 700; font-size: 1.05rem; color: #1C2E4A; white-space: nowrap; }
  .property-card-price i { font-size: .85rem; }
  .property-card-meta { display: flex; flex-direction: row; justify-content: space-between; align-items: flex-start; gap: .75rem; }
  .property-card-meta-left { min-width: 0; }
  .property-card-address { color: #6c757d; font-size: .88rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .property-card-id { color: #8a939c; font-size: .75rem; }
  .property-card-type { color: #4a5563; font-size: .88rem; white-space: nowrap; }
  .property-card-features { list-style: none; padding: 0; margin: auto 0 0; display: flex; flex-wrap: wrap; gap: .4rem 1.1rem; color: #4a5563; font-size: .88rem; }
  .property-card-features i { color: #1C2E4A; margin-right: .25rem; }
  /* add/update by tanmay das 07-10-26: tabs + rented chip */
  .property-tabs { margin-bottom: 1rem; }
  .property-tabs .nav-link { font-weight: 600; color: #1C2E4A; }
  .property-tabs .nav-link.active { color: #00695a; }
  .property-chip-rented { background: #1C2E4A; color: #fff; }
  .property-card-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; margin-top: .25rem; }
  @media (hover: none) { .property-card-cta { opacity: 1; transform: none; } }
  @media (prefers-reduced-motion: reduce) { .property-card-media img, .property-card-cta { transition: none; } }
</style>
@endpush

@section('content')
<div class="container-fluid">
  <div class="card">
    <div class="card-header">
      <h4 class="mb-0">
        <i class="fas fa-home mr-1"></i> Properties
      </h4>
    </div>

    <div class="card-body">
      {{-- add/update by tanmay das 07-10-26: every property as cards, newest first, in two tabs --
           Available (approved, not rented by anyone) and My Rented Properties (rented by this tenant).
           The old "latest 10 cards + View More table" split is gone. --}}
      <ul class="nav nav-tabs property-tabs">
        <li class="nav-item">
          <a class="nav-link {{ $tab === 'available' ? 'active' : '' }}" href="{{ route('tenant.properties.index') }}"
             @if($tab === 'available') aria-current="page" @endif>
            <i class="fas fa-search-location mr-1"></i> Available<span class="d-none d-sm-inline"> Properties</span>
            <span class="badge badge-pill badge-success ml-1">{{ $availableCount }}</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ $tab === 'rented' ? 'active' : '' }}" href="{{ route('tenant.properties.index', ['tab' => 'rented']) }}"
             @if($tab === 'rented') aria-current="page" @endif>
            <i class="fas fa-key mr-1"></i> My Rented<span class="d-none d-sm-inline"> Properties</span>
            <span class="badge badge-pill badge-dark ml-1">{{ $rentedCount }}</span>
          </a>
        </li>
      </ul>

      {{-- Filters --}}
      <form method="GET" class="mb-3">
        @if($tab === 'rented')<input type="hidden" name="tab" value="rented">@endif
        <div class="form-row">
          <div class="col-md-3 mb-2">
            <input type="text" name="postal_code" value="{{ request('postal_code') }}" class="form-control postal-format" placeholder="Postal Code" aria-label="Postal Code">
          </div>
          <div class="col-md-2 mb-2">
            <select name="bhk" class="form-control" aria-label="BHK">
              <option value="">BHK</option>
              @for ($i = 1; $i <= 5; $i++)
                <option value="{{ $i }}" {{ request('bhk') == $i ? 'selected' : '' }}>{{ $i }} BHK</option>
              @endfor
            </select>
          </div>
          <div class="col-md-2 mb-2">
            <input type="number" name="price_min" value="{{ request('price_min') }}" class="form-control" placeholder="Min Price" aria-label="Min Price">
          </div>
          <div class="col-md-2 mb-2">
            <input type="number" name="price_max" value="{{ request('price_max') }}" class="form-control" placeholder="Max Price" aria-label="Max Price">
          </div>
          <div class="col-md-3 mb-2 d-flex">
            <button class="btn btn-sm btn-primary mr-2" type="submit">
              <i class="fas fa-search"></i> Filter
            </button>
            <a href="{{ route('tenant.properties.index', $tab === 'rented' ? ['tab' => 'rented'] : []) }}" class="btn btn-sm btn-light">Reset</a>
          </div>
        </div>
      </form>

      @if($properties->isEmpty())
      <div class="text-center text-muted py-4">
        {{ $tab === 'rented' ? 'You have not rented any property yet.' : 'No properties found.' }}
      </div>
      @else
      <div class="row">
        @foreach($properties as $property)
        @php
          $app = $property->tenantApplications->first();
          $cover = $property->images->first();
          $appBadge = ['Approved' => 'success', 'Pending' => 'warning', 'Rejected' => 'danger'][$app->status ?? ''] ?? 'secondary';
          $location = collect([$property->property_address, $property->property_city, $property->property_state])->filter()->implode(', ');
          // Rented tab: the application that rented it (Approved + agreement number)
          $rentedApp = $tab === 'rented'
              ? $property->tenantApplications->first(fn ($a) => $a->status === 'Approved' && $a->agreement_id)
              : null;
        @endphp
        <div class="col-12 col-md-6 col-xl-4 mb-4">
          <div class="property-card h-100">
            <a href="{{ route('tenant.properties.show', $property->id) }}" class="property-card-media" aria-label="View {{ $property->property_title }}">
              @if($cover)
              <img src="{{ asset('public/' . $cover->image_path) }}" alt="{{ $property->property_title }}" loading="lazy"
                   onerror="this.remove();">
              @endif
              <span class="property-card-placeholder" aria-hidden="true"><i class="fas fa-home"></i></span>

              <span class="property-card-badges">
                @if($rentedApp)
                <span class="property-chip property-chip-rented"><i class="fas fa-key"></i> Rented{{ $rentedApp->final_move_on_date ? ' · Move-in ' . \Carbon\Carbon::parse($rentedApp->final_move_on_date)->format('d M Y') : '' }}</span>
                @else
                  @if($property->available_from)
                  <span class="property-chip property-chip-light"><i class="far fa-calendar-alt"></i> Available {{ $property->available_from->format('d M Y') }}</span>
                  @endif
                  @if($app)
                  <span class="property-chip badge-{{ $appBadge }}"><i class="fas fa-folder-open"></i> {{ $app->status }}</span>
                  @endif
                @endif
              </span>

              <span class="property-card-cta"><i class="fas fa-eye mr-1"></i> View Property</span>
            </a>

            <div class="property-card-body">
              <div class="property-card-top">
                <h5 class="property-card-title">
                  <a href="{{ route('tenant.properties.show', $property->id) }}" title="{{ $property->property_title }}"><span class="property-name">{{ $property->property_title }}</span></a>
                </h5>
                <div class="property-card-price"><i class="fas fa-dollar-sign"></i> {{ number_format((float) $property->property_price) }}</div>
              </div>

              <div class="property-card-meta">
                <div class="property-card-meta-left">
                  <div class="property-card-address" title="{{ $location }}">{{ $location ?: '—' }}</div>
                  @if($property->property_identifier)
                  <div class="property-card-id">ID {{ $property->property_identifier }}</div>
                  @endif
                </div>
                @if($property->house_type)
                <div class="property-card-type"><i class="fas fa-home"></i> {{ $property->house_type }}</div>
                @endif
              </div>

              <ul class="property-card-features">
                <li><i class="fas fa-bed" aria-hidden="true"></i> {{ $property->no_of_bedrooms ?? '—' }} bd</li>
                <li><i class="fas fa-bath" aria-hidden="true"></i> {{ $property->no_of_washrooms ?? '—' }} ba</li>
                @if($property->pet_friendly)
                <li><i class="fas fa-paw" aria-hidden="true"></i> Pets Ok</li>
                @endif
                @if($property->parking_type && $property->parking_type !== 'none')
                <li><i class="fas fa-car" aria-hidden="true"></i> Parking</li>
                @endif
              </ul>

              @if($rentedApp)
              <div class="property-card-actions">
                <span class="small">Agreement No. <span class="application-no">{{ $rentedApp->agreement_id }}</span></span>
                <a href="{{ route('tenant.applications.show', ['application' => $rentedApp->id, 'tab' => 'agreement']) }}" class="btn btn-sm btn-outline-primary ml-auto">
                  <i class="fas fa-file-signature mr-1"></i> View Agreement
                </a>
              </div>
              @endif
            </div>
          </div>
        </div>
        @endforeach
      </div>

      @if($properties->hasPages())
      <div class="d-flex justify-content-center">
        {{ $properties->onEachSide(1)->links('pagination::bootstrap-4') }}
      </div>
      @endif
      @endif
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  $(function () {
    $('[data-toggle="tooltip"]').tooltip()
  })
</script>
@endpush
