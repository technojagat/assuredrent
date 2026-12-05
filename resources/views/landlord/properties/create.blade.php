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

        {{-- add/update by tanmay das 23-07-26 --}}
        <button type="button"
                class="info-pulse-btn"
                data-toggle="modal"
                data-target="#requiredDocsModal"
                title="Required Documents"
                aria-label="View required documents">
        <i class="fas fa-info"></i>
        </button>
    </h4>

  </div>

  <div class="card-body">
    <form method="POST"
          action="{{ route('landlord.properties.store') }}"
          enctype="multipart/form-data"
          class="js-lock-on-submit"
          id="propertyCreateForm">
      @csrf

      @include('landlord.properties._form')

      <div class="card shadow-sm mt-2">
        <div class="card-header">
          <i class="fas fa-images mr-1"></i> Property Images
        </div>
        <div class="card-body">

          <div class="alert alert-info py-2 px-3 mb-3">
            Minimum <strong>5</strong> images, maximum <strong>10</strong>. JPG/PNG/WEBP only, up to 2MB each.
            <br><i class="fas fa-star mr-1" aria-hidden="true"></i> Click <strong>Set as Cover</strong> on any image to make it the property's cover photo (the first image is the cover by default).
          </div>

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
                     accept=".jpg,.jpeg,.png,.webp"
                     multiple
                     {{ $remainingSlots===0 ? 'disabled' : '' }}>
            </div>
          </div>

          <div class="row" id="previewContainer"></div>
          {{-- add/update by tanmay das 07-10-26: "new:<index>" of the chosen cover image --}}
          <input type="hidden" name="cover_image" id="coverImageInput" value="{{ old('cover_image', 'new:0') }}">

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
        <button type="submit" class="btn btn-primary js-primary-submit" id="propertyCreateSubmitBtn">
          <i class="fas fa-save mr-1"></i> Create Property
        </button>
      </div>
    </form>
  </div>
</div>

{{-- add/update by tanmay das 01-08-26: admin-managed checklist, was a hardcoded <ol> --}}
@include('partials.required-documents-modal', [
    'requiredDocuments' => $requiredDocuments,
    'formId' => 'propertyCreateForm',
    'title' => "Required documents for Landlord to post a property successfully",
    // add/update by tanmay das 29-08-26: closing the checklist leaves for the dashboard
    'closeUrl' => route('landlord.dashboard'),
    'closeLabel' => 'Close and return to dashboard',
])
@endsection

@push('styles')
<style>
  .form-card .card-header{ background:#f8f9fc; }
  .form-control::placeholder{ color:#a6a6a6; }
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
  input[readonly] {
    background-color: #f8f9fa;
    cursor: default;
  }
</style>
@endpush

@push('scripts')
@include('landlord.properties.partials._address-autocomplete-js')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const pin = document.getElementById('property_pin');

    if (pin && typeof Inputmask !== 'undefined') {
        Inputmask({
            mask: "A9A 9A9",
            definitions: {
                'A': { validator: "[A-Za-z]", casing: "upper" }
            },
            placeholder: "_",
            clearIncomplete: true,
            oncomplete: function() {
                pin.classList.remove('is-invalid');
                pin.classList.add('is-valid');
            }
        }).mask(pin);
    }
});

{{-- add/update by tanmay das 23-07-26 - auto-open Required Documents modal on page load; still reopenable via the info button --}}
$(function () {
    $('#requiredDocsModal').modal('show');
});
</script>

{{-- add/update by tanmay das 01-08-26: keep Create Property disabled until every
     Required Documents checklist item is checked (see partials.required-documents-modal) --}}
<script>
(function () {
    var submitBtn = document.getElementById('propertyCreateSubmitBtn');
    if (!submitBtn) return;

    function refreshSubmitGate() {
        submitBtn.disabled = !window.requiredDocsAllChecked('requiredDocsModal');
    }

    document.addEventListener('requiredDocsChanged', refreshSubmitGate);
    refreshSubmitGate();
})();
</script>

