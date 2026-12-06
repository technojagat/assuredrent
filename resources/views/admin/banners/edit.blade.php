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
        <strong>Recommended size:</strong> Width <b>1280px</b>, Height <b>1000px</b>. Other sizes are allowed - check the homepage preview below; you will be asked to confirm before an off-size image is saved. {{-- add/update by tanmay das 01-11-26: was 1600x600; the homepage slider shows at 636x500 on desktop --}}<br><span class="small">The homepage slider crops the edges a little on tablets and phones, so keep text and logos near the centre.</span>
      </div>

      <div class="form-group">
        <label>Title (optional)</label>
        <input type="text" name="title" value="{{ old('title', $banner->title) }}" class="form-control">
        @error('title')<div class="text-danger small">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label>Description (optional, max 200 characters)</label>
        <textarea name="description" rows="3" class="form-control" maxlength="200">{{ old('description', $banner->description) }}</textarea>
        @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
      </div>

      {{-- add/update by tanmay das 01-11-26: banners are client ads -- where a click on the banner goes --}}
      <div class="form-group">
        <label for="bannerLinkUrl">Website URL (optional)</label>
        <input type="url" name="link_url" id="bannerLinkUrl" value="{{ old('link_url', $banner->link_url) }}" maxlength="500"
               class="form-control @error('link_url') is-invalid @enderror" placeholder="https://www.example.com">
        <small class="form-text text-muted">The advertiser's website. On the homepage, clicking this banner opens it in a new tab. Leave empty if the banner shouldn't link anywhere.</small>
        @error('link_url')<div class="text-danger small">{{ $message }}</div>@enderror
      </div>


      <div class="form-group">
        <label>Replace Image (optional)</label>
        <div class="mb-2">
          <img src="{{ asset('public/'.$banner->image_path) }}" alt="Current banner image" style="max-width:320px;width:100%;border-radius:6px;border:1px solid #eee;">{{-- add/update by tanmay das 01-11-26: small thumbnail; the homepage preview below shows it in place --}}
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
          <div class="text-muted small mt-1">PNG/JPG/WEBP · Max 4MB · Recommended 1280×1000</div>
          <img id="preview-img" class="mt-3 d-none" style="max-width:100%; border-radius:6px; border:1px solid #eee;">
        </div>

        <input id="banner-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="d-none" onchange="previewBanner(this)">
        @error('image')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
      </div>

      @include('admin.banners.partials.slider-preview', ['currentImage' => $banner->image_path])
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
