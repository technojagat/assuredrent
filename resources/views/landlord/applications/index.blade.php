@extends('layouts.admin')

@section('title', 'Applications — ' . $property->property_title)

@section('content')
@php use Carbon\Carbon; @endphp
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0">
      <i class="fas fa-users mr-1"></i>
      Applications for: <span class="property-name">{{ $property->property_title }}</span>
    </h4>

    <a href="{{ route('landlord.properties.index') }}" class="btn btn-sm btn-light ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back to My Properties
    </a>
  </div>

  {{-- add/update by tanmay das 19-10-26: status tabs, like the other list pages --}}
  @php
    $appTabs = [
      'Pending'  => ['fas fa-hourglass-half', 'warning'],
      'Approved' => ['fas fa-check-circle',   'success'],
      'Rejected' => ['fas fa-times-circle',   'danger'],
    ];
  @endphp
  <div class="card-body pb-0">
    <ul class="nav nav-tabs mb-3">
      @foreach($appTabs as $key => [$icon, $color])
        <li class="nav-item">
          <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
             href="{{ route('landlord.properties.applications.index', $key === 'Pending' ? [$property] : [$property, 'status' => $key]) }}"
             @if($tab === $key) aria-current="page" @endif>
            <i class="{{ $icon }} mr-1"></i> {{ $key }}
            <span class="badge badge-pill badge-{{ $color }} ml-1">{{ $counts[$key] }}</span>
          </a>
        </li>
      @endforeach
    </ul>
  </div>

  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped table-hover mb-0">
        <thead class="thead-dark">
          <tr>
            <th>#</th>
            <th>Tenant</th>
            <th>Application No.</th>
            <th>Status</th>
            <th>Background Check</th>
           <!--  <th>Submitted</th> -->
            <!-- <th class="text-center" style="width:160px;">Ratings</th>
            <th class="text-center" style="width:140px;">Complaints</th> -->
            <th style="width: 160px;" class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($apps as $i => $app)
            @php
              $badge = [
                'Approved' => 'success',
                'Pending'  => 'warning',
                'Rejected' => 'danger',
              ][$app->status] ?? 'secondary';

              $tenantId = $app->tenant_id;

              // Ratings summary (across all landlords for this tenant)
              $___stats = \App\Models\TenantRating::where('tenant_id', $tenantId)
                ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as total')
                ->first();
              $___avg   = $___stats->avg_rating ? round((float)$___stats->avg_rating, 2) : 0;
              $___cnt   = (int) ($___stats->total ?? 0);
              $___fill  = (int) floor($___avg);

              // Approved complaints count for this tenant (any landlord)
              $___complaintsApproved = \App\Models\TenantComplaint::where('tenant_id', $tenantId)
                ->where('status','approved')
                ->count();

              // eligibility (leased + waiting period from admin/settings)
              $isLeased      = $app->status === 'Approved' && $app->final_move_on_date;
              $is3MonthsPast = $isLeased ? \App\Support\Settings::feedbackOpen($app->final_move_on_date) : false; // add/update by tanmay das 19-10-26: waiting period from admin/settings

              // safe checks for single rating/complaint tied to this app (your relations)
              $hasRating    = optional($app->tenantRating)->exists ?? (bool) $app->tenantRating;
              $hasComplaint = optional($app->tenantComplaint)->exists ?? (bool) $app->tenantComplaint;
            @endphp

            <tr>
              <td>{{ $apps->firstItem() + $i }}</td>
              <td>{{ optional($app->tenant)->name ?? '—' }}</td>
              <td><span class="application-no">{{ $app->application_id }}</span></td>
              <td><span class="badge badge-{{ $badge }}">{{ $app->status }}</span></td>
              <td>
                <a href="{{ route('landlord.background.index', $app->id) }}"
                         class="btn btn-sm btn-primary ml-2 mb-2 py-1 mt-2">
                        <i class="fas fa-search mr-1"></i> Background Check
                      </a>
              </td>
             <!--  <td>{{ optional($app->submitted_at)->format('d M Y') ?: '—' }}</td> -->

     
           <!--    <td class="text-center align-middle">
                <a href="{{ route('landlord.tenants.ratings.index', $tenantId) }}" class="text-decoration-none" title="View all ratings for this tenant">
                  <div class="mb-1">
                    @for($s=1;$s<=5;$s++)
                      <i class="{{ $s <= $___fill ? 'fas' : 'far' }} fa-star text-warning"></i>
                    @endfor
                  </div>
                  <div class="small">
                    <strong>{{ $___avg }}</strong><span class="text-muted">/5</span>
                    <span class="text-muted ml-1">({{ $___cnt }})</span>
                  </div>
                </a>
              </td>

              <td class="text-center align-middle">
                <a href="{{ route('landlord.tenants.complaints.index', $tenantId) }}" class="text-decoration-none" title="View approved complaints for this tenant">
                  <i class="fas fa-exclamation-circle text-danger mr-1"></i>
                  <strong>{{ $___complaintsApproved }}</strong>
                </a>
              </td> -->

              {{-- Actions (icons) --}}
              <td class="table-actions text-center">
                {{-- View Application Button --}}
                <a href="{{ route('landlord.applications.show', $app) }}" 
                   class="btn btn-sm btn-info btn-compact me-1" 
                   data-bs-toggle="tooltip" 
                   data-bs-placement="top" 
                   title="View Application">
                  <i class="fas fa-eye"></i>
                </a>

                @if ($isLeased && $is3MonthsPast)
                  {{-- Rating: show view if exists, else create --}}
                  @if($hasRating)
                    <a href="{{ route('landlord.tenants.rate.show', $app->id) }}" 
                       class="btn btn-sm btn-success btn-compact me-1" 
                       data-bs-toggle="tooltip" 
                       data-bs-placement="top" 
                       title="View Rating">
                      <i class="fas fa-star"></i>
                    </a>
                  @else
                    <a href="{{ route('landlord.tenants.rate.create', $app->id) }}" 
                       class="btn btn-sm btn-outline-success btn-compact me-1" 
                       data-bs-toggle="tooltip" 
                       data-bs-placement="top" 
                       title="Rate this Tenant">
                      <i class="fas fa-star"></i>
                    </a>
                  @endif


                  @if($hasComplaint)
                    <a href="{{ route('landlord.tenants.complaints.show', $app->id) }}" 
                       class="btn btn-sm btn-danger btn-compact" 
                       data-bs-toggle="tooltip" 
                       data-bs-placement="top" 
                       title="View Complaint">
                      <i class="fas fa-file-alt"></i>
                    </a>
                  @else
                    <a href="{{ route('landlord.tenants.complaints.create', $app->id) }}" 
                       class="btn btn-sm btn-outline-danger btn-compact" 
                       data-bs-toggle="tooltip" 
                       data-bs-placement="top" 
                       title="Launch a Complaint">
                      <i class="fas fa-exclamation-triangle"></i>
                    </a>
                  @endif
                @endif

              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No {{ strtolower($tab) }} applications for this property.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card-footer d-flex justify-content-center">
    {{ $apps->links('pagination::bootstrap-4') }}
  </div>
</div>
{{-- Initialize Bootstrap 5 Tooltips --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>
@endsection
