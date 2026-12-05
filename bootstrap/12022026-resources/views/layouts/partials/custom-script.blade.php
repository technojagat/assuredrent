<script>

function bindCascade(countrySel, provinceSel, citySel, opts = {}) {
  const $country  = $(countrySel);
  const $province = $(provinceSel);
  const $city     = $(citySel);

  const urls = Object.assign({
    provinces: (countryId) => `{{ url('get-provinces') }}/${countryId}`,
    cities:    (provinceId) => `{{ url('get-cities') }}/${provinceId}`,
  }, opts.urls || {});

  const initial = opts.initial || {};

  // helpers
  function opt(label, value = '') { return `<option value="${value}">${label}</option>`; }
  function fill($el, items, placeholder) {
    let html = opt(placeholder, '');
    items.forEach(i => html += `<option value="${i.id}">${i.name}</option>`);
    $el.html(html);
  }

  // when Country changes → load Provinces, then trigger Province change
  $country.on('change', function () {
    const id = this.value;
    fill($province, [], 'Loading...');
    fill($city, [], 'Select city');
    if (!id) { fill($province, [], 'Select province'); return; }

    $.get(urls.provinces(id), function (data) {
      fill($province, data, 'Select province');

      // If we have an initial province to restore (first boot or after a country swap)
      const want = initial.provinceId;
      if (want && data.some(p => String(p.id) === String(want))) {
        $province.val(String(want));
      }
      $province.trigger('change'); // will load cities next
    });
  });

  // when Province changes → load Cities
  $province.on('change', function () {
    const id = this.value;
    fill($city, [], 'Loading...');
    if (!id) { fill($city, [], 'Select city'); return; }

    $.get(urls.cities(id), function (data) {
      fill($city, data, 'Select city');

      // If we have an initial city to restore
      const want = initial.cityId;
      if (want && data.some(c => String(c.id) === String(want))) {
        $city.val(String(want));
      }
    });
  });

  // ---- Bootstrapping on page load ----
  // If province/city selects are empty or have only placeholder, hydrate from current selections.
  const selectedCountry  = $country.val();
  const selectedProvince = $province.val();
  const selectedCity     = $city.val();

  // If the server already rendered full option lists (e.g., Step 1 edit), we don't need to fetch.
  // If not, trigger fetches and pass the current selections as "initial".
  const provinceNeedsFetch = !$province.find('option[value!=""]').length;
  const cityNeedsFetch     = !$city.find('option[value!=""]').length;

  // Seed initial wanted IDs if not provided
  if (!initial.provinceId && selectedProvince) initial.provinceId = selectedProvince;
  if (!initial.cityId && selectedCity) initial.cityId = selectedCity;

  if (selectedCountry && (provinceNeedsFetch || cityNeedsFetch)) {
    // Trigger the chain; province/city will be selected if available
    $country.trigger('change');
  }
}

// ------- Apply to all three sections -------
// Living Address
bindCascade('#living_country_id','#living_province_id','#living_city_id');

// Current Landlord Address
bindCascade('#ll_country_id','#ll_province_id','#ll_city_id');

// Reference Address
bindCascade('#ref_country_id','#ref_province_id','#ref_city_id');
</script>

<script>
(function(){
  if (window.UploadTiles && window.UploadTiles._installed) return;

  const DEFAULTS = { selector: '.upload-drop', maxMB: 5 };

  function bytesToMB(b){ return Math.round((b/1024/1024) * 10) / 10; }
  function updateTileHelp(tile, msgHtml, ok=true){
    const help = tile.querySelector('.upload-help');
    if (!help) return;
    help.innerHTML = ok
      ? `${msgHtml}<div class="text-muted">Ready to upload</div>`
      : `<strong style="color:#b91c1c;">${msgHtml}</strong><div class="text-muted">Please choose another file</div>`;
  }
  function matchesAccept(file, acceptStr){
    if (!acceptStr) return true;
    const accepts = acceptStr.split(',').map(s=>s.trim().toLowerCase()).filter(Boolean);
    const name = file.name.toLowerCase();
    const type = (file.type || '').toLowerCase();
    return accepts.some(rule=>{
      if (rule.startsWith('.')) return name.endsWith(rule);
      if (rule.includes('/*')) return type.startsWith(rule.replace('/*',''));
      return type === rule;
    });
  }
  function setFilesOnInput(input, file){
    const dt = new DataTransfer();
    dt.items.add(file);
    input.files = dt.files;
    input.dispatchEvent(new Event('change', { bubbles:true }));
  }
  function bindOne(tile, maxMB){
    if (tile.dataset.utBound === '1') return;          // avoid rebinding
    tile.dataset.utBound = '1';

    tile.setAttribute('tabindex','0');
    tile.setAttribute('role','button');

    const input = tile.querySelector('input.upload-input');
    if (!input) return;

    function onDragEnter(e){ e.preventDefault(); e.stopPropagation(); tile.classList.add('dragover'); }
    function onDragOver(e){ e.preventDefault(); e.stopPropagation(); tile.classList.add('dragover'); }
    function onDragLeave(e){ e.preventDefault(); e.stopPropagation(); tile.classList.remove('dragover'); }
    function onDrop(e){
      e.preventDefault(); e.stopPropagation(); tile.classList.remove('dragover');
      const files = e.dataTransfer?.files ? Array.from(e.dataTransfer.files) : [];
      if (!files.length) return;
      const file = files[0];

      if (!matchesAccept(file, input.getAttribute('accept') || '')){
        updateTileHelp(tile, `Unsupported type: ${file.name}`, false);
        return;
      }
      if (file.size > maxMB * 1024 * 1024){
        updateTileHelp(tile, `Too large (${bytesToMB(file.size)}MB). Max ${maxMB}MB.`, false);
        return;
      }
      setFilesOnInput(input, file);
      updateTileHelp(tile, `<strong>${file.name}</strong>`);
    }

    tile.addEventListener('keydown', e=>{
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); }
    });
    tile.addEventListener('dragenter', onDragEnter);
    tile.addEventListener('dragover',  onDragOver);
    tile.addEventListener('dragleave', onDragLeave);
    tile.addEventListener('drop',      onDrop);

    input.addEventListener('change', function(){
      const f = this.files && this.files[0];
      if (f) updateTileHelp(tile, `<strong>${f.name}</strong>`);
    });
  }

  function bindAll(opts = {}){
    const { selector, maxMB } = Object.assign({}, DEFAULTS, opts);
    document.querySelectorAll(selector).forEach(el => bindOne(el, maxMB));
  }

  // Auto-bind on load
  document.addEventListener('DOMContentLoaded', () => bindAll());

  // Auto-bind dynamically inserted tiles
  const mo = new MutationObserver(muts => {
    for (const m of muts) {
      m.addedNodes.forEach(node => {
        if (!(node instanceof HTMLElement)) return;
        if (node.matches?.(DEFAULTS.selector)) bindOne(node, DEFAULTS.maxMB);
        node.querySelectorAll?.(DEFAULTS.selector).forEach(el => bindOne(el, DEFAULTS.maxMB));
      });
    }
  });
  mo.observe(document.documentElement, { childList: true, subtree: true });

  // Expose a tiny API (optional)
  window.UploadTiles = {
    _installed: true,
    bind: bindAll,                        // UploadTiles.bind({ selector: '.x', maxMB: 10 })
    setDefaults: (d) => Object.assign(DEFAULTS, d),
  };
})();
</script>

