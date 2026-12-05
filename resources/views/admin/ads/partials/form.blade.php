{{-- add/update by tanmay das 05-11-26: the ad form as two steps on one page: every input first, then the banner or logo
     upload with its preview, by the chosen type. One <form> posts everything at the end. Shared by create ($ad = null) and edit.
     Expects $sponsors and $adTypes. A failed save reopens the step holding the first error. --}}
@php
    // Only the image lives on step 2; any other error reopens step 1
    $startStep = ($errors->has('image') && $errors->count() === 1) ? 2 : 1;
@endphp

<div class="card-body">
    <ol class="ad-steps list-unstyled" id="adSteps" data-start="{{ $startStep }}">
        <li class="ad-step-item"><button type="button" class="ad-step" data-step="1"><span class="ad-step-num">1</span><span class="ad-step-label"><i class="fas fa-file-alt mr-1"></i>Ad Details</span></button></li>
        <li class="ad-step-line" aria-hidden="true"></li>
        <li class="ad-step-item"><button type="button" class="ad-step" data-step="2"><span class="ad-step-num">2</span><span class="ad-step-label"><i class="fas fa-image mr-1"></i><span id="adStep2Label">Banner</span></span></button></li>
        <li class="ad-step-count small text-muted" id="adStepCount" aria-live="polite"></li>
    </ol>

    {{-- Step 1: every input --}}
    <section class="ad-pane" data-pane="1" aria-labelledby="adPaneTitle1">
        <h5 class="ad-pane-title" id="adPaneTitle1" tabindex="-1">Ad details</h5>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="small text-muted req" for="adSponsor">Sponsor</label>
                <select name="sponsor_id" id="adSponsor" class="form-control select2" style="width:100%" required>
                    <option value="">-- Select Sponsor --</option>
                    @foreach($sponsors as $sponsor)
                    <option value="{{ $sponsor->id }}" {{ (string) old('sponsor_id', $ad?->sponsor_id) === (string) $sponsor->id ? 'selected' : '' }}>
                        {{ $sponsor->name }} ({{ $sponsor->business_name }})
                    </option>
                    @endforeach
                </select>
                @error('sponsor_id')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6 mb-3">
                <label class="small text-muted req" for="adType">Ad Type</label>
                <select name="ad_type_id" id="adType" class="form-control" required>
                    @foreach($adTypes as $adType)
                    <option value="{{ $adType->id }}" data-placement="{{ $adType->placement }}" {{ (string) old('ad_type_id', $ad?->ad_type_id ?? ($adTypes->firstWhere('id', $defaultTypeId ?? 0)?->id ?? $adTypes->first()?->id)) === (string) $adType->id ? 'selected' : '' }}>{{ $adType->name }}</option>
                    @endforeach
                </select>
                <small class="form-text text-muted" id="adTypeHelp"></small>
                @error('ad_type_id')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6 mb-3">
                <label class="small text-muted req" for="adAmount">Amount (CAD$)</label>
                <input type="number" step="0.01" min="0" name="amount" id="adAmount" class="form-control" value="{{ old('amount', $ad?->amount) }}" required>
                @error('amount')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6 mb-3">
                <label class="small text-muted req" for="adFromDate">From Date</label>
                <input type="date" data-year-range="both" name="from_date" id="adFromDate" class="form-control"
                       value="{{ old('from_date', $ad ? $ad->from_date->format('Y-m-d') : date('Y-m-d')) }}" required>
                @error('from_date')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6 mb-3">
                <label class="small text-muted req" for="adToDate">To Date</label>
                <input type="date" data-year-range="both" name="to_date" id="adToDate" class="form-control"
                       value="{{ old('to_date', $ad ? $ad->to_date->format('Y-m-d') : date('Y-m-d', strtotime('+30 days'))) }}" required>
                @error('to_date')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6 mb-3">
                <label class="small text-muted" for="adInvoice">Invoice Number</label>
                <input type="text" name="invoice_no" id="adInvoice" maxlength="100" class="form-control" value="{{ old('invoice_no', $ad?->invoice_no) }}">
                @error('invoice_no')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6 mb-3">
                <label class="small text-muted" id="adLinkLabel" for="adLinkUrl">Website URL</label>
                <input type="url" name="link_url" id="adLinkUrl" maxlength="500" placeholder="https://www.example.com"
                       class="form-control @error('link_url') is-invalid @enderror" value="{{ old('link_url', $ad?->link_url) }}">
                <small class="form-text text-muted" id="adLinkHelp"></small>
                @error('link_url')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6 mb-3">
                <label class="small text-muted" for="adTitle">Title (Optional)</label>
                <input type="text" name="title" id="adTitle" maxlength="255" class="form-control" value="{{ old('title', $ad?->title) }}">
                @error('title')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            @if($ad)
            <div class="col-md-6 mb-3">
                <label class="small text-muted req" for="adStatus">Status</label>
                <select name="status" id="adStatus" class="form-control" required>
                    <option value="active" {{ old('status', $ad->status) === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ old('status', $ad->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('status')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
            @endif

            <div class="col-md-12 mb-3">
                <label class="small text-muted" for="adDescription">Description (Optional, max 200 characters)</label>
                <textarea name="description" id="adDescription" class="form-control" rows="3" maxlength="200">{{ old('description', $ad?->description) }}</textarea>
                @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6 mb-3">
                <label class="small text-muted" for="adNote">Note</label>
                <textarea name="note" id="adNote" class="form-control" rows="2" maxlength="1000">{{ old('note', $ad?->note) }}</textarea>
                @error('note')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>

            <div class="col-md-6 mb-3">
                <label class="small text-muted" for="adRemarks">Remarks</label>
                <textarea name="remarks" id="adRemarks" class="form-control" rows="2" maxlength="1000">{{ old('remarks', $ad?->remarks) }}</textarea>
                @error('remarks')<div class="text-danger small">{{ $message }}</div>@enderror
            </div>
        </div>
    </section>

    {{-- Step 2: the banner or logo screen, by the chosen type's placement --}}
    <section class="ad-pane d-none" data-pane="2" aria-labelledby="adPaneTitle2">
        <h5 class="ad-pane-title" id="adPaneTitle2" tabindex="-1">Upload the banner</h5>

        <div class="alert alert-info" id="adSizeAlert">
            <strong>Recommended size:</strong> Width <b>1280px</b>, Height <b>1000px</b>. Other sizes are allowed - check the homepage preview below; you will be asked to confirm before an off-size image is saved.<br><span class="small">The homepage slider crops the edges a little on tablets and phones, so keep text and logos near the centre.</span>
        </div>

        <div class="row">
            @if($ad)
            <div class="col-md-12 mb-3" id="adCurrentBanner">
                <label class="small text-muted d-block">Current Banner</label>
                <img src="{{ asset('public/'.$ad->image_path) }}" alt="Current ad image" style="max-width:320px;width:100%;border-radius:6px;border:1px solid #eee;">
            </div>
            @endif

            <div class="col-md-12 mb-3">
                <label class="small text-muted {{ $ad ? '' : 'req' }}" id="adImageLabel">{{ $ad ? 'Replace Banner (Optional)' : 'Banner Image' }}</label>
                <div class="dz-area border rounded p-4 text-center" id="adDropzone"
                     style="background:#f9fafb;border:2px dashed #d1d5db;cursor:pointer;"
                     onclick="document.getElementById('ad-image').click()"
                     ondragover="event.preventDefault(); this.classList.add('shadow-sm');"
                     ondragleave="this.classList.remove('shadow-sm');"
                     ondrop="handleDrop(event)">
                    <div class="mb-2"><i class="fas fa-cloud-upload-alt fa-2x"></i></div>
                    <div class="font-weight-bold mb-1">Drag & drop to upload</div>
                    <div class="text-muted small">or click to browse</div>
                    <div class="text-muted small mt-1" id="adSizeHint">PNG/JPG/WEBP · Max 4MB · Recommended 1280×1000</div>
                    <div class="small font-weight-bold mt-2 d-none" id="adPickedFile"></div>
                    <img id="preview-img" class="mt-3 d-none" alt="" style="max-width:100%; border-radius:6px; border:1px solid #eee;">
                </div>
                <input id="ad-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="d-none" onchange="previewImage(this)" data-required="{{ $ad ? '0' : '1' }}">
                <div class="text-danger small mt-2 d-none" id="adImageError" role="alert"></div>
                @error('image')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            </div>

            @include('admin.ads.partials.logo-preview', ['ad' => $ad])

            <div class="col-md-12 mb-3" id="adSliderPreviewWrap">
                @include('admin.banners.partials.slider-preview', ['currentImage' => $ad?->image_path, 'inputId' => 'ad-image', 'previewFn' => 'previewImage'])
            </div>
        </div>
    </section>
</div>

{{-- buttons stay on the left: the floating notifications panel covers the bottom-right corner --}}
<div class="card-footer ad-step-actions">
    <button type="button" class="btn btn-secondary d-none" id="adPrev"><i class="fas fa-arrow-left mr-1"></i> Previous</button>
    <button type="button" class="btn btn-primary" id="adNext">Next <i class="fas fa-arrow-right ml-1"></i></button>
    <button type="submit" class="btn btn-primary d-none" id="adSubmit"><i class="fas fa-save mr-1"></i> {{ $ad ? 'Update Ad' : 'Create Ad' }}</button>
</div>

@push('styles')
<style>
  .ad-steps { display: flex; align-items: center; gap: 12px; margin: 0 0 1.5rem; }
  .ad-step-item { flex: 0 0 auto; }
  .ad-step { display: flex; align-items: center; gap: 8px; padding: 2px; background: none; border: 0; border-radius: 999px; font-weight: 600; color: #1C2E4A; opacity: .6; cursor: pointer; }
  .ad-step:focus-visible { outline: 3px solid #00CEA8; outline-offset: 2px; }
  .ad-step-num { display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 50%; color: #1C2E4A; background: #cbd5e0; font-weight: 700; }
  .ad-step.is-done, .ad-step.is-current { opacity: 1; }
  .ad-step.is-done .ad-step-num, .ad-step.is-current .ad-step-num { color: #fff; background: #18152e; }
  .ad-step-line { flex: 0 1 60px; min-width: 12px; height: 4px; border-radius: 2px; background: #e2e8f0; }
  .ad-step-line.is-done { background: #18152e; }
  .ad-step-count { margin-left: auto; white-space: nowrap; }
  .ad-step-actions { display: flex; flex-wrap: wrap; gap: 8px; }
  .ad-pane-title { margin-bottom: 1rem; font-weight: 700; color: #1C2E4A; }
  .ad-pane-title:focus { outline: none; }
  #adDropzone.is-invalid { border-color: #dc3545 !important; }
  @media (max-width: 575.98px) {
    .ad-steps { gap: 6px; flex-wrap: wrap; }
    .ad-step { flex-direction: column; gap: 4px; font-size: .78rem; }
    .ad-step-label i { display: none; }
    .ad-step-line { flex: 1 1 12px; }
    .ad-step-count { flex: 0 0 100%; text-align: center; margin: 0; }
  }
</style>
@endpush

@push('scripts')
<script>
function previewImage(input) {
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

function handleDrop(ev) {
    ev.preventDefault();
    ev.currentTarget.classList.remove('shadow-sm');
    if (ev.dataTransfer && ev.dataTransfer.files && ev.dataTransfer.files.length) {
        const input = document.getElementById('ad-image');
        input.files = ev.dataTransfer.files;
        input.dispatchEvent(new Event('change')); // the input's onchange calls previewImage()
    }
}

document.addEventListener('DOMContentLoaded', function () {
    var LAST = 2;
    var LOGO = @json(\App\Models\AdType::PLACEMENT_LOGO_STRIP);
    var IS_EDIT = @json((bool) $ad);
    var steps = document.getElementById('adSteps');
    var form = steps.closest('form');
    var panes = form.querySelectorAll('.ad-pane');
    var prev = document.getElementById('adPrev');
    var next = document.getElementById('adNext');
    var submit = document.getElementById('adSubmit');
    var type = document.getElementById('adType');
    var image = document.getElementById('ad-image');
    var imageError = document.getElementById('adImageError');
    var dropzone = document.getElementById('adDropzone');
    var current = 1;

    function isLogo() {
        var chosen = type.options[type.selectedIndex];
        return !!chosen && chosen.dataset.placement === LOGO;
    }

    function applyType() {
        var noun = isLogo() ? 'Logo' : 'Banner';
        document.getElementById('adStep2Label').textContent = noun;
        document.getElementById('adPaneTitle2').textContent = 'Upload the ' + noun.toLowerCase();
        document.getElementById('adImageLabel').textContent = IS_EDIT ? 'Replace ' + noun + ' (Optional)' : noun + ' Image';
        var currentBanner = document.getElementById('adCurrentBanner');
        if (currentBanner) { currentBanner.classList.toggle('d-none', isLogo()); }
    }

    function clearImageError() {
        imageError.classList.add('d-none');
        dropzone.classList.remove('is-invalid');
    }

    function stepIsValid(n) {
        var pane = form.querySelector('.ad-pane[data-pane="' + n + '"]');
        var fields = pane.querySelectorAll('input:not([type=file]), select, textarea');
        for (var i = 0; i < fields.length; i++) {
            if (!fields[i].checkValidity()) {
                show(n);
                fields[i].reportValidity();
                return false;
            }
        }
        if (n === 1) {
            var from = document.getElementById('adFromDate').value;
            var to = document.getElementById('adToDate').value;
            if (from && to && from > to) {
                Swal.fire('Error', 'To Date must be on or after From Date', 'error');
                return false;
            }
        }
        if (n === 2 && image.dataset.required === '1' && !(image.files && image.files.length)) {
            imageError.textContent = 'Please choose the ' + (isLogo() ? 'logo' : 'banner') + ' image.';
            imageError.classList.remove('d-none');
            dropzone.classList.add('is-invalid');
            dropzone.scrollIntoView({ block: 'center' });
            return false;
        }
        return true;
    }

    function show(n, moveFocus) {
        current = n;
        panes.forEach(function (p) { p.classList.toggle('d-none', Number(p.dataset.pane) !== n); });
        steps.querySelectorAll('.ad-step').forEach(function (b) {
            var s = Number(b.dataset.step);
            b.classList.toggle('is-current', s === n);
            b.classList.toggle('is-done', s < n);
            if (s === n) { b.setAttribute('aria-current', 'step'); } else { b.removeAttribute('aria-current'); }
        });
        steps.querySelectorAll('.ad-step-line').forEach(function (l, i) { l.classList.toggle('is-done', i + 1 < n); });
        document.getElementById('adStepCount').textContent = 'Step ' + n + ' of ' + LAST;
        prev.classList.toggle('d-none', n === 1);
        next.classList.toggle('d-none', n === LAST);
        submit.classList.toggle('d-none', n !== LAST);
        if (moveFocus) {
            var title = document.getElementById('adPaneTitle' + n);
            title.focus({ preventScroll: true });
            steps.scrollIntoView({ block: 'nearest' });
        }
    }

    // Going forward checks every step on the way; going back never blocks.
    function goTo(n) {
        for (var s = current; s < n; s++) {
            if (!stepIsValid(s)) { return; }
        }
        show(n, true);
    }

    next.addEventListener('click', function () { goTo(current + 1); });
    prev.addEventListener('click', function () { goTo(current - 1); });
    steps.addEventListener('click', function (e) {
        var b = e.target.closest('.ad-step');
        if (b) { goTo(Number(b.dataset.step)); }
    });

    // Enter moves on instead of submitting before the last step
    form.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && current < LAST && e.target.tagName !== 'TEXTAREA' && e.target.tagName !== 'BUTTON' && !e.target.closest('.select2-container')) {
            e.preventDefault();
            goTo(current + 1);
        }
    });

    // Capture phase: a blocked save must stop before the banner's image-size confirmation opens
    form.addEventListener('submit', function (e) {
        if (current < LAST || !stepIsValid(LAST)) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    }, true);

    type.addEventListener('change', applyType);
    image.addEventListener('change', function () {
        clearImageError();
        var f = image.files && image.files[0];
        var picked = document.getElementById('adPickedFile');
        picked.textContent = f ? 'Selected: ' + f.name : '';
        picked.classList.toggle('d-none', !f);
    });

    applyType();
    show(Number(steps.dataset.start) || 1);
});
</script>
@endpush
