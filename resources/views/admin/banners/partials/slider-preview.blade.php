{{-- add/update by tanmay das 01-11-26: live preview of the banner exactly as the homepage hero slider shows it
     (desktop slot 636x500 and phone slot ~336x350, rounded, object-fit: cover, with the title overlay; description + website button under it, 15-11-26).
     Expects the page's file input and the title / description / link_url fields.
     Also used by admin/ads (same slider), which passes $inputId and $previewFn (05-11-26); it has no link_url.
     $currentImage: public-relative path of the saved image (edit page), or null. --}}
@php $currentImageUrl = !empty($currentImage) && \App\Support\StoredFile::exists($currentImage) ? asset('public/' . $currentImage) : null; @endphp
<div class="form-group">
  <label class="d-block mb-1">Homepage preview</label>
  <p class="small text-muted mb-2">How the banner appears in the homepage slider. The slider crops to fit its frame, so check that nothing important is cut off.</p>

  <div class="bsp-size-msg alert d-none mb-2" id="bspSizeMsg" role="status" aria-live="polite"></div>
  <input type="hidden" name="confirm_size" id="bspConfirmSize" value="0">

  <div class="bsp-wrap" id="bannerSliderPreview" data-current="{{ $currentImageUrl }}">
    <figure class="bsp-device bsp-desktop">
      <figcaption>Desktop <span>(636 × 500)</span></figcaption>
      <div class="bsp-frame">
        <img class="bsp-img d-none" alt="Banner preview on desktop">
        <div class="bsp-empty"><i class="fas fa-image"></i><span>Choose an image to see the preview</span></div>
        <div class="bsp-overlay">
          <h4 class="bsp-title"></h4>
        </div>
      </div>
      {{-- add/update by tanmay das 15-11-26: the homepage shows the description and website button under the image --}}
      <div class="bsp-caption">
        <p class="bsp-desc"></p>
        <span class="bsp-visit d-none"><i class="fas fa-external-link-alt mr-1"></i>Visit website</span>
      </div>
    </figure>
    <figure class="bsp-device bsp-phone">
      <figcaption>Phone</figcaption>
      <div class="bsp-frame">
        <img class="bsp-img d-none" alt="Banner preview on a phone">
        <div class="bsp-empty"><i class="fas fa-image"></i></div>
        <div class="bsp-overlay">
          <h4 class="bsp-title"></h4>
        </div>
      </div>
      {{-- add/update by tanmay das 15-11-26: the homepage shows the description and website button under the image --}}
      <div class="bsp-caption">
        <p class="bsp-desc"></p>
        <span class="bsp-visit d-none"><i class="fas fa-external-link-alt mr-1"></i>Visit website</span>
      </div>
    </figure>
  </div>
</div>

