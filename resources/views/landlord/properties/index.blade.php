@extends('layouts.admin')

@section('title', 'My Properties')

@section('content')
@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-list mr-1"></i> My Properties</h4>
    <a href="{{ route('landlord.properties.create') }}" class="btn btn-sm btn-success ml-auto">
      <i class="fas fa-plus-circle mr-1"></i> Add Property
    </a>
  </div>

  {{-- add/update by tanmay das 07-10-26: rented-out properties live in their own tab --}}
  <div class="px-3 pt-3">
    <ul class="nav nav-tabs landlord-property-tabs">
      <li class="nav-item">
        <a class="nav-link {{ $tab === 'active' ? 'active' : '' }}" href="{{ route('landlord.properties.index') }}"
           @if($tab === 'active') aria-current="page" @endif>
          <i class="fas fa-home mr-1"></i> Available
          <span class="badge badge-pill badge-success ml-1">{{ $activeCount }}</span>
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ $tab === 'rented' ? 'active' : '' }}" href="{{ route('landlord.properties.index', ['tab' => 'rented']) }}"
           @if($tab === 'rented') aria-current="page" @endif>
          <i class="fas fa-key mr-1"></i> Rented Out
          <span class="badge badge-pill badge-dark ml-1">{{ $rentedCount }}</span>
        </a>
      </li>
    </ul>
  </div>

  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped table-hover mb-0">
        <thead class="thead-dark">
          <tr>
            <th>#</th>
            <th>Name (ID)</th>
            <th>Cover Image</th> {{-- add/update by tanmay das 07-10-26 --}}
            <th>Status</th>
            @if($tab === 'rented')<th>Rented To</th>@endif {{-- add/update by tanmay das 07-10-26 --}}
            <th>Applications</th>
            <th>Location</th>
            <th>Rent</th>
            
            <th>Created On</th>
            <th>Clicks</th>
            <th style="width: 200px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($properties as $index => $property)
            <tr>
              <td>{{ $properties->firstItem() + $index }}</td>
              <td>
                <span class="property-name">{{ $property->property_title }}</span>
                @if($property->property_identifier)
                  <br/>
                 <span class="badge badge-dark mr-2" style="font-size: 0.7rem;">
                  <i class="fas fa-hashtag"></i>
                  {{ $property->property_identifier }}
                </span>
                @endif
              </td>
              <td>@include('partials.property-cover-thumb')</td> {{-- add/update by tanmay das 07-10-26 --}}
              <td>
                @php
                  $status = $property->property_status;
                  $badgeClass = match($status) {
                    'approved' => 'success',
                    'pending' => 'warning',
                    'rejected' => 'danger',
                    'rented-out' => 'dark', // add/update by tanmay das 07-10-26
                    default => 'secondary',
                  };
                @endphp
                <span class="badge badge-{{ $badgeClass }}">
                  {{ ucfirst($status) }}
                </span>
              </td>
              {{-- add/update by tanmay das 07-10-26: who rented it --}}
              @if($tab === 'rented')
              @php $rentedApp = $property->tenantApplications->first(); @endphp
              <td>
                @if($rentedApp)
                  {{ optional($rentedApp->tenant)->display_name ?: '—' }}
                  <br><small>Agreement <span class="application-no">{{ $rentedApp->agreement_id }}</span></small>
                  @if($rentedApp->final_move_on_date)
                  <br><small>Move-in {{ \Carbon\Carbon::parse($rentedApp->final_move_on_date)->format('d M Y') }}</small>
                  @endif
                @else
                  —
                @endif
              </td>
              @endif
              <td><a href="{{ route('landlord.properties.applications.index', $property->id) }}" data-toggle="tooltip" data-placement="top" title="View Applications"
                   class="btn btn-compact btn-sm btn-warning">
                  <i class="fas fa-users"></i>
                  @isset($property->applications_count)
                    <span class="badge badge-light">{{ $property->applications_count }}</span>
                  @endisset
                </a></td>
              <td>{{ $property->cityRelation->name ?? $property->property_city }}, {{ $property->provinceRelation->name ?? $property->property_state }}</td>
              <td>${{ number_format($property->property_price, 2) }}</td>
              
              <td>{{ $property->created_at->format('d M Y') }}</td>
              <td>{{ (int) ($property->clicks ?? 0) }}</td>
              <td class="table-actions">
                @if(!in_array($status, ['approved', 'rented-out'])) {{-- add/update by tanmay das 07-10-26: rented-out not editable either --}}
                <a href="{{ route('landlord.properties.edit', $property->id) }}" data-toggle="tooltip" data-placement="top" title="Edit Property" class="btn btn-compact btn-sm btn-primary">
                  <i class="fas fa-edit"></i>
                </a>
                @endif
                <a href="{{ route('landlord.properties.show', $property->id) }}" data-toggle="tooltip" data-placement="top" title="View Property" class="btn btn-compact btn-sm btn-info">
                  <i class="fas fa-eye"></i>
                </a>
                
     <!--            <button class="btn btn-compact btn-sm btn-danger delete-property" data-id="{{ $property->id }}">
                    <i class="fas fa-trash-alt"></i>
                </button> -->
              </td>
            </tr>
          @empty
            <tr><td colspan="{{ $tab === 'rented' ? 11 : 10 }}" class="text-center">{{ $tab === 'rented' ? 'No rented-out properties yet.' : 'No properties found.' }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card-footer d-flex justify-content-center">
    {{ $properties->links('pagination::bootstrap-4') }}
  </div>
</div>
@endsection

@push('scripts')
<script>
  const baseUrl = "{{ url('/') }}";

  $('.delete-property').on('click', function () {
    let id = $(this).data('id');

    Swal.fire({
      title: 'Delete this property?',
      text: 'This cannot be undone.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Yes, delete!'
    }).then((result) => {
      if (result.isConfirmed) {
        $.ajax({
          url: `${baseUrl}/landlord/properties/${id}`,
          method: 'POST',
          data: {
            _token: '{{ csrf_token() }}',
            _method: 'DELETE'
          },
          success: function () {
            Swal.fire('Deleted!', 'Property deleted successfully.', 'success')
              .then(() => location.reload());
          },
          error: function () {
            Swal.fire('Error', 'Deletion failed.', 'error');
          }
        });
      }
    });
  });
</script>
<script>
  $(function () {
    $('[data-toggle="tooltip"]').tooltip()
  });
</script>
@endpush
