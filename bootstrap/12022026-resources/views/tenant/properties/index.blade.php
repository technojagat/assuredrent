@extends('layouts.admin')
@section('title', 'Available Properties')

@section('content')
<div class="container-fluid">
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h4 class="mb-0">
        <i class="fas fa-home mr-1"></i> Properties
      </h4>
    </div>

    <div class="card-body">
      {{-- Filters --}}
      <form method="GET" class="mb-3">
        <div class="form-row">
          <div class="col-md-3 mb-2">
            <input type="text" name="postal_code" value="{{ request('postal_code') }}" class="form-control postal-format" placeholder="Postal Code">
          </div>
          <div class="col-md-2 mb-2">
            <select name="bhk" class="form-control">
              <option value="">BHK</option>
              @for ($i = 1; $i <= 5; $i++)
                <option value="{{ $i }}" {{ request('bhk') == $i ? 'selected' : '' }}>{{ $i }} BHK</option>
              @endfor
            </select>
          </div>
          <div class="col-md-2 mb-2">
            <input type="number" name="price_min" value="{{ request('price_min') }}" class="form-control" placeholder="Min Price">
          </div>
          <div class="col-md-2 mb-2">
            <input type="number" name="price_max" value="{{ request('price_max') }}" class="form-control" placeholder="Max Price">
          </div>
          <div class="col-md-3 mb-2 d-flex">
            <button class="btn btn-sm btn-primary mr-2" type="submit">
              <i class="fas fa-search"></i> Filter
            </button>
            <a href="{{ route('tenant.properties.index') }}" class="btn btn-sm btn-light">Reset</a>
          </div>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-bordered table-hover">
          <thead class="thead-light">
            <tr>
              <th>Name (ID)</th>
              <th>Landlord</th>
              <th>Location</th>
              <th>Postal Code</th>
              <th>BHK</th>
              <th>Rent</th>
              <th>Available From</th>
              <!-- <th>Status</th> -->
              <th class="text-center" style="width:160px;">Ratings</th>
              <th class="text-center" style="width:140px;">Complaints</th>
              <th class="text-center" style="width:160px;">Actions</th>
            </tr>
          </thead>
          <tbody>
          @forelse($properties as $property)
            @php
              // If controller eager-loads: tenantApplications (scoped to auth tenant), user (landlord)
              $app = $property->tenantApplications->first();
              $hasApp = (bool) $app;
              $status = $app->status ?? null;
              $badgeClass = match($status) {
                'Approved' => 'success',
                'Pending'  => 'warning',
                'Rejected' => 'danger',
                default    => 'secondary',
              };

              $landlord = $property->user; // adjust if your relation name differs

              // Aggregate metrics (could be eager-loaded in controller for performance)
              $landlordId = optional($landlord)->id;
              $avg = \App\Models\LandlordRating::where('landlord_id', $landlordId)
                      ->where('property_id', $property->id)->avg('rating');
              $avg = $avg ? round((float)$avg, 2) : 0;
              $cnt = \App\Models\LandlordRating::where('landlord_id', $landlordId)
                      ->where('property_id', $property->id)->count();

              $approvedComplaints = \App\Models\LandlordComplaint::where('landlord_id', $landlordId)
                      ->where('property_id', $property->id)
                      ->where('status','approved')->count();

              $filled = (int) floor($avg);
            @endphp

            <tr>
              <td>
                {{ $property->property_title }}
                @if($property->property_identifier)
                  <br/>
                 <span class="badge badge-dark mr-2" style="font-size: 0.7rem;">
                  <i class="fas fa-hashtag"></i>
                  {{ $property->property_identifier }}
                </span>
                @endif
              </td>

              <td>
                @if($landlord)
                  <!-- <i class="fas fa-user mr-1 text-muted"></i>  -->{{ $landlord->name }}
                @else
                  —
                @endif
              </td>

              <td>{{ $property->cityRelation->name ?? '-' }}</td>
              <td>{{ $property->property_pin ?? '-' }}</td>
              <td>{{ $property->no_of_bedrooms }}</td>
              <td>${{ number_format($property->property_price) }}</td>


     <!--          <td>
                @if($hasApp)
                  <span class="badge badge-{{ $badgeClass }}">{{ $status }}</span>
                @else
                  <span class="badge badge-secondary">Not Applied</span>
                @endif
              </td> -->

              <td>
                  <span class="badge badge-success">{{ optional($property->available_from)->format('d M Y') ?? 'N/A' }}</span>
              </td>

              {{-- Ratings (avg, count, stars) --}}
              <td class="text-center align-middle">
                <a href="{{ route('tenant.landlord.ratings.for-property', $property->id) }}" class="text-decoration-none" title="View all ratings">
                  <div class="mb-1">
                    @for($i=1;$i<=5;$i++)
                      <i class="{{ $i <= $filled ? 'fas' : 'far' }} fa-star text-warning"></i>
                    @endfor
                  </div>
                  <div class="small">
                    <strong>{{ $avg }}</strong><span class="text-muted">/5</span>
                    <span class="text-muted ml-1">({{ $cnt }})</span>
                  </div>
                </a>
              </td>



              {{-- Approved complaints count --}}
              <td class="text-center align-middle">
                <a href="{{ route('tenant.landlord.complaints.for-property', $property->id) }}" class="text-decoration-none" title="View approved complaints">
                  <i class="fas fa-exclamation-circle text-danger mr-1"></i>
                  <strong>{{ $approvedComplaints }}</strong>
                </a>
              </td>

              {{-- Actions (icons only) --}}
              <td class="text-center table-actions">

                  <a href="{{ route('tenant.properties.show', $property->id) }}" class="btn btn-sm btn-info mb-1" data-toggle="tooltip" title="View Property" aria-label="View Property">
                    <i class="fas fa-eye"></i>
                  </a>

                  @if($hasApp)
                    <a href="{{ route('tenant.applications.show', $app->id) }}" class="btn btn-sm btn-secondary mb-1" data-toggle="tooltip" title="View Application" aria-label="View Application">
                      <i class="fas fa-folder-open"></i>
                    </a>
                  @endif

                <!--   <a href="{{ route('tenant.landlord.ratings.for-property', $property->id) }}"
                     class="btn btn-sm btn-outline-success"
                     data-toggle="tooltip" title="Ratings" aria-label="Ratings">
                    <i class="fas fa-star"></i>
                  </a>
                  <a href="{{ route('tenant.landlord.complaints.for-property', $property->id) }}"
                     class="btn btn-sm btn-outline-danger"
                     data-toggle="tooltip" title="Complaints" aria-label="Complaints">
                    <i class="fas fa-exclamation-triangle"></i>
                  </a> -->
   
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="10" class="text-center">No properties found.</td>
            </tr>
          @endforelse
          </tbody>
        </table>
        <div class="d-flex justify-content-center">
          {{ $properties->withQueryString()->links() }}
        </div>
        
      </div>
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
