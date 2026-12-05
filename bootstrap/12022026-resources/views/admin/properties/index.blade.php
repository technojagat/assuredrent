@extends('layouts.admin')

@section('title', 'Manage Properties')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
  <h4 class="mb-0"><i class="fas fa-home mr-2"></i> All Properties</h4>

  <form method="GET" class="form-inline ml-auto">
    <input type="text" name="landlord" class="form-control mr-2" placeholder="Search landlord" value="{{ request('landlord') }}">

    <select name="province" id="provinceFilter" class="form-control mr-2">
      <option value="">All Provinces</option>
      @foreach ($provinces as $prov)
        <option value="{{ $prov->id }}" {{ request('province') == $prov->id ? 'selected' : '' }}>{{ $prov->name }}</option>
      @endforeach
    </select>

    <select name="city" id="cityFilter" class="form-control mr-2">
      <option value="">All Cities</option>
      @if (request('province'))
        @foreach ($cities as $city)
          <option value="{{ $city->id }}" {{ request('city') == $city->id ? 'selected' : '' }}>{{ $city->name }}</option>
        @endforeach
      @endif
    </select>

    <select name="status" class="form-control mr-2">
      <option value="">All Status</option>
      <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
      <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>Approved</option>
      <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
      <option value="sold-out" {{ request('status') == 'rejected' ? 'selected' : '' }}>Sold-out</option>
    </select>

    <button class="btn btn-primary btn-sm mr-2">Filter</button>

    {{-- Clear Filters --}}
    <a href="{{ route('admin.properties.index') }}" class="btn btn-sm btn-outline-secondary">
      Clear
    </a>
  </form>
</div>



    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="thead-dark">
                    <tr>
                        <th>#</th>
                        <th>Name (ID)</th>
                        <th>Status</th>
                        <th>Applications</th>
                        <th>Landlord</th>
                        <th>Email Id</th>
                        <th>Phone No.</th>
                        <th>City</th>
                        <th>Rent</th>
                        <th>Registered/Created On</th>
                        
                        <th width="250">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($properties as $index => $property)
                        <tr>
                            <td>{{ $properties->firstItem() + $index }}</td>
                            <td>

                              {{ $property->property_title }}
                              @if($property->property_identifier)
                                <br/>
                               <span class="badge badge-dark mr-2" style="font-size: 0.7rem;">
                               
                                {{ $property->property_identifier }}
                              </span>
                              @endif
                            </td>
                            <td>
                                <span class="badge badge-{{ $property->property_status === 'approved' ? 'success' : ($property->property_status === 'rejected' ? 'danger' : 'warning') }}">
                                    {{ ucfirst($property->property_status) }}
                                </span>
                            </td>
                            <td>
                              {{-- Applications --}}
                              <a href="{{ route('admin.properties.applications.index', $property->id) }}"
                                 class="btn btn-sm btn-warning py-1 px-2"
                                 data-toggle="tooltip" data-placement="top" title="View Applications">
                                <i class="fas fa-users"></i>
                                @if(isset($property->applications_count))
                                  <span class="badge badge-light">{{ $property->applications_count }}</span>
                                @endif
                              </a>
                            </td>
                            
                            <td>{{ $property->user->name ?? '-' }}</td>
                            <td>{{ $property->user->email ?? '-' }}</td>
                            <td>{{ $property->user->mobile ?? '-' }}</td>
                            <td>{{ $property->cityRelation->name ?? $property->property_city }}</td>
                            <td>${{ number_format($property->property_price) }}</td>
                             <td>{{ $property->created_at->format('d M Y') }} {{ $property->created_at->format('h:i A') }}</td>

                            
  

                              <!--   @if ($property->property_status !== 'approved')
                                <button class="btn btn-sm btn-success change-status" data-id="{{ $property->id }}" data-status="approved">
                                    <i class="fas fa-check"></i>
                                </button>
                                @endif
                                 @if ($property->property_status !== 'pending')
                                <button class="btn btn-sm btn-warning change-status" data-id="{{ $property->id }}" data-status="pending">
                                    <i class="fas fa-clock"></i>
                                </button>
                                @endif
                                @if ($property->property_status !== 'rejected')
                                 <button class="btn btn-danger btn-sm" data-toggle="modal" data-target="#rejectModal">
								    <i class="fas fa-times-circle"></i> 
								</button>
								@endif
                   -->
                <td class="table-actions">
                    {{-- View --}}
                    <a href="{{ route('admin.properties.show', $property->id) }}"
                       class="btn btn-sm btn-info"
                       data-toggle="tooltip" data-placement="top" title="View Property">
                      <i class="fas fa-eye"></i>
                    </a>

                    

                    {{-- Delete --}}
                    @if($property->applications_count < 1)
                    <button class="btn btn-sm btn-outline-danger delete-property"
                            data-id="{{ $property->id }}"
                            data-toggle="tooltip" data-placement="top" title="Delete Property">
                      <i class="fas fa-trash-alt"></i>
                    </button>
                    @endif
                  </td>

                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">No properties found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card-footer">
        <div class="d-flex justify-content-center">
            {{ $properties->appends(request()->query())->links('pagination::bootstrap-4') }}
        </div>
    </div>
</div>


@include('admin.properties.partials.reject_modal')

@endsection


@push('scripts')
@include('admin.properties.partials._ajax-script')
@endpush
@push('scripts')
@include('admin.properties.partials._ajax-script')

<script>
  $(function () {
    $('[data-toggle="tooltip"]').tooltip()
  });
</script>
@endpush



