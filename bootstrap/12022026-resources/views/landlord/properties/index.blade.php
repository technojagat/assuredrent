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

  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped table-hover mb-0">
        <thead class="thead-dark">
          <tr>
            <th>#</th>
            <th>Name (ID)</th>
            <th>Status</th>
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
                @php
                  $status = $property->property_status;
                  $badgeClass = match($status) {
                    'approved' => 'success',
                    'pending' => 'warning',
                    'rejected' => 'danger',
                    default => 'secondary',
                  };
                @endphp
                <span class="badge badge-{{ $badgeClass }}">
                  {{ ucfirst($status) }}
                </span>
              </td>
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
                @if($status !== 'approved')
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
            <tr><td colspan="6" class="text-center">No properties found.</td></tr>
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
