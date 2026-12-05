@extends('layouts.admin')
@section('title','Banners')

@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-images mr-2"></i> Banners</h4>
    <a href="{{ route('admin.banners.create') }}" class="btn btn-primary btn-sm ml-auto">
      <i class="fas fa-plus-circle mr-1"></i> Add New
    </a>
  </div>

  <div class="card-body">
    <p class="text-muted mb-2">
      Drag the handle <i class="fas fa-grip-vertical"></i> to reorder (top appears first on site).
    </p>

    <ul id="banner-sortable" class="list-group">
      @forelse($banners as $b)
        <li class="list-group-item d-flex align-items-center" data-id="{{ $b->id }}">
          <span class="mr-3 text-muted" style="cursor:grab;"><i class="fas fa-grip-vertical"></i></span>

          <img src="{{ asset('public/'.$b->image_path) }}" alt="" class="mr-3"
               style="width:200px;height:auto;border-radius:6px;border:1px solid #eee;">

          <div class="flex-fill">
            <div class="font-weight-bold">{{ $b->title ?? '—' }}</div>
            <div class="text-muted small">{{ \Illuminate\Support\Str::limit($b->description ?? '—', 120) }}</div>
          </div>

          <div class="ml-3">
            <a href="{{ route('admin.banners.edit', $b) }}" class="btn btn-outline-secondary btn-sm">
              <i class="fas fa-edit"></i>
            </a>

            {{-- Delete uses SweetAlert + AJAX (same UX as Manage Users) --}}
            <button
              type="button"
              class="btn btn-outline-danger btn-sm delete-banner"
              data-url="{{ route('admin.banners.destroy', $b) }}"
              title="Delete this banner">
              <i class="fas fa-trash"></i>
            </button>
          </div>
        </li>
      @empty
        <li class="list-group-item text-muted text-center">No banners yet.</li>
      @endforelse
    </ul>
  </div>
</div>
@endsection

@push('scripts')
<script>
  $(function () {
    // Sort (jQuery UI)
    $('#banner-sortable').sortable({
      handle: 'span',
      update: function () {
        const order = $(this).children().map(function () {
          return $(this).data('id');
        }).get();

        $.post("{{ route('admin.banners.reorder') }}", {
          _token: "{{ csrf_token() }}",
          order: order
        });
      }
    });

    // Delete (SweetAlert, same style as Manage Users)
    $(document).on('click', '.delete-banner', function () {
      const url = $(this).data('url');

      Swal.fire({
        title: 'Delete this banner?',
        text: 'This will permanently remove the banner.',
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
            success: function () {
              Swal.fire('Deleted!', 'Banner has been deleted.', 'success')
                .then(() => location.reload());
            },
            error: function () {
              Swal.fire('Error', 'Failed to delete banner.', 'error');
            }
          });
        }
      });
    });
  });
</script>
@endpush