<script>
(function(){
  const form        = document.getElementById('propertyCreateForm');
  const fileInput   = document.getElementById('imageInput');
  const dropZone    = document.getElementById('imageDrop');
  const previewWrap = document.getElementById('previewContainer');

  if (!form || !fileInput || !dropZone || !previewWrap) return;

  const MAX_MB        = parseFloat(dropZone.getAttribute('data-max-mb') || '2');
  const REMAINING_MAX = parseInt(dropZone.getAttribute('data-remaining') || '10', 10);
  const ACCEPTED_MIME = ['image/jpeg','image/png','image/webp','image/jpg'];

  const state = { files: [], cover: 0 }; // add/update by tanmay das 07-10-26: cover = index into files
  const coverInput = document.getElementById('coverImageInput');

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

      const isCover = idx === state.cover;
      col.innerHTML = `
        <div class="card shadow-sm h-100 preview-card ${isCover ? 'is-cover' : ''}">
          <button type="button" class="btn btn-sm btn-danger preview-remove-btn js-remove" data-index="${idx}" aria-label="Remove image">
            <i class="fas fa-times"></i>
          </button>
          ${isCover ? '<span class="cover-flag"><i class="fas fa-star"></i> Cover Image</span>' : ''}
          <div class="preview-img">
            <img src="${url}" alt="${file.name}">
          </div>
          <div class="card-body p-2">
            <button type="button" class="btn btn-sm btn-block cover-pick-btn js-set-cover ${isCover ? 'is-cover' : ''}"
                    data-index="${idx}" aria-pressed="${isCover}">
              <i class="${isCover ? 'fas' : 'far'} fa-star mr-1"></i>${isCover ? 'Cover Image' : 'Set as Cover'}
            </button>
            <div class="small filename" title="${file.name}">${file.name}</div>
            <label class="small mt-2 mb-1 d-block">Description</label>
            <input type="text" name="property_image_descriptions[]" class="form-control form-control-sm"
                   placeholder="Describe this image">
          </div>
        </div>
      `;
      previewWrap.appendChild(col);
    });

    const dt = new DataTransfer();
    state.files.forEach(f => dt.items.add(f));
    fileInput.files = dt.files;
    if (coverInput) coverInput.value = 'new:' + state.cover;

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
    // keep the same picture as cover; if the cover itself was removed, fall back to the first image
    if (index === state.cover) state.cover = 0;
    else if (index < state.cover) state.cover--;
    render();
  }

  fileInput.addEventListener('change', e => addFiles(e.target.files));

  ['dragenter','dragover'].forEach(evt => {
    dropZone.addEventListener(evt, e => { e.preventDefault(); e.stopPropagation(); dropZone.classList.add('dragover'); });
  });
  ['dragleave','drop'].forEach(evt => {
    dropZone.addEventListener(evt, e => { e.preventDefault(); e.stopPropagation(); dropZone.classList.remove('dragover'); });
  });
  dropZone.addEventListener('drop', e => addFiles(e.dataTransfer.files));

  previewWrap.addEventListener('click', e => {
    const coverBtn = e.target.closest('.js-set-cover');
    if (coverBtn) { state.cover = parseInt(coverBtn.getAttribute('data-index'), 10); render(); return; }
    const btn = e.target.closest('.js-remove'); if (!btn) return;
    removeAt(parseInt(btn.getAttribute('data-index'),10));
  });

  function validateBeforeSubmit(){
    if (!form.checkValidity()) {
      form.reportValidity();
      return false;
    }
    const count = fileInput.files?.length || 0;
    if (count < 5) {
      if (typeof Swal!=='undefined') Swal.fire({ icon:'warning', title:'Add more photos', text:'Please upload at least 5 images.' });
      else alert('Please upload at least 5 images.');
      return false;
    }
    return true;
  }

  const submitBtn = document.querySelector('.js-primary-submit');
  const originalBtnHTML = submitBtn ? submitBtn.innerHTML : '';

  let isConfirming = false;

  function openConfirmDialog() {
    if (isConfirming) return;
    if (!validateBeforeSubmit()) return;

    isConfirming = true;

    Swal.fire({
      title: 'Create this property?',
      icon: 'question',
      html: `<div class="text-left"><div class="text-center">You can edit later until it's approved.</div></div>`,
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

  form.addEventListener('submit', function (e) {
    if (form.dataset.confirmed === '1') return;
    e.preventDefault();
    e.stopImmediatePropagation();
    openConfirmDialog();
  }, true);

  if (submitBtn) {
    submitBtn.addEventListener('click', function (e) {
      if (form.dataset.confirmed === '1') return;
      e.preventDefault();
      e.stopImmediatePropagation();
      openConfirmDialog();
    });
  }

  render();
})();
</script>
@endpush