<script>
  (function(){
    const LOADER_MIN_MS = 200;
    const ajaxDebounceMS = 120;
    const loader = document.getElementById('app-loader');
    if(!loader) return;

    let t0 = performance.now();
    let ajaxTimer = null, ajaxActive = 0;
    const show = ()=> loader.classList.remove('is-hidden');
    const hide = ()=>{
      const elapsed = performance.now() - t0;
      const wait = Math.max(0, LOADER_MIN_MS - elapsed);
      setTimeout(()=> loader.classList.add('is-hidden'), wait);
    };

    // Initial page load
    document.addEventListener('readystatechange', function(){
      if(document.readyState === 'complete') hide();
    });

    // Show on full navigations
    window.addEventListener('beforeunload', function(){ show(); });

    // ⬇️ UPDATED: ignore lightbox links when deciding to show loader
    document.addEventListener('click', function(e){
      const a = e.target.closest('a[href]');
      if(!a) return;

      // skip lightbox triggers
      if (a.matches('[data-lightbox], [rel="lightbox"], [data-toggle="lightbox"]')) return;

      const url = a.getAttribute('href');
      const target = a.getAttribute('target');
      if (url && !url.startsWith('#') && (!target || target === '_self')) show();
    }, true);

    document.addEventListener('submit', function(){ show(); }, true);

    // jQuery AJAX hooks (unchanged)
    if (window.jQuery) {
      $(document).ajaxStart(function(){
        ajaxActive++;
        clearTimeout(ajaxTimer);
        ajaxTimer = setTimeout(()=> show(), ajaxDebounceMS);
      });
      $(document).ajaxStop(function(){
        ajaxActive = Math.max(0, ajaxActive-1);
        if (ajaxActive === 0){
          clearTimeout(ajaxTimer);
          hide();
        }
      });
    }

    // ⬇️ NEW: Lightbox2 event hooks — hide loader just in case
    document.addEventListener('lightbox:opened', hide);
    document.addEventListener('lightbox:change', hide);
    document.addEventListener('lightbox:closed', hide);

    window.AppLoader = { show, hide };
  })();
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('step1Form');
  const submitBtn = document.getElementById('step1NextBtn');
  if (!form || !submitBtn) return;

  // Normalize prefilled postal codes to "A9A 9A9"
  document.querySelectorAll('.postal-format').forEach(el => {
    if (el.value) {
      const raw = el.value.replace(/\s+/g, '').toUpperCase(); // L1N0J5
      if (/^[A-Z]\d[A-Z]\d[A-Z]\d$/.test(raw)) {
        el.value = raw.slice(0,3) + ' ' + raw.slice(3);       // L1N 0J5
      }
    }
  });

  const update = () => { submitBtn.disabled = !form.checkValidity(); };

  // Initial check for prefilled edit values
  update();

  // Live checks
  form.addEventListener('input', update);
  form.addEventListener('change', update);
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  if (window.Inputmask) {
    Inputmask({
      mask: "a9a 9a9",
      // placeholder: " ",
      // casing: "upper",
      // showMaskOnHover: false,
      // showMaskOnFocus: true,
      // clearIncomplete: false
    }).mask(document.querySelectorAll('.postal-format'));
  }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const fileInputs = document.querySelectorAll('.upload-input');

  fileInputs.forEach(input => {
    input.addEventListener('change', function () {
      const dropArea = this.closest('.upload-drop');
      if (this.files && this.files.length > 0) {
        dropArea.classList.add('has-file');
      } else {
        dropArea.classList.remove('has-file');
      }
    });
  });
});
</script>
<script>
  (function () {
    const loader = document.getElementById('app-loader');

    window.AppLoader = {
      show() { loader?.classList.add('is-active'); },
      hide() { loader?.classList.remove('is-active'); }
    };

    document.addEventListener('DOMContentLoaded', function () {
      AppLoader.hide();
    });

  })();
</script>

