{{-- resources/views/landlord/dashboard.blade.php --}}
@extends('layouts.admin')
@section('title', 'Landlord Dashboard')

@push('styles')
<style>
  @include('partials.stat-pill-styles')
</style>
@endpush

@section('content')
<div class="container-fluid">

  {{-- add/update by tanmay das 05-11-26: overview cards like the admin dashboard; the full applications list is on its own
       page (landlord.applications.received) --}}
  <div class="landlord-dash-head">
    <h1 class="landlord-dash-title">Dashboard</h1>
    {{-- add/update by tanmay das 06-11-26: Create New Property removed from the dashboard on request (still under Properties)
    <a href="{{ route('landlord.properties.create') }}" class="btn btn-primary">
      <i class="fas fa-plus-circle mr-1"></i> Create New Property
    </a> --}}
  </div>

  {{-- add/update by tanmay das 06-11-26: pastel boxes with an icon, like the top row of the admin dashboard (was olive pills) --}}
  @php
    $dashCards = [
      ['n' => $stats['applications'], 'label' => 'Applications Received', 'sub' => 'on all your properties', 'icon' => 'fa-inbox',      'bg' => '#93C5FD', 'fg' => '#1E3A8A', 'url' => route('landlord.applications.received')],
      ['n' => $stats['new'],          'label' => 'New Applications',      'sub' => 'not viewed yet',         'icon' => 'fa-envelope',   'bg' => '#FCA5A5', 'fg' => '#7F1D1D', 'url' => route('landlord.applications.received'), 'alert' => true],
      ['n' => $stats['tenants'],      'label' => 'Total Tenants',         'sub' => 'with an agreement number','icon' => 'fa-user-friends','bg' => '#C4B5FD', 'fg' => '#4338CA', 'url' => route('landlord.current-tenants.index')], // add/update by tanmay das 06-11-26: the Current Tenants page
      ['n' => $stats['properties'],   'label' => 'Properties Listed',     'sub' => 'all statuses',           'icon' => 'fa-building',   'bg' => '#FCD34D', 'fg' => '#92400E', 'url' => route('landlord.properties.index')],
      ['n' => $stats['available'],    'label' => 'Available',             'sub' => 'approved, not rented',   'icon' => 'fa-door-open',  'bg' => '#6EE7B7', 'fg' => '#065F46', 'url' => route('landlord.properties.index')],
      ['n' => $stats['rented'],       'label' => 'Rented Out',            'sub' => 'agreement in place',     'icon' => 'fa-key',        'bg' => '#67E8F9', 'fg' => '#155E75', 'url' => route('landlord.properties.index', ['tab' => 'rented'])],
    ];
  @endphp
  <div class="row mb-1 landlord-dash-cards">
    @foreach($dashCards as $card)
    <div class="col-xl-4 col-md-6">
      <a href="{{ $card['url'] }}" class="landlord-dash-card">
        <div class="small-box" style="background:{{ $card['bg'] }};color:{{ $card['fg'] }}">
          <div class="inner">
            <h3>
              @if(!empty($card['alert']) && $card['n'] > 0)
              <span class="stat-pill-alert">{{ number_format($card['n']) }}</span>
              @else
              {{ number_format($card['n']) }}
              @endif
            </h3>
            <p class="mb-0">{{ $card['label'] }}</p>
            <small class="landlord-dash-card-sub">{{ $card['sub'] }}</small>
          </div>
          <div class="icon"><i class="fas {{ $card['icon'] }}" aria-hidden="true"></i></div>
        </div>
      </a>
    </div>
    @endforeach
  </div>

  {{-- add/update by tanmay das 06-11-26: the full Applications Received table, the same as the Applications page --}}
  {{-- add/update by tanmay das 06-11-26: table col-8, My Rating + Current Tenant col-4 --}}
  <div class="row">
    <div class="col-lg-8">
  @include('landlord.applications.partials.received-card', ['formUrl' => route('landlord.dashboard')])
    </div>

    <div class="col-lg-4">
      {{-- add/update by tanmay das 06-11-26: My Rating and Current Tenant back, beside the table (were hidden 05-11-26) --}}
      {{-- My Rating: add/update by tanmay das 06-11-26: only once the landlord has a rating --}}
      @if($avgRating)
      <div class="card card-outline card-warning mb-3">
        <div class="card-header">
          <h3 class="card-title mb-0"><i class="fas fa-star mr-2"></i>My Rating</h3>
        </div>
        <div class="card-body">
          <a href="{{ route('landlord.ratings.index') }}" class="text-decoration-none text-dark">
            <div class="d-flex align-items-center">
              <div class="mr-2">
                @for($i=1;$i<=5;$i++)
                  @if($i <=floor($avgRating))
                  <i class="fas fa-star" style="color:#FCD34D"></i>
                  @elseif($i - $avgRating < 1)
                    <i class="fas fa-star-half-alt" style="color:#FCD34D"></i>
                    @else
                    <i class="far fa-star" style="color:#FCD34D"></i>
                    @endif
                    @endfor
              </div>
              <span class="ml-1">{{ $avgRating }}
                <small class="text-muted">({{ $ratingsCount }} rating{{ $ratingsCount==1?'':'s' }})</small>
              </span>
            </div>
            <small class="text-muted d-block">Based on tenant feedback</small>
          </a>
          {{-- add/update by tanmay das 06-11-26: every rating, with who gave it and how many stars --}}
          <a href="{{ route('landlord.ratings.index') }}" class="btn btn-sm btn-outline-primary mt-2">
            <i class="fas fa-list mr-1" aria-hidden="true"></i> View All Ratings
          </a>
        </div>
      </div>
      @endif

      {{-- add/update by tanmay das 06-11-26: Current Tenant as a slider -- one slide per tenant with an agreement number,
           photo + name + Tenant ID; a slide opens that tenant's profile on the application page --}}
      <div class="card card-outline card-success">
        <div class="card-header d-flex align-items-center">
          <h3 class="card-title mb-0"><i class="fas fa-user-check mr-2"></i>Current {{ \Illuminate\Support\Str::plural('Tenant', max(1, $currentTenancy->count())) }}</h3>
          @if($currentTenancy->count() > 1)
          <span class="badge badge-success ml-2">{{ $currentTenancy->count() }}</span>
          @endif
        </div>
        <div class="card-body p-0">
          @if($currentTenancy->isEmpty())
          <div class="p-3 text-muted">No tenant yet.</div>
          @else
          <div id="currentTenantSlider" class="carousel slide tenant-slider" data-ride="carousel" data-interval="5000" data-pause="hover" aria-label="Current tenants">
            <div class="carousel-inner">
              @foreach($currentTenancy as $t)
              <div class="carousel-item {{ $loop->first ? 'active' : '' }}">
                <a href="{{ route('landlord.applications.show', ['application' => $t->application_id, 'tab' => 'tenant-profile']) }}"
                   class="tenant-slide" aria-label="View the profile of {{ $t->tenant_name }}">
                  <img src="{{ $t->avatar_url ?: \App\Support\DefaultAvatar::url() }}" alt="{{ $t->avatar_url ? 'Profile picture of ' . $t->tenant_name : '' }}"
                       class="tenant-slide-photo" width="72" height="72"
                       onerror="this.onerror=null;this.src='{{ \App\Support\DefaultAvatar::url() }}';">
                  {{-- add/update by tanmay das 06-11-26: details to the right of the photo --}}
                  <span class="tenant-slide-body">
                  <span class="tenant-slide-name">{{ $t->tenant_name }}</span>
                  @if($t->tenant_code)
                  <span class="badge badge-dark tenant-slide-id">{{ $t->tenant_code }}</span>
                  @endif
                  <span class="tenant-slide-meta"><span class="property-name">{{ $t->property_title }}</span></span>
                  @if($t->final_move_on_date)
                  <span class="tenant-slide-meta">Move-in {{ \Carbon\Carbon::parse($t->final_move_on_date)->format('d M Y') }}</span>
                  @endif
                  <span class="tenant-slide-link">View Profile <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i></span>
                  </span>
                </a>
              </div>
              @endforeach
            </div>
            @if($currentTenancy->count() > 1)
            <a class="carousel-control-prev" href="#currentTenantSlider" role="button" data-slide="prev" aria-label="Previous tenant">
              <span class="tenant-slider-arrow"><i class="fas fa-chevron-left" aria-hidden="true"></i></span>
            </a>
            <a class="carousel-control-next" href="#currentTenantSlider" role="button" data-slide="next" aria-label="Next tenant">
              <span class="tenant-slider-arrow"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
            </a>
            <ol class="carousel-indicators">
              @foreach($currentTenancy as $t)
              <li data-target="#currentTenantSlider" data-slide-to="{{ $loop->index }}" class="{{ $loop->first ? 'active' : '' }}" aria-label="Show {{ $t->tenant_name }}"></li>
              @endforeach
            </ol>
            @endif
          </div>
          @endif
        </div>
      </div>
    </div>
  </div>

  {{-- add/update by tanmay das 05-11-26: My Properties hidden on request (My Rating and Current Tenant moved up beside the
       Applications table on 06-11-26); change false to true to bring it back. --}}
  @if (false)
  {{-- Header Row: Properties + Rating + Current Tenant --}}
  <div class="row">
    <div class="col-lg-8 mb-3">
      <div class="card card-outline card-primary h-100">
        <div class="card-header d-flex justify-content-between align-items-center">
          <div class="d-flex align-items-center">
            <h3 class="card-title mb-0 mr-2">
              <i class="fas fa-home mr-2"></i>My Properties
            </h3>
            <span class="badge badge-primary">{{ $propertiesTotal }}</span>
          </div>
          <div class="card-tools ml-auto">
            <a href="{{ route('landlord.properties.create') }}" class="btn btn-sm btn-primary">
              <i class="fas fa-plus mr-1"></i>Create Property
            </a>
          </div>
        </div>

        <div class="card-body p-0">
          @if($myProperties->isEmpty())
          <div class="p-3 text-muted">No properties yet.</div>
          @else
          <ul class="list-group list-group-flush">
            @foreach($myProperties as $prop)
            {{-- add/update by tanmay das 01-09-26: title now links to the property details page,
                 and the plain "(ASR-...)" text became the badge used everywhere else for a
                 property ID. align-items-center → align-items-start so the status badge stays
                 level with the title instead of drifting down beside the two-line left column. --}}
            <li class="list-group-item d-flex justify-content-between align-items-start">
              {{-- add/update by tanmay das 07-10-26: 60x60 cover thumbnail beside the title --}}
              <span class="dash-property-row">
                @include('partials.property-cover-thumb', ['coverPath' => $prop->cover_image_path, 'coverTitle' => $prop->property_title])
              <span>
                <a href="{{ route('landlord.properties.show', $prop->id) }}"
                   data-toggle="tooltip" data-placement="top" title="View Property">
                  <strong><span class="property-name">{{ $prop->property_title }}</span></strong>
                </a>
                @if($prop->property_identifier)
                  <br/>
                  <span class="badge badge-dark" style="font-size: 0.7rem;">
                    <i class="fas fa-hashtag"></i>
                    {{ $prop->property_identifier }}
                  </span>
                @endif
              </span>
              </span>
              @php
              $status = strtolower($prop->property_status);
              $badge = match($status){
              'approved' => 'success',
              'pending' => 'secondary',
              'rejected' => 'danger',
              'rented-out' => 'dark',
              default => 'light'
              };
              @endphp
              <span class="badge badge-{{ $badge }}">{{ ucfirst($prop->property_status) }}</span>
            </li>
            @endforeach
          </ul>
          @endif
        </div>

        {{-- add/update by tanmay das 03-08-26: pagination (5/page) + View All --}}
        @if($myProperties->hasPages())
        <div class="card-footer">
          {{ $myProperties->onEachSide(1)->links('pagination::bootstrap-4') }}
        </div>
        @endif
        @if($propertiesTotal > 5)
        <div class="card-footer text-center">
          <a href="{{ route('landlord.properties.index') }}" class="btn btn-sm btn-outline-primary">
            View All
          </a>
        </div>
        @endif
      </div>
    </div>

  </div>
  @endif



</div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
      return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // add/update by tanmay das 22-08-26: this page's other tooltips use Bootstrap 4's
    // data-toggle="tooltip" (the convention everywhere else in the admin theme), which the
    // BS5-style init above never picks up - so they fell back to the plain browser title.
    $('[data-toggle="tooltip"]').tooltip();
  });
</script>
@endsection
