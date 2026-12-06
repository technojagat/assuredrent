@extends('layouts.admin')
@section('title', 'My Applications')

@section('content')
<div class="container-fluid">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="fas fa-folder-open mr-1"></i> My Applications</h4>
    <a href="{{ route('tenant.properties.index') }}" class="btn btn-sm btn-light">
      <i class="fas fa-arrow-left"></i> Back to Properties
    </a>
  </div>

  {{-- add/update by tanmay das 19-10-26: status tabs (replaced the status dropdown), like the other list pages --}}
  @php
    $appTabs = [
      'Pending'  => ['fas fa-hourglass-half', 'warning'],
      'Approved' => ['fas fa-check-circle',   'success'],
      'Rejected' => ['fas fa-times-circle',   'danger'],
    ];
  @endphp
  <ul class="nav nav-tabs mb-3">
    @foreach($appTabs as $key => [$icon, $color])
      <li class="nav-item">
        <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
           href="{{ route('tenant.property_applications.index', $key === 'Pending' ? [] : ['status' => $key]) }}"
           @if($tab === $key) aria-current="page" @endif>
          <i class="{{ $icon }} mr-1"></i> {{ $key }}
          <span class="badge badge-pill badge-{{ $color }} ml-1">{{ $counts[$key] }}</span>
        </a>
      </li>
    @endforeach
  </ul>

  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table table-hover table-striped mb-0">
        <thead class="thead-dark">
          <tr>
            <th>#</th>
            <th>Application ID</th>
            <th>Property</th>
            <th>Status</th>
            <th>Final Move-in</th>
            <th>Submitted</th>
            <th style="width:180px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($apps as $i => $app)
            @php
              $badgeClass = match($app->status) {
                'Approved' => 'success',
                'Pending'  => 'warning',
                'Rejected' => 'danger',
                default    => 'secondary',
              };
            @endphp
            <tr>
              <td>{{ $apps->firstItem() + $i }}</td>
              <td><span class="application-no">{{ $app->application_id}}</span></td>
              <td><span class="property-name">{{ optional($app->property)->property_title ?? '—' }}</span></td>
              <td><span class="badge badge-{{ $badgeClass }}">{{ $app->status }}</span></td>
              <td>{{ optional($app->final_move_on_date)->format('d M Y') ?: '—' }}</td>
              <td>{{ optional($app->submitted_at)->format('d M Y') ?: '—' }}</td>
              <td class="table-actions">
                {{-- View Application Button --}}
                <a href="{{ route('tenant.applications.show', $app->id) }}" 
                   class="btn btn-sm btn-info mb-1" 
                   data-bs-toggle="tooltip" 
                   data-bs-placement="top" 
                   title="View Application">
                  <i class="fas fa-eye"></i>
                </a>
                
                {{-- View Property Button --}}
                @if($app->property)
                  <a href="{{ route('tenant.properties.show', $app->property->id) }}" 
                     class="btn btn-sm btn-secondary mb-1" 
                     data-bs-toggle="tooltip" 
                     data-bs-placement="top" 
                     title="View Property">
                    <i class="fas fa-home"></i>
                  </a>
                @endif

                {{-- add/update by tanmay das 19-10-26: Rate Landlord / Complain buttons disabled here -- the tenant now rates and
                     files complaints in popups on the property page's Landlord tab (tenant/properties/{id}#landlord).
                     Wrapped in @if (false) rather than a Blade comment because the block already contains one. --}}
                @if (false)
                @php
                  $eligible = false;
                  if (strtolower((string)$app->status) === 'approved' && $app->final_move_on_date) {
                    $eligible = \App\Support\Settings::feedbackOpen($app->final_move_on_date); // add/update by tanmay das 19-10-26: waiting period from admin/settings
                  }

                  // Lookups for tenant->landlord items
                  $tenantId = auth()->id();
                  $hasRating = \App\Models\LandlordRating::where('tenant_id',$tenantId)->where('tenant_application_id',$app->id)->exists();
                  $complaint = \App\Models\LandlordComplaint::where('tenant_id',$tenantId)->where('tenant_application_id',$app->id)->first();
                @endphp

                {{-- Rating button / view --}}
                @if($eligible)
                  @if(!$hasRating)
                    <a href="{{ route('tenant.rate-landlord.create', $app->id) }}" 
                       class="btn btn-sm btn-outline-success mb-1" 
                       data-bs-toggle="tooltip" 
                       data-bs-placement="top" 
                       title="Rate Landlord">
                      <i class="fas fa-star"></i>
                    </a>
                  @else
                    <a href="{{ route('tenant.rate-landlord.show', $app->id) }}" 
                       class="btn btn-sm btn-success mb-1" 
                       data-bs-toggle="tooltip" 
                       data-bs-placement="top" 
                       title="View Your Rating">
                      <i class="fas fa-star"></i>
                    </a>
                  @endif
                @endif


                @if($eligible)
                  @if(!$complaint)
                    <a href="{{ route('tenant.complaints.create', $app->id) }}" 
                       class="btn btn-sm btn-outline-danger mb-1" 
                       data-bs-toggle="tooltip" 
                       data-bs-placement="top" 
                       title="Complain About Landlord">
                      <i class="fas fa-exclamation-triangle"></i>
                    </a>
                  @else
                    <a href="{{ route('tenant.complaints.show', $complaint->id) }}" 
                       class="btn btn-sm btn-danger mb-1" 
                       data-bs-toggle="tooltip" 
                       data-bs-placement="top" 
                       title="View Complaint">
                      <i class="fas fa-file-alt"></i>
                    </a>
                  @endif
                @endif
                @endif {{-- /disabled rate + complain buttons --}}
            </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted py-4">No {{ strtolower($tab) }} applications.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="card-footer d-flex justify-content-center">
      {{ $apps->links('pagination::bootstrap-4') }}
    </div>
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
