@extends('layouts.admin')

@section('title', 'Applications — ' . $property->property_title)

@section('content')
@php use Carbon\Carbon; @endphp
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0">
      <i class="fas fa-users mr-1"></i>
      Applications for: {{ $property->property_title }}
    </h4>

    <a href="{{ route('landlord.properties.index') }}" class="btn btn-sm btn-light ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back to My Properties
    </a>
  </div>

  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped table-hover mb-0">
        <thead class="thead-dark">
          <tr>
            <th>#</th>
            <th>Tenant</th>
            <th>Requested Move-in</th>
            <th>Status</th>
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

              // eligibility (leased + 3 months)
              $isLeased      = $app->status === 'Approved' && $app->final_move_on_date;
              $is3MonthsPast = $isLeased ? Carbon::parse($app->final_move_on_date)->addMonthsNoOverflow(3)->isPast() : false;

              // safe checks for single rating/complaint tied to this app (your relations)
              $hasRating    = optional($app->tenantRating)->exists ?? (bool) $app->tenantRating;
              $hasComplaint = optional($app->tenantComplaint)->exists ?? (bool) $app->tenantComplaint;
            @endphp

            <tr>
              <td>{{ $apps->firstItem() + $i }}</td>
              <td>{{ optional($app->tenant)->name ?? '—' }}</td>
              <td>{{ optional($app->requested_move_in)->format('d M Y') ?: '—' }}</td>
              <td><span class="badge badge-{{ $badge }}">{{ $app->status }}</span></td>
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

                  {{-- Complaint: show view if exists, else create --}}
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
            <tr><td colspan="8" class="text-center">No applications yet.</td></tr>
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
