@extends('layouts.admin')

@section('title', 'Edit Property')

@section('content')
@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

@php
  $existingCount  = isset($property) && $property?->images ? $property->images->count() : 0;
  $remainingSlots = max(0, 10 - $existingCount);
@endphp

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center justify-content-between">
    <h4 class="mb-0">
      <i class="fas fa-edit mr-1"></i> Edit Property
    </h4>
    <span class="badge badge-light">Image limit: <strong>{{ $remainingSlots }}</strong> left (max 10)</span>
  </div>

  <div class="card-body">
    <form id="propertyEditForm"
          method="POST"
          action="{{ route('landlord.properties.update', $property->id) }}"
          enctype="multipart/form-data"
          class="js-lock-on-submit"
          data-existing-count="{{ $existingCount }}"> {{-- NEW for min-5 logic --}}
      @csrf
      @method('PUT')

      {{-- Core fields --}}
      @include('landlord.properties._form')

      {{-- New Uploads --}}
      <div class="card shadow-sm mt-2">
        <div class="card-header" style="background:#18152e;">
          <i class="fas fa-images mr-1"></i> Add New Images
        </div>
        <div class="card-body">

          <div class="alert alert-info py-2 px-3 mb-3">
            After saving, the property must have a minimum of <strong>5</strong> images (maximum 10).
          </div>

          {{-- Drag & Drop zone (multi) --}}
          <div class="multi-drop mb-3 {{ $remainingSlots===0 ? 'disabled' : '' }}"
               id="imageDrop"
               data-remaining="{{ $remainingSlots }}"
               data-max-mb="2"
               aria-label="Drag and drop images here or click to browse">
            <div class="multi-drop-inner">
              <i class="fas fa-cloud-upload-alt"></i>
              <div class="h6 mb-1">Drag & drop images here</div>
              <div class="text-muted">
                or click to select — JPG/PNG/WEBP, max <span class="js-max-mb">2</span>MB each
              </div>
              <div class="small text-muted mt-1">
                You can add up to <strong class="js-remaining">{{ $remainingSlots }}</strong> image{{ $remainingSlots===1?'':'s' }}.
              </div>

              <input type="file"
                     id="imageInput"
                     class="multi-drop-input js-dont-disable"
                     name="property_images[]"
                     accept="image/*"
                     multiple>
            </div>
          </div>

          {{-- Live previews + one description input per file --}}
          <div class="row" id="previewContainer"></div>

          {{-- Validation surfaces --}}
          @error('property_images')
            <div class="invalid-feedback d-block">{{ $message }}</div>
          @enderror
          @error('property_images.*')
            <div class="invalid-feedback d-block">{{ $message }}</div>
          @enderror
          @error('property_image_descriptions.*')
            <div class="text-danger small mt-2">{{ $message }}</div>
          @enderror

          {{-- Existing Images --}}
          @if ($property->images && $property->images->count())
            <hr>
            <strong>Existing Images</strong>
            <div class="row mt-2">
              @foreach ($property->images as $image)
                <div class="col-md-3 col-sm-6 mb-3 image-tile" data-image-id="{{ $image->id }}">
                  <div class="card h-100 shadow-sm">
                    <div class="card-img-top" style="height:160px; overflow:hidden; background:#f8f9fa; display:flex; align-items:center; justify-content:center;">
                      <img src="{{ asset('public/'.$image->image_path) }}" alt="" style="max-width:100%; max-height:100%;">
                    </div>
                    <div class="card-body p-2">
                      <label class="small mb-1 d-block">Description</label>

                      {{-- Batch (saved with main Update) --}}
                      <input type="text"
                             name="existing_images[{{ $image->id }}][description]"
                             class="form-control form-control-sm mb-2"
                             value="{{ old("existing_images.$image->id.description", $image->description) }}"
                             placeholder="Edit description">

                      <div class="d-flex gap-2 justify-content-between">
                        <button type="button" class="btn btn-outline-primary btn-sm js-save-desc" data-id="{{ $image->id }}">
                          <i class="fas fa-save mr-1"></i> Save
                        </button>
                        <button type="button" class="btn btn-outline-danger btn-sm js-delete-image" data-id="{{ $image->id }}">
                          <i class="fas fa-trash-alt"></i>
                        </button>
                      </div>

                      <!-- <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="delete_image_ids[]" value="{{ $image->id }}" id="del_{{ $image->id }}">
                        <label class="form-check-label small" for="del_{{ $image->id }}">Mark for delete (batch)</label>
                      </div> -->
                    </div>
                  </div>
                </div>
              @endforeach
            </div>
          @endif

        </div>
      </div>

      <div class="mt-3 d-flex justify-content-end">
        <button type="submit" class="btn btn-primary js-primary-submit">
          <i class="fas fa-save mr-1"></i> Update Property
        </button>
      </div>

    </form>
  </div>
