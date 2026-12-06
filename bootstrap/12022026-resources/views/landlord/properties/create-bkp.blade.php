@extends('layouts.admin')

@section('title', 'Add Property')

@section('content')
@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

@php
  $existingCount = isset($property) && $property?->images ? $property->images->count() : 0;
  $remainingSlots = max(0, 10 - $existingCount);
@endphp

<div class="card shadow-sm mb-0">
  <div class="card-header">
    <h4><i class="fas fa-plus-circle mr-1"></i> Add New Property</h4>
  </div>
  <div class="card-body">
    <form method="POST" action="{{ route('landlord.properties.store') }}" enctype="multipart/form-data">
      @csrf

      @include('landlord.properties._form')

      {{-- Property Images --}}
      <div class="col-md-12">
        <div class="card shadow-sm mb-0">
          <div class="card-header text-white" style="background-color:#18152e;">
            <i class="fas fa-images mr-1"></i> Property Images
          </div>

          <div class="card-body">
            <div class="form-group">
              <label class="mb-1">Upload Images</label>
              <input
                type="file"
                name="property_images[]"
                class="form-control @error('property_images.*') is-invalid @enderror"
                multiple
                id="imageInput"
                accept="image/*"
                data-remaining="{{ $remainingSlots }}"
              >
              <small class="form-text text-muted">
                You can add up to {{ $remainingSlots }} more image{{ $remainingSlots === 1 ? '' : 's' }} (10 total).
              </small>
              @error('property_images.*')
                <div class="invalid-feedback d-block">{{ $message }}</div>
              @enderror
            </div>

            {{-- Live previews + per-file description inputs --}}
            <div class="row" id="previewContainer"></div>

            {{-- Validation surface for descriptions --}}
            @error('property_image_descriptions.*')
              <div class="text-danger small mt-2">{{ $message }}</div>
            @enderror
          </div>
        </div>

        <div class="mt-3">
          <button class="btn btn-primary">
            <i class="fas fa-save mr-1"></i> Submit Property
          </button>
        </div>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
{{-- keep if you need other JS from this partial --}}
@include('landlord.properties.partials._ajax-script')

<script>
(function() {
  const fileInput = document.getElementById('imageInput');
  const preview = document.getElementById('previewContainer');

  function renderPreviews(files) {
    preview.innerHTML = '';
    files.forEach((file) => {
      const col = document.createElement('div');
      col.className = 'col-md-3 col-sm-6 mb-3';
      const url = URL.createObjectURL(file);
      col.innerHTML = `
        <div class="card h-100 shadow-sm">
          <div class="card-img-top" style="height:160px; overflow:hidden; background:#f8f9fa; display:flex; align-items:center; justify-content:center;">
            <img src="${url}" alt="${file.name}" style="max-width:100%; max-height:100%;">
          </div>
          <div class="card-body p-2">
            <div class="small text-truncate" title="${file.name}">${file.name}</div>
            <label class="small mt-2 mb-1 d-block">Description</label>
            <input type="text" name="property_image_descriptions[]" class="form-control form-control-sm" placeholder="Enter image description (optional)">
          </div>
        </div>`;
      preview.appendChild(col);
    });
  }

  if (fileInput) {
    fileInput.addEventListener('change', function(e) {
      const files = Array.from(e.target.files);
      const remaining = parseInt(fileInput.getAttribute('data-remaining') || '0', 10);

      if (files.length > remaining) {
        alert(`You can upload a maximum of ${remaining} more image${remaining === 1 ? '' : 's'} (10 total).`);
        e.target.value = '';
        preview.innerHTML = '';
        return;
      }
      renderPreviews(files);
    });
  }
})();
</script>
@endpush
