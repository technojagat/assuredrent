{{-- add/update by tanmay das 05-11-26: how a Logo ad looks in the homepage strip (fixed-height box, logo centred,
     width follows the logo, in its own colours). Also switches the form between the two ad types. --}}
@php
    $savedLogoUrl = ($ad && \App\Support\StoredFile::exists($ad->image_path)) ? asset('public/' . $ad->image_path) : null;
@endphp
<div class="col-md-12 mb-3 d-none" id="adLogoPreviewWrap">
    <label class="d-block mb-1">Homepage logo preview</label>
    <p class="small text-muted mb-2">Gray on the website; hover over it to see the color version. Your logo is sized automatically to fit the box, whatever size you upload. A transparent PNG looks best.</p>
    <div class="ad-logo-box" id="adLogoBox" data-current="{{ $savedLogoUrl }}">
        <img id="adLogoImg" class="d-none" alt="Logo preview">
        <span id="adLogoEmpty" class="small text-muted"><i class="fas fa-image mr-1"></i>Choose an image to see the preview</span>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var type = document.getElementById('adType');
  var LOGO = @json(\App\Models\AdType::PLACEMENT_LOGO_STRIP);
  var link = document.getElementById('adLinkUrl');
  var help = document.getElementById('adLinkHelp');
  var label = document.getElementById('adLinkLabel');
  var hint = document.getElementById('adSizeHint');
  var img = document.getElementById('adLogoImg');
  var empty = document.getElementById('adLogoEmpty');
  var blobUrl = null;

  function show(url) {
    if (url) { img.src = url; } else { img.removeAttribute('src'); }
    img.classList.toggle('d-none', !url);
    empty.classList.toggle('d-none', !!url);
  }

  function applyType() {
    var chosen = type.options[type.selectedIndex];
    var isLogo = !!chosen && chosen.dataset.placement === LOGO;
    document.getElementById('adSizeAlert').classList.toggle('d-none', isLogo);
    document.getElementById('adSliderPreviewWrap').classList.toggle('d-none', isLogo);
    document.getElementById('adLogoPreviewWrap').classList.toggle('d-none', !isLogo);
    hint.textContent = 'PNG/JPG/WEBP · Max 4MB · ' + (isLogo ? 'Any size' : 'Recommended 1280×1000');
    link.required = isLogo;
    label.classList.toggle('req', isLogo);
    document.getElementById('adTypeHelp').textContent = isLogo ? 'Shows in the scrolling logo strip below the homepage hero.' : 'Shows in the homepage slider.';
    help.textContent = isLogo
      ? 'Required. Clicking the logo on the homepage opens this website in a new tab.'
      : 'Optional. Clicking the banner on the homepage opens this website in a new tab.';
  }

  // The page's file input and drag & drop both call previewImage()
  var orig = window.previewImage;
  window.previewImage = function (el) {
    orig(el);
    var f = el.files && el.files[0];
    if (!f || !/^image\//.test(f.type)) return;
    if (blobUrl) URL.revokeObjectURL(blobUrl);
    blobUrl = URL.createObjectURL(f);
    show(blobUrl);
  };

  type.addEventListener('change', applyType);
  show(document.getElementById('adLogoBox').dataset.current || null);
  applyType();
});
</script>
@endpush
