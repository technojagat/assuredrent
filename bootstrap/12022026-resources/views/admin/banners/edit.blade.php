@extends('layouts.admin')
@section('title','Edit Banner')

@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-edit mr-2"></i> Edit Banner</h4>
    <a href="{{ route('admin.banners.index') }}" class="btn btn-light btn-sm ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back
    </a>
  </div>

  <form method="post" action="{{ route('admin.banners.update', $banner) }}" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="card-body">
      <div class="alert alert-info">
        <strong>Required size:</strong> Width <b>1600px</b>, Height <b>600px</b>.
      </div>

      <div class="form-group">
        <label>Title (optional)</label>
        <input type="text" name="title" value="{{ old('title', $banner->title) }}" class="form-control">
        @error('title')<div class="text-danger small">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label>Description (optional)</label>
        <textarea name="description" rows="3" class="form-control">{{ old('description', $banner->description) }}</textarea>
        @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label>Replace Image (optional)</label>
        <div class="mb-2">
          <img src="{{ asset('public/'.$banner->image_path) }}" alt="" style="max-width:100%;border-radius:6px;border:1px solid #eee;">
        </div>

        <div class="dz-area border rounded p-4 text-center"
             style="background:#f9fafb;border:2px dashed #d1d5db;cursor:pointer;"
             onclick="document.getElementById('banner-image').click()"
             ondragover="event.preventDefault(); this.classList.add('shadow-sm');"
             ondragleave="this.classList.remove('shadow-sm');"
             ondrop="handleBannerDrop(event)">
          <div class="mb-2"><i class="fas fa-cloud-upload-alt fa-2x"></i></div>
          <div class="font-weight-bold mb-1">Drag & drop to upload</div>
          <div class="text-muted small">or click to browse</div>
          <div class="text-muted small mt-1">PNG/JPG/WEBP · Max 4MB · Exactly 1600×600</div>
          <img id="preview-img" class="mt-3 d-none" style="max-width:100%; border-radius:6px; border:1px solid #eee;">
        </div>

        <input id="banner-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="d-none" onchange="previewBanner(this)">
        @error('image')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end">
      <button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Update</button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
  function previewBanner(input){
    if (input.files && input.files[0]) {
      const file = input.files[0];
      const reader = new FileReader();
      reader.onload = e => {
        const img = document.getElementById('preview-img');
        img.src = e.target.result;
        img.classList.remove('d-none');
      };
      reader.readAsDataURL(file);
    }
  }
  function handleBannerDrop(ev){
    ev.preventDefault();
    ev.currentTarget.classList.remove('shadow-sm');
    if (ev.dataTransfer && ev.dataTransfer.files && ev.dataTransfer.files.length) {
      const input = document.getElementById('banner-image');
      input.files = ev.dataTransfer.files;
      previewBanner(input);
    }
  }
</script>
@endpush
