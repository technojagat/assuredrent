{{-- resources/views/landlord/dashboard.blade.php --}}
@extends('layouts.admin')
@section('title', 'Landlord Dashboard')

@section('content')
<div class="container-fluid">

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
          @if(collect($myProperties)->isEmpty())
          <div class="p-3 text-muted">No properties yet.</div>
          @else
          <ul class="list-group list-group-flush">
            @foreach($myProperties as $prop)
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <span>
                <strong>{{ $prop->property_title }}</strong>
                <small class="text-muted ml-2">@if($prop->property_identifier)({{ $prop->property_identifier }}) @endif</small>
              </span>
              @php
              $status = strtolower($prop->property_status);
              $badge = match($status){
              'approved' => 'success',
              'pending' => 'secondary',
              'rejected' => 'danger',
              'sold-out' => 'dark',
              default => 'light'
              };
              @endphp
              <span class="badge badge-{{ $badge }}">{{ ucfirst($prop->property_status) }}</span>
            </li>
            @endforeach
          </ul>
          @endif
        </div>

        {{-- View All button --}}
        @if($propertiesTotal > 10)
        <div class="card-footer text-center">
          <a href="{{ route('landlord.properties.index') }}" class="btn btn-sm btn-outline-primary">
            View All
          </a>
        </div>
        @endif
      </div>
    </div>

    <div class="col-lg-4">
      {{-- My Rating --}}
      <div class="card card-outline card-warning mb-3">
        <div class="card-header">
          <h3 class="card-title mb-0"><i class="fas fa-star mr-2"></i>My Rating</h3>
        </div>
        <div class="card-body">
          @if(!$avgRating)
          <span class="text-muted">No ratings yet.</span>
          @else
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
            <small class="text-info d-block mt-1"><i class="fas fa-eye mr-1"></i> Click to view all ratings</small>
          </a>
          @endif
        </div>
      </div>

      {{-- Current Tenant (if any approved application) --}}
      @if($currentTenancy)
      <div class="card card-outline card-success">
        <div class="card-header">
          <h3 class="card-title mb-0"><i class="fas fa-user-check mr-2"></i>Current Tenant</h3>
        </div>
        <div class="card-body">
          <div class="d-flex justify-content-between">
            <strong>{{ $currentTenancy->tenant_name }}</strong>
            <span class="badge badge-success">Approved</span>
          </div>
          <small class="text-muted d-block mt-1">Property: {{ $currentTenancy->property_title }}</small>
          @if($currentTenancy->final_move_on_date)
          <small class="text-muted d-block">Move-in: {{ \Carbon\Carbon::parse($currentTenancy->final_move_on_date)->format('d M Y') }}</small>
          @endif
        </div>
      </div>
      @endif
    </div>
  </div>

  {{-- Applications --}}
  <div class="row">
    <div class="col-12">
      <div class="card card-outline card-info">
        <div class="card-header d-flex align-items-center">
          <h3 class="card-title mb-0"><i class="fas fa-inbox mr-2"></i>Applications Received</h3>
          <div class="card-tools ml-2">
            <span class="badge badge-info">Total: {{ collect($applications)->count() }}</span>
          </div>
        </div>
        <div class="card-body p-0">
          @if(collect($applications)->isEmpty())
          <div class="p-3 text-muted">No applications yet.</div>
          @else
          <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
              <thead>
                <tr>
                  <th>Property</th>
                  <th>Applicant</th>
                  <th>Application No.</th>
                  <th>Status</th>
                  <th>Applied On</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                @foreach($applications as $row)
                @php
                $st = strtolower($row->status);
                $badge = $st === 'approved' ? 'success' :
                ($st === 'rejected' ? 'danger' : 'warning');
                @endphp
                <tr>
                  <td><a href="{{ route('landlord.properties.show', $row->property_id) }}" data-toggle="tooltip" data-placement="top" title="View Property">{{ $row->property_title }}</a></td>
                  <td>{{ $row->applicant }}</td>
                  <td>{{ $row->application_id ?? '—' }}</td>
                  <td><span class="badge badge-{{ $badge }}">{{ $row->status }}</span></td>
                  <td>{{ $row->created_at }}</td>
                  <td>
                    <a href="{{ route('landlord.applications.show', $row->app_id) }}"
                      class="btn btn-sm btn-info btn-compact me-1"
                      data-bs-toggle="tooltip"
                      data-bs-placement="top"
                      title="View Application">
                      <i class="fas fa-eye"></i>
                    </a>

                    <a href="{{ route('landlord.background.index', $row->app_id) }}"
                      class="btn btn-sm btn-primary ml-2 mb-2 py-1 mt-2">
                      <i class="fas fa-search mr-1"></i> Background Check
                    </a>

                    <form action="{{ route('landlord.income-verification.send', $row->app_id) }}"
                      method="POST"
                      style="display:inline-block;">
                      @csrf

                      <button type="submit"
                        class="btn btn-sm btn-success ml-2 mb-2 py-1 mt-2">
                        <i class="fas fa-university mr-1"></i>
                        Verify Income
                      </button>
                    </form>

                  </td>

                </tr>
                @endforeach
              </tbody>
            </table>
          </div>
          @endif
        </div>
      </div>
    </div>
  </div>

</div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
      return new bootstrap.Tooltip(tooltipTriggerEl);
    });
  });
</script>
@endsection