@push('styles')
<style>
  /* the upload box's own full-size preview is replaced by the frames below */
  #preview-img { display: none !important; }
  .bsp-wrap { display: flex; flex-direction: row; flex-wrap: wrap; align-items: flex-end; gap: 1.5rem; }
  .bsp-device { margin: 0; }
  .bsp-device figcaption { font-size: .8rem; font-weight: 600; color: #475569; margin-bottom: .35rem; }
  .bsp-device figcaption span { font-weight: 400; }
  .bsp-desktop { flex: 1 1 380px; max-width: 636px; }
  .bsp-phone { flex: 0 0 auto; width: 240px; }
  .bsp-frame { position: relative; border-radius: 20px; overflow: hidden; background: #e9ecef; box-shadow: 0 10px 25px rgba(0,0,0,.12); }
  .bsp-desktop .bsp-frame { aspect-ratio: 636 / 500; }
  .bsp-phone .bsp-frame { aspect-ratio: 336 / 350; border-radius: 16px 16px 0 0 !important; }
  .bsp-img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
  .bsp-empty { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .5rem; color: #94a3b8; font-size: .85rem; text-align: center; padding: 1rem; }
  .bsp-empty i { font-size: 2rem; }
  .bsp-overlay { position: absolute; left: 0; right: 0; bottom: 0; background: linear-gradient(to top, rgba(0,0,0,.8), transparent); padding: 30px 20px 20px; color: #fff; }
  .bsp-title { font-family: 'Outfit', 'Source Sans Pro', sans-serif; font-weight: 700; font-size: 1.5rem; margin: 0 0 .25rem; color: #fff; }
  .bsp-frame { border-radius: 20px 20px 0 0 !important; }
  .bsp-caption { padding: .75rem 1rem 1rem; display: flex; flex-direction: column; align-items: flex-start; gap: .5rem;
                 background: #fff; border-radius: 0 0 20px 20px; box-shadow: 0 10px 25px rgba(0,0,0,.12); }
  .bsp-phone .bsp-caption { border-radius: 0 0 16px 16px; padding: .6rem .75rem .75rem; }
  .bsp-phone .bsp-desc { font-size: .78rem; }
  .bsp-desc { margin: 0; color: #4a5563; font-size: .9rem; line-height: 1.5; overflow-wrap: anywhere; }
  .bsp-phone .bsp-overlay { padding: 22px 14px 14px; }
  .bsp-phone .bsp-title { font-size: 1.1rem; }
  .bsp-visit { display: inline-flex; align-items: center; font-size: .75rem; font-weight: 700; color: #fff;
               background: #0d3b66; border-radius: 999px; padding: .25rem .75rem; }
  .bsp-desc-count { display: block; text-align: right; }
  @media (max-width: 575.98px) { .bsp-phone { width: 100%; max-width: 280px; } }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var root = document.getElementById('bannerSliderPreview');
  if (!root) return;
  var form   = root.closest('form');
  var input  = document.getElementById(@json($inputId ?? 'banner-image'));
  var title  = form.querySelector('[name="title"]');
  var desc   = form.querySelector('[name="description"]');
  var link   = form.querySelector('[name="link_url"]');
  var msg    = document.getElementById('bspSizeMsg');
  var REQ_W = 1280, REQ_H = 1000;
  var blobUrl = null;
  var picked = null; // {w, h} of the chosen file
  var confirmInput = document.getElementById('bspConfirmSize');

  function setImage(url) {
    root.querySelectorAll('.bsp-img').forEach(function (img) {
      if (url) { img.src = url; img.classList.remove('d-none'); } else { img.removeAttribute('src'); img.classList.add('d-none'); }
    });
    root.querySelectorAll('.bsp-empty').forEach(function (el) { el.classList.toggle('d-none', !!url); });
  }

  // Same fallback wording the homepage uses when a banner has no title/description
  function syncText() {
    var t = (title && title.value.trim()) || 'Premium Apartments';
    var d = (desc && desc.value.trim()) || 'City Center Locations';
    root.querySelectorAll('.bsp-title').forEach(function (el) { el.textContent = t; });
    root.querySelectorAll('.bsp-desc').forEach(function (el) { el.textContent = d; });
    var hasLink = !!(link && /^https?:\/\/\S+/i.test(link.value.trim()));
    root.querySelectorAll('.bsp-visit').forEach(function (el) { el.classList.toggle('d-none', !hasLink); });
  }

  function showSize(w, h) {
    picked = { w: w, h: h };
    confirmInput.value = '0';
    var ok = (w === REQ_W && h === REQ_H);
    msg.className = 'bsp-size-msg alert mb-2 ' + (ok ? 'alert-success' : 'alert-warning');
    msg.textContent = ok
      ? 'Image size ' + w + ' × ' + h + ' px - correct.'
      : 'This image is ' + w + ' × ' + h + ' px (recommended ' + REQ_W + ' × ' + REQ_H + '). It will be shown cropped as in the preview below; you will be asked to confirm when saving.';
  }

  function fromFile() {
    var f = input && input.files && input.files[0];
    if (!f || !/^image\//.test(f.type)) return;
    if (blobUrl) URL.revokeObjectURL(blobUrl);
    blobUrl = URL.createObjectURL(f);
    var probe = new Image();
    probe.onload = function () { showSize(probe.naturalWidth, probe.naturalHeight); };
    probe.src = blobUrl;
    setImage(blobUrl);
  }

  // The page's file input (and its drag & drop) call this function; hook in there, or listen directly
  var previewFn = @json($previewFn ?? 'previewBanner');
  if (typeof window[previewFn] === 'function') {
    var orig = window[previewFn];
    window[previewFn] = function (el) { orig(el); fromFile(); };
  } else if (input) {
    input.addEventListener('change', fromFile);
  }
  [title, desc, link].forEach(function (el) { if (el) el.addEventListener('input', syncText); });

  // add/update by tanmay das 15-11-26: description is limited to 200 characters (server checks it too)
  if (desc) {
    var DESC_MAX = 200;
    var counter = document.createElement('small');
    counter.className = 'bsp-desc-count form-text';
    desc.insertAdjacentElement('afterend', counter);
    var countDesc = function () {
      var n = desc.value.length;
      counter.textContent = n + ' / ' + DESC_MAX + ' characters';
      counter.className = 'bsp-desc-count form-text ' + (n > DESC_MAX ? 'text-danger font-weight-bold' : 'text-muted');
    };
    desc.addEventListener('input', countDesc);
    countDesc();
  }

  // An off-size image is saved only after this confirmation (the server checks confirm_size too)
  form.addEventListener('submit', function (e) {
    if (root.offsetParent === null) return; // preview hidden: the ad form's logo type, the slider size doesn't apply
    if (!picked || (picked.w === REQ_W && picked.h === REQ_H) || confirmInput.value === '1') return;
    e.preventDefault();
    var go = function () {
      confirmInput.value = '1';
      form.querySelectorAll('button[type=submit], button:not([type])').forEach(function (b) { b.disabled = true; });
      form.submit();
    };
    if (!window.Swal) { if (window.confirm('This image is ' + picked.w + ' × ' + picked.h + ' px, not ' + REQ_W + ' × ' + REQ_H + '. Save it as shown in the preview?')) go(); return; }
    Swal.fire({
      icon: 'warning',
      title: 'Save this image size?',
      html: 'This image is <b>' + picked.w + ' × ' + picked.h + ' px</b>, not the recommended <b>' + REQ_W + ' × ' + REQ_H + '</b>.<br>'
          + 'It will appear on the homepage cropped exactly as in the preview.',
      showCancelButton: true,
      confirmButtonText: 'Yes, save it',
      cancelButtonText: 'Go back',
      focusCancel: true
    }).then(function (r) { if (r.isConfirmed) go(); });
  });

  setImage(root.dataset.current || null);
  syncText();
});
</script>
@endpush