</div>
@endsection

@push('styles')
<style>
  .form-control::placeholder{ color:#a6a6a6; }

  .multi-drop {
    border:2px dashed #e2e8f0; border-radius:12px; background:#fafbff;
    transition: all .15s ease; text-align:center; position:relative;
  }
  .multi-drop.disabled { opacity:.5; }
  .multi-drop.dragover { background:#f1f5ff; border-color:#8ea8ff; box-shadow: 0 0 0 4px rgba(142,168,255,.15); }
  .multi-drop-inner { padding:28px; cursor:pointer; }
  .multi-drop .fas { font-size:32px; color:#7480ff; margin-bottom:6px; display:block; }
  .multi-drop-input { position:absolute; inset:0; opacity:0; width:100%; height:100%; cursor:pointer; }

  .preview-card { position:relative; }
  .preview-img { height:170px; background:#f6f7fb; display:flex; align-items:center; justify-content:center; }
  .preview-img img { max-width:100%; max-height:100%; display:block; }
  .preview-remove-btn { position:absolute; top:6px; right:6px; z-index:2; }
  .filename { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
</style>
@endpush

@push('scripts')
@include('landlord.properties.partials._address-autocomplete-js')
@include('landlord.properties.partials._ajax-script')

<script>
/* ===== Edit: multi drag & drop + min 5 enforcement (considering deletes) ===== */
(function(){
  const fileInput   = document.getElementById('imageInput');
  const dropZone    = document.getElementById('imageDrop');
  const previewWrap = document.getElementById('previewContainer');
  const form        = document.getElementById('propertyEditForm');
  if (!fileInput || !dropZone || !previewWrap || !form) return;

  const MAX_MB        = parseFloat(dropZone.getAttribute('data-max-mb') || '2');
  const REMAINING_MAX = parseInt(dropZone.getAttribute('data-remaining') || '0', 10);
  const ACCEPTED_MIME = ['image/jpeg','image/png','image/webp','image/jpg'];

  const state = { files: [] };

  function bytesToMB(b){ return Math.round((b/1024/1024)*10)/10; }
  function validateFile(file){
    if (!ACCEPTED_MIME.includes(file.type)) return 'Unsupported type: ' + (file.type || 'unknown');
    if (file.size > MAX_MB * 1024*1024)     return 'Too large (' + bytesToMB(file.size) + 'MB). Max ' + MAX_MB + 'MB';
    return null;
  }

  function makeDT(){
    try {
      if (typeof DataTransfer !== 'undefined') return new DataTransfer();
      if (typeof ClipboardEvent !== 'undefined') {
        const ce = new ClipboardEvent('');
        if (ce && ce.clipboardData) return ce.clipboardData;
      }
    } catch(e){}
    return null;
  }

  function rebuildInput(){
    const dt = makeDT();
    if (!dt) return;
    state.files.forEach(f => dt.items.add(f));
    fileInput.files = dt.files;
  }

  function render(){
    previewWrap.innerHTML = '';
    state.files.forEach((file, idx) => {
      const url = URL.createObjectURL(file);
      const col = document.createElement('div');
      col.className = 'col-lg-3 col-md-4 col-sm-6 mb-3';
      col.innerHTML =
        '<div class="card shadow-sm h-100 preview-card">' +
          '<button type="button" class="btn btn-sm btn-danger preview-remove-btn js-remove" data-index="'+idx+'">' +
            '<i class="fas fa-times"></i>' +
          '</button>' +
          '<div class="preview-img"><img src="'+url+'" alt="'+file.name+'"></div>' +
          '<div class="card-body p-2">' +
            '<div class="small filename" title="'+file.name+'"><i class="far fa-file-image mr-1"></i>'+file.name+'</div>' +
            '<div class="text-muted small">'+bytesToMB(file.size)+' MB</div>' +
            '<label class="small mt-2 mb-1 d-block">Description</label>' +
            '<input type="text" name="property_image_descriptions[]" class="form-control form-control-sm" placeholder="Describe this image">' +
          '</div>' +
        '</div>';
      previewWrap.appendChild(col);
    });

    rebuildInput();

    const left = Math.max(0, REMAINING_MAX - state.files.length);
    const remainingEl = dropZone.querySelector('.js-remaining');
    if (remainingEl) remainingEl.textContent = left;

    if (left === 0) dropZone.classList.add('disabled');
    else dropZone.classList.remove('disabled');
  }

  function addFiles(list){
    const incoming = Array.from(list || []);
    if (!incoming.length) return;

    let slotsLeft = Math.max(0, REMAINING_MAX - state.files.length);
    if (slotsLeft <= 0) {
      if (typeof Swal !== 'undefined') Swal.fire({icon:'warning', title:'Image limit', text:'You cannot add more images (10 total).'});
      else alert('You cannot add more images (10 total).');
      return;
    }

    for (let i=0; i<incoming.length; i++){
      if (slotsLeft <= 0) break;
      const f = incoming[i];
      const err = validateFile(f);
      if (err) {
        if (typeof Swal !== 'undefined') Swal.fire({icon:'error', title:'Invalid file', text: err});
        else alert(err);
        continue;
      }
      state.files.push(f);
      slotsLeft--;
    }
    render();
  }

  function removeAt(index){
    state.files.splice(index,1);
    render();
  }

  // Browse
  fileInput.addEventListener('change', (e) => {
    state.files = Array.from(e.target.files || []);
    render();
  });

  // Drag & drop
  ['dragenter','dragover'].forEach(evt => {
    dropZone.addEventListener(evt, (e) => { e.preventDefault(); e.stopPropagation(); dropZone.classList.add('dragover'); });
  });
  ['dragleave','drop'].forEach(evt => {
    dropZone.addEventListener(evt, (e) => { e.preventDefault(); e.stopPropagation(); dropZone.classList.remove('dragover'); });
  });
  dropZone.addEventListener('drop', (e) => addFiles(e.dataTransfer.files));

  // Remove (delegate)
  previewWrap.addEventListener('click', (e) => {
    const btn = e.target.closest('.js-remove'); if (!btn) return;
    removeAt(parseInt(btn.getAttribute('data-index'),10));
  });

  // ---- VALIDATION GATE (HTML5 required + min 5 after deletes) ----
  function validateBeforeSubmit(){
    // 1) native HTML5 checks
    if (!form.checkValidity()) {
      form.reportValidity();
      return false;
    }

    // 2) min-5 logic after considering deletes + new files
    const existingCount = parseInt(form.getAttribute('data-existing-count') || '0', 10);
    const markedDeletes = document.querySelectorAll('input[name="delete_image_ids[]"]:checked').length;
    const keptExisting  = Math.max(0, existingCount - markedDeletes);
    const newFilesCount = fileInput.files?.length || 0;
    const totalAfter    = keptExisting + newFilesCount;

    if (totalAfter < 5) {
      const need = 5 - keptExisting;
      const msg  = need > 0
        ? `Please add at least ${need} more image${need===1?'':'s'} to keep a minimum of 5.`
        : 'Please ensure the property has at least 5 images.';
      if (typeof Swal!=='undefined') Swal.fire({ icon:'warning', title:'Add more photos', text: msg });
      else alert(msg);
      return false;
    }
    return true;
  }

  // Ensure validity on submit (works whether or not you use a global confirm)
  form.addEventListener('submit', (e) => {
    if (form.dataset.confirmed !== '1') { // if you later add a confirm like on Create
      if (!validateBeforeSubmit()) {
        e.preventDefault();
        e.stopImmediatePropagation();
        return false;
      }
    }
    fileInput.removeAttribute('disabled');
    rebuildInput();
  });

  // Guard the primary button too
  const submitBtn = document.querySelector('.js-primary-submit');
  if (submitBtn) {
    submitBtn.addEventListener('click', (e) => {
      if (form.dataset.confirmed === '1') return;
      if (!validateBeforeSubmit()) {
        e.preventDefault();
        e.stopImmediatePropagation();
        return false;
      }
    });
  }

  // Initial render
  render();
})();
</script>

<script>
/* ===== Existing images: AJAX Save / Delete ===== */
(function(){
  var csrfEl = document.querySelector('meta[name="csrf-token"]');
  var csrf   = csrfEl ? csrfEl.getAttribute('content') : '';
  var base   = "{{ url('/') }}";

  // Save description
  document.addEventListener('click', function (e) {
    var saveBtn = e.target.closest('.js-save-desc'); if (!saveBtn) return;
    var id   = saveBtn.getAttribute('data-id');
    var wrap = saveBtn.closest('.card-body');
    var input= wrap.querySelector('input[name="existing_images['+id+'][description]"]');
    var description = input ? input.value : '';

    saveBtn.disabled = true;
    var original = saveBtn.innerHTML;
    saveBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin mr-1"></i> Saving...';

    fetch(base + '/landlord/properties/images/' + id, {
      method: 'PATCH',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ description: description })
    }).then(function(res){
      if (res.ok) {
        saveBtn.innerHTML = '<i class="fas fa-check mr-1"></i> Saved';
        setTimeout(function(){ saveBtn.innerHTML = original; saveBtn.disabled = false; }, 1200);
      } else {
        return res.json().catch(function(){ return {}; }).then(function(data){
          saveBtn.disabled = false;
          saveBtn.innerHTML = original;
          if (typeof Swal!=='undefined') Swal.fire('Error!', data.message || 'Failed to update description.', 'error');
          else alert(data.message || 'Failed to update description.');
        });
      }
    }).catch(function(){
      saveBtn.disabled = false; saveBtn.innerHTML = original;
      if (typeof Swal!=='undefined') Swal.fire('Error!', 'Request failed.', 'error');
      else alert('Request failed.');
    });
  });

  // Delete image (instant AJAX delete — note: does not adjust min-5; user must respect checks before saving form)
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.js-delete-image'); if (!btn) return;
    var id = btn.getAttribute('data-id'); if (!id) return;

    function doDelete(){
      fetch(base + '/landlord/properties/images/' + id, {
        method:'DELETE', headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}
      }).then(function(res){
        if (res.ok) {
          var tile = document.querySelector('.image-tile[data-image-id="'+id+'"]');
          if (tile) tile.remove();
          // reduce the data-existing-count since one existing image is removed via AJAX
          var formEl = document.getElementById('propertyEditForm');
          if (formEl) {
            var cur = parseInt(formEl.getAttribute('data-existing-count') || '0', 10);
            formEl.setAttribute('data-existing-count', Math.max(0, cur - 1));
          }
          if (typeof Swal!=='undefined') Swal.fire('Deleted!','The image has been removed.','success');
          else alert('Deleted.');
        } else {
          return res.json().catch(function(){ return {}; }).then(function(data){
            if (typeof Swal!=='undefined') Swal.fire('Error!', data.message || 'Something went wrong.', 'error');
            else alert(data.message || 'Something went wrong.');
          });
        }
      }).catch(function(){
        if (typeof Swal!=='undefined') Swal.fire('Error!','Request failed.','error');
        else alert('Request failed.');
      });
    }

    if (typeof Swal === 'undefined') {
      if (!confirm('Delete this image permanently?')) return;
      return doDelete();
    }

    Swal.fire({
      title:'Are you sure?', text:'This image will be permanently deleted.',
      icon:'warning', showCancelButton:true, confirmButtonColor:'#00b7ff', cancelButtonColor:'#d33',
      confirmButtonText:'Yes, delete it!'
    }).then(function(r){
      if (!r.isConfirmed) return;
      Swal.fire({ title:'Deleting...', didOpen:function(){ Swal.showLoading(); }, allowOutsideClick:false, showConfirmButton:false });
      doDelete();
    });
  });
})();
</script>
@endpush
