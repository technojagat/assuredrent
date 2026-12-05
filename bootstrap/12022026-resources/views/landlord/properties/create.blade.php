@extends('layouts.admin')

@section('title', 'Create Property')

@section('content')
@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

@php
  $existingCount   = isset($property) && $property?->images ? $property->images->count() : 0;
  $remainingSlots  = max(0, 10 - $existingCount);
@endphp

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center justify-content-between">
    <h4 class="mb-0">
      <i class="fas fa-plus-circle mr-1"></i> Create New Property
    </h4>
    {{-- <span class="badge badge-light">Image limit: <strong>{{ $remainingSlots }}</strong> left (max 10)</span> --}}
  </div>

  <div class="card-body">
    <form method="POST"
          action="{{ route('landlord.properties.store') }}"
          enctype="multipart/form-data"
          class="js-lock-on-submit"
          id="propertyCreateForm">
      @csrf

      {{-- Property Core Fields --}}
      @include('landlord.properties._form')

      {{-- Property Images --}}
      <div class="card shadow-sm mt-2">
        <div class="card-header">
          <i class="fas fa-images mr-1"></i> Property Images
        </div>
        <div class="card-body">

          <div class="alert alert-info py-2 px-3 mb-3">
            Minimum <strong>5</strong> images, maximum <strong>10</strong>. JPG/PNG/WEBP only, up to 2MB each.
          </div>

          {{-- Drag & Drop zone (multi) --}}
          <div class="multi-drop mb-3" id="imageDrop"
               data-remaining="{{ $remainingSlots }}"
               data-max-mb="2"
               aria-label="Drag and drop images here or click to browse">
            <div class="multi-drop-inner">
              <i class="fas fa-cloud-upload-alt"></i>
              <div class="h6 mb-1">Drag & drop images here</div>
              <div class="text-muted">or click to select — JPG/PNG/WEBP, max <span class="js-max-mb">2</span>MB each</div>
              <div class="small text-muted mt-1">You can add up to <strong class="js-remaining">{{ $remainingSlots }}</strong> image{{ $remainingSlots===1?'':'s' }}.</div>
              <input type="file"
                     id="imageInput"
                     class="multi-drop-input"
                     name="property_images[]"
                     accept="image/*"
                     multiple
                     {{ $remainingSlots===0 ? 'disabled' : '' }}>
            </div>
          </div>

          {{-- Live previews + one description input per file --}}
          <div class="row" id="previewContainer"></div>

          {{-- Validation surface for file/description errors --}}
          @error('property_images')
            <div class="text-danger small mt-2">{{ $message }}</div>
          @enderror
          @error('property_images.*')
            <div class="text-danger small mt-2">{{ $message }}</div>
          @enderror
          @error('property_image_descriptions.*')
            <div class="text-danger small mt-2">{{ $message }}</div>
          @enderror

        </div>
      </div>

      <div class="mt-3 d-flex justify-content-end">
        <button type="submit" class="btn btn-primary js-primary-submit">
          <i class="fas fa-save mr-1"></i> Create Property
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('styles')
<style>
  /* ---- Form polish ---- */
  .form-card .card-header{ background:#f8f9fc; }
  .form-control::placeholder{ color:#a6a6a6; }

  /* ---- Multi drop ---- */
  .multi-drop {
    border:2px dashed #e2e8f0; border-radius:12px; background:#fafbff;
    transition: all .15s ease; text-align:center; position:relative;
  }
  .multi-drop.disabled { opacity:.5; pointer-events:none; }
  .multi-drop.dragover { background:#f1f5ff; border-color:#8ea8ff; box-shadow: 0 0 0 4px rgba(142,168,255,.15); }
  .multi-drop-inner { padding:28px; cursor:pointer; }
  .multi-drop .fas { font-size:32px; color:#7480ff; margin-bottom:6px; display:block; }
  .multi-drop-input {
    position:absolute; inset:0; opacity:0; width:100%; height:100%; cursor:pointer;
  }

  /* ---- Preview cards ---- */
  .preview-card { position:relative; }
  .preview-img {
    height:170px; background:#f6f7fb; display:flex; align-items:center; justify-content:center;
  }
  .preview-img img { max-width:100%; max-height:100%; display:block; }
  .preview-remove-btn {
    position:absolute; top:6px; right:6px; z-index:2;
  }
  .filename {
    white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
  }
</style>
@endpush

@push('scripts')
@include('landlord.properties.partials._address-autocomplete-js')
@include('landlord.properties.partials._ajax-script')

<script>
/* ===== Create: multi drag & drop + min 5 enforcement ===== */
(function(){
  const form        = document.getElementById('propertyCreateForm');
  const fileInput   = document.getElementById('imageInput');
  const dropZone    = document.getElementById('imageDrop');
  const previewWrap = document.getElementById('previewContainer');

  if (!form || !fileInput || !dropZone || !previewWrap) return;

  const MAX_MB        = parseFloat(dropZone.getAttribute('data-max-mb') || '2');
  const REMAINING_MAX = parseInt(dropZone.getAttribute('data-remaining') || '10', 10);
  const ACCEPTED_MIME = ['image/jpeg','image/png','image/webp','image/jpg'];

  const state = { files: [] };

  function bytesToMB(b){ return Math.round((b/1024/1024)*10)/10; }

  function validateFile(file){
    if (!ACCEPTED_MIME.includes(file.type)) return `Unsupported type: ${file.type || 'unknown'}`;
    if (file.size > MAX_MB * 1024*1024)   return `Too large (${bytesToMB(file.size)}MB). Max ${MAX_MB}MB`;
    return null;
  }

  function render(){
    previewWrap.innerHTML = '';
    state.files.forEach((file, idx) => {
      const url = URL.createObjectURL(file);
      const col = document.createElement('div');
      col.className = 'col-lg-3 col-md-4 col-sm-6 mb-3';

      col.innerHTML = `
        <div class="card shadow-sm h-100 preview-card">
          <button type="button" class="btn btn-sm btn-danger preview-remove-btn js-remove" data-index="${idx}">
            <i class="fas fa-times"></i>
          </button>
          <div class="preview-img">
            <img src="${url}" alt="${file.name}">
          </div>
          <div class="card-body p-2">
            <div class="small filename" title="${file.name}">${file.name}</div>
            <label class="small mt-2 mb-1 d-block">Description</label>
            <input type="text" name="property_image_descriptions[]" class="form-control form-control-sm"
                   placeholder="Describe this image">
          </div>
        </div>
      `;
      previewWrap.appendChild(col);
    });

    // sync input.files to our state.files
    const dt = new DataTransfer();
    state.files.forEach(f => dt.items.add(f));
    fileInput.files = dt.files;

    // update remaining indicator
    const left = Math.max(0, REMAINING_MAX - state.files.length);
    const badge = dropZone.querySelector('.js-remaining'); if(badge) badge.textContent = left;
    dropZone.classList.toggle('disabled', left === 0);
  }

  function addFiles(incoming){
    const files = Array.from(incoming || []);
    if (!files.length) return;

    let slotsLeft = Math.max(0, REMAINING_MAX - state.files.length);
    if (files.length > slotsLeft) {
      if (typeof Swal!=='undefined') Swal.fire({icon:'warning', title:'Image limit', text:`You can add ${slotsLeft} more image${slotsLeft===1?'':'s'} (10 total).`});
      else alert(`You can add ${slotsLeft} more image${slotsLeft===1?'':'s'} (10 total).`);
      return;
    }

    for (const file of files) {
      const err = validateFile(file);
      if (err) {
        if (typeof Swal!=='undefined') Swal.fire({ icon:'error', title:'Invalid file', text: err });
        else alert(err);
        continue;
      }
      state.files.push(file);
    }
    render();
  }

  function removeAt(index){
    state.files.splice(index, 1);
    render();
  }

  // browse
  fileInput.addEventListener('change', e => addFiles(e.target.files));

  // dnd
  ['dragenter','dragover'].forEach(evt => {
    dropZone.addEventListener(evt, e => { e.preventDefault(); e.stopPropagation(); dropZone.classList.add('dragover'); });
  });
  ['dragleave','drop'].forEach(evt => {
    dropZone.addEventListener(evt, e => { e.preventDefault(); e.stopPropagation(); dropZone.classList.remove('dragover'); });
  });
  dropZone.addEventListener('drop', e => addFiles(e.dataTransfer.files));

  // remove
  previewWrap.addEventListener('click', e => {
    const btn = e.target.closest('.js-remove'); if (!btn) return;
    removeAt(parseInt(btn.getAttribute('data-index'),10));
  });

  // ---- VALIDATION GATE (ensures HTML5 required + min 5 images) ----
  function validateBeforeSubmit(){
    // run native HTML5 validations
    if (!form.checkValidity()) {
      form.reportValidity();
      return false;
    }
    // min 5 images
    const count = fileInput.files?.length || 0;
    if (count < 5) {
      if (typeof Swal!=='undefined') Swal.fire({ icon:'warning', title:'Add more photos', text:'Please upload at least 5 images.' });
      else alert('Please upload at least 5 images.');
      return false;
    }
    return true;
  }

  // Intercept submit to show the SweetAlert confirm only AFTER validation passes
  const submitBtn = document.querySelector('.js-primary-submit');
  const originalBtnHTML = submitBtn ? submitBtn.innerHTML : '';

  // Gate to prevent double dialogs
  let isConfirming = false;

  function openConfirmDialog() {
    if (isConfirming) return;
    // Only proceed if valid + min 5
    if (!validateBeforeSubmit()) return;

    isConfirming = true;

    Swal.fire({
      title: 'Create this property?',
      icon: 'question',
      html: `<div class="text-left"><div class="text-center">You can edit later until it’s approved.</div></div>`,
      showCancelButton: true,
      confirmButtonText: 'Yes, Create',
      cancelButtonText: 'Review again',
      reverseButtons: true,
      focusCancel: true,
      willOpen: () => {
        if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalBtnHTML; }
        const loader = document.getElementById('app-loader'); if (loader) loader.classList.remove('is-active');
      }
    }).then((res) => {
      isConfirming = false;
      if (res.isConfirmed) {
        form.dataset.confirmed = '1';
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.innerHTML = `<span class="spinner-border spinner-border-sm mr-1" role="status" aria-hidden="true"></span>Submitting...`;
        }
        form.requestSubmit ? form.requestSubmit() : form.submit();
      } else {
        if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalBtnHTML; }
        const loader = document.getElementById('app-loader'); if (loader) loader.classList.remove('is-active');
      }
    });
  }

  // Intercept native submit before any other listeners
  form.addEventListener('submit', function (e) {
    if (form.dataset.confirmed === '1') return; // allow through after confirm
    e.preventDefault();
    e.stopImmediatePropagation();
    openConfirmDialog();
  }, true);

  // Also intercept the button click
  if (submitBtn) {
    submitBtn.addEventListener('click', function (e) {
      if (form.dataset.confirmed === '1') return;
      e.preventDefault();
      e.stopImmediatePropagation();
      openConfirmDialog();
    });
  }

  // Seed render
  render();
})();
</script>
@endpush
