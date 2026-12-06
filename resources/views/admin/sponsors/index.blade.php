@extends('layouts.admin')
@section('title', 'Sponsors')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0"><i class="fas fa-handshake mr-2"></i> Sponsors</h4>
        <a href="{{ route('admin.sponsors.create') }}" class="btn btn-primary btn-sm ml-auto">
            <i class="fas fa-plus-circle mr-1"></i> Add New
        </a>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Business</th>
                        <th>Contact</th>
                        <th>Active Ads</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sponsors as $sponsor)
                    <tr>
                        <td>{{ $sponsor->id }}</td>
                        <td>
                            <div class="font-weight-bold">{{ $sponsor->name }}</div>
                            <div class="small text-muted">{{ $sponsor->business_name }}</div>
                        </td>
                        <td>
                            <div>{{ $sponsor->business_email }}</div>
                            <div class="small">{{ $sponsor->business_mobile }}</div>
                        </td>
                        <td>
                            <div>{{ $sponsor->communication_email }}</div>
                            <div class="small">{{ $sponsor->communication_mobile }}</div>
                        </td>
                        <td>
                            <span class="badge badge-info">{{ $sponsor->ads_count ?? 0 }}</span>
                        </td>
                        <td>
                            <span class="badge badge-{{ $sponsor->status === 'active' ? 'success' : 'secondary' }}">
                                {{ ucfirst($sponsor->status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('admin.sponsors.show', $sponsor) }}" 
                               class="btn btn-sm btn-outline-info" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="{{ route('admin.sponsors.edit', $sponsor) }}" 
                               class="btn btn-sm btn-outline-secondary" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button type="button" 
                                    class="btn btn-sm btn-outline-danger delete-sponsor"
                                    data-url="{{ route('admin.sponsors.destroy', $sponsor) }}"
                                    title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">No sponsors found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $sponsors->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    // Delete sponsor with confirmation
    $(document).on('click', '.delete-sponsor', function() {
        const url = $(this).data('url');
        
        Swal.fire({
            title: 'Delete this sponsor?',
            text: 'This action cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Deleting...',
                    allowOutsideClick: false,
                    didOpen: () => Swal.showLoading()
                });

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        _method: 'DELETE'
                    },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire('Deleted!', response.message, 'success')
                                .then(() => location.reload());
                        } else {
                            Swal.fire('Error', response.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Failed to delete sponsor.', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush