@extends('layouts.admin')
@section('title', 'Ads Management')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0"><i class="fas fa-ad mr-2"></i> Ads Management</h4>
        <a href="{{ route('admin.ads.create', ['type' => optional($activeType)->id]) }}" class="btn btn-primary btn-sm ml-auto">
            <i class="fas fa-plus-circle mr-1"></i> Add New Ad
        </a>
    </div>

    <div class="card-body">
        {{-- add/update by tanmay das 05-11-26: tabs come from the ad_types table --}}
        <ul class="nav nav-tabs mb-3" role="tablist">
            @foreach($adTypes as $adType)
            <li class="nav-item">
                <a class="nav-link {{ optional($activeType)->id === $adType->id ? 'active' : '' }}" href="{{ route('admin.ads.index', ['type' => $adType->id]) }}"
                   @if(optional($activeType)->id === $adType->id) aria-current="page" @endif>
                    {{ $adType->name }} <span class="badge badge-{{ $adType->isLogoStrip() ? 'dark' : 'info' }} ml-1">{{ $adType->ads_count }}</span>
                </a>
            </li>
            @endforeach
        </ul>

        <p class="text-muted mb-2">
            Drag the handle <i class="fas fa-grip-vertical"></i> to reorder ads (top appears first on site).
            Use the <b>Show on homepage</b> switch to choose which ads the homepage shows (an ad also has to be active and within its dates).
        </p>

        <ul id="ad-sortable" class="list-group" data-offset="{{ max(0, ($ads->firstItem() ?? 1) - 1) }}">
            @forelse($ads as $ad)
            <li class="list-group-item d-flex align-items-center {{ $ad->show_on_home ? '' : 'home-off' }}" data-id="{{ $ad->id }}">
                <span class="mr-3 text-muted" style="cursor:grab;"><i class="fas fa-grip-vertical"></i></span>
                
                {{-- add/update by tanmay das 05-11-26: each type previews the way the homepage shows it: a logo in its
                     card (in its own colours), an image in the slider's shape and crop (636x500) --}}
                @if(optional($ad->adType)->isLogoStrip())
                <div class="ad-logo-box mr-3 flex-shrink-0">
                    <img src="{{ asset('public/'.$ad->image_path) }}" alt="{{ $ad->title ?: 'Logo' }}">
                </div>
                @else
                <img src="{{ asset('public/'.$ad->image_path) }}" alt="{{ $ad->title ?: 'Ad image' }}" class="mr-3"
                     style="width:200px;aspect-ratio:636/500;object-fit:cover;flex-shrink:0;border-radius:6px;border:1px solid #eee;">
                @endif
                
                <div class="flex-fill" style="min-width:0;">
                    <div class="font-weight-bold">{{ $ad->title ?? 'No Title' }}</div>
                    <div class="small text-muted mb-1">{{ \Illuminate\Support\Str::limit($ad->description ?? '—', 120) }}</div>
                    <div class="small">
                        {{-- add/update by tanmay das 05-11-26 --}}
                        <span class="badge badge-{{ optional($ad->adType)->isLogoStrip() ? 'dark' : 'secondary' }}">{{ optional($ad->adType)->name }}</span>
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
                    @if($ad->link_url)
                    <div class="small"><i class="fas fa-link mr-1"></i><a href="{{ $ad->link_url }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit($ad->link_url, 60) }}</a></div>
                    @endif
                </div>
                
                {{-- add/update by tanmay das 15-11-26: pick which ads the homepage shows --}}
                <div class="ml-3 text-nowrap flex-shrink-0">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input home-toggle" id="homeAd{{ $ad->id }}"
                               data-url="{{ route('admin.ads.toggle-home', $ad) }}" {{ $ad->show_on_home ? 'checked' : '' }}>
                        <label class="custom-control-label small" for="homeAd{{ $ad->id }}">Show on homepage</label>
                    </div>
                    @unless($ad->is_active)
                    <div class="small text-muted home-note" title="Only active ads within their From/To dates appear on the homepage">
                        <i class="fas fa-info-circle mr-1"></i>Not live ({{ $ad->is_expired ? 'expired' : 'inactive / not started' }})
                    </div>
                    @endunless
                </div>

                <div class="ml-3 d-flex align-items-center flex-shrink-0 row-actions">{{-- add/update by tanmay das 15-11-26: edit + delete side by side --}}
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
            <li class="list-group-item text-muted text-center">No {{ optional($activeType)->name }} ads yet.</li>
            @endforelse
        </ul>

        @if($ads->hasPages())
        <div class="mt-3">{{ $ads->onEachSide(1)->links('pagination::bootstrap-4') }}</div>
        @endif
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
                order: order,
                offset: $('#ad-sortable').data('offset')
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
{{-- add/update by tanmay das 15-11-26: "Show on homepage" switch, saved right away --}}
@push('styles')
<style>
  .row-actions { gap: .4rem; }
  .row-actions .btn { margin: 0; }
  .list-group-item.home-off > img, .list-group-item.home-off > .ad-logo-box, .list-group-item.home-off > .flex-fill { opacity: .5; }
</style>
@endpush
@push('scripts')
<script>
  $(document).on('change', '.home-toggle', function () {
    const box = this, on = box.checked, $row = $(box).closest('li');
    box.disabled = true;
    $.ajax({
      url: $(box).data('url'),
      method: 'POST',
      data: { _token: '{{ csrf_token() }}', _method: 'PATCH', show_on_home: on ? 1 : 0 }
    }).done(function () {
      $row.toggleClass('home-off', !on);
      if (window.Swal) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', timer: 2000, showConfirmButton: false,
                    title: on ? 'Shown on homepage' : 'Hidden from homepage' });
      }
    }).fail(function () {
      box.checked = !on; // put it back
      if (window.Swal) { Swal.fire('Error', 'Could not save. Please try again.', 'error'); } else { alert('Could not save. Please try again.'); }
    }).always(function () { box.disabled = false; });
  });
</script>
@endpush
