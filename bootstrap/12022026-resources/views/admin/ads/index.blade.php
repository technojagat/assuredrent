@extends('layouts.admin')
@section('title', 'Ads Management')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0"><i class="fas fa-ad mr-2"></i> Ads Management</h4>
        <a href="{{ route('admin.ads.create') }}" class="btn btn-primary btn-sm ml-auto">
            <i class="fas fa-plus-circle mr-1"></i> Add New Ad
        </a>
    </div>

    <div class="card-body">
        <p class="text-muted mb-2">
            Drag the handle <i class="fas fa-grip-vertical"></i> to reorder ads (top appears first on site).
        </p>

        <ul id="ad-sortable" class="list-group">
            @forelse($ads as $ad)
            <li class="list-group-item d-flex align-items-center" data-id="{{ $ad->id }}">
                <span class="mr-3 text-muted" style="cursor:grab;"><i class="fas fa-grip-vertical"></i></span>
                
                <img src="{{ asset('public/'.$ad->image_path) }}" alt="" class="mr-3"
                     style="width:200px;height:auto;border-radius:6px;border:1px solid #eee;">
                
                <div class="flex-fill">
                    <div class="font-weight-bold">{{ $ad->title ?? 'No Title' }}</div>
                    <div class="small text-muted mb-1">{{ \Illuminate\Support\Str::limit($ad->description ?? '—', 120) }}</div>
                    <div class="small">
                        <span class="badge badge-info">{{ $ad->sponsor->name }}</span>
                        <span class="badge badge-{{ $ad->is_active ? 'success' : ($ad->is_expired ? 'danger' : 'secondary') }}">
                            {{ $ad->is_active ? 'Active' : ($ad->is_expired ? 'Expired' : ucfirst($ad->status)) }}
                        </span>
                        <span class="text-muted">From: {{ $ad->from_date->format('M d, Y') }}</span>
                        <span class="text-muted">To: {{ $ad->to_date->format('M d, Y') }}</span>
                    </div>
                    <div class="small text-muted">
                        Amount: ${{ number_format($ad->amount, 2) }} | Invoice: {{ $ad->invoice_no ?? 'N/A' }}
                    </div>
                </div>
                
                <div class="ml-3">
                    <a href="{{ route('admin.ads.edit', $ad) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-edit"></i>
                    </a>
                    
                    <button type="button"
                            class="btn btn-outline-danger btn-sm delete-ad"
                            data-url="{{ route('admin.ads.destroy', $ad) }}"
                            title="Delete this ad">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </li>
            @empty
            <li class="list-group-item text-muted text-center">No ads yet.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function() {
    // Sort ads
    $('#ad-sortable').sortable({
        handle: 'span',
        update: function() {
            const order = $(this).children().map(function() {
                return $(this).data('id');
            }).get();

            $.post("{{ route('admin.ads.reorder') }}", {
                _token: "{{ csrf_token() }}",
                order: order
            });
        }
    });

    // Delete ad
    $(document).on('click', '.delete-ad', function() {
        const url = $(this).data('url');

        Swal.fire({
            title: 'Delete this ad?',
            text: 'This will permanently remove the ad.',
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
                    error: function() {
                        Swal.fire('Error', 'Failed to delete ad.', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endpush