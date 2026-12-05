<div class="card form-card shadow-sm mb-4">
  <div class="card-header d-flex align-items-center justify-content-between card-spc-bg">
    <h5 class="mb-0"><i class="fas fa-map-marker-alt mr-2"></i> Current Living Address</h5>
    <!-- <small class="text-muted">Tell us where you currently live</small> -->
  </div>
  <div class="card-body">

    <div class="form-row">
      <div class="form-group col-md-3">
        <label for="living_house_no">House/Apt No. <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-home"></i></span>
          </div>
          <input id="living_house_no" name="living_house_no"
                 value="{{ old('living_house_no', $profile->living_house_no) }}"
                 class="form-control" required autocomplete="address-line1">
        </div>
      </div>

      <div class="form-group col-md-6">
        <label for="living_street">Street <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-road"></i></span>
          </div>
          <input id="living_street" name="living_street"
                 value="{{ old('living_street', $profile->living_street) }}"
                 class="form-control" required autocomplete="address-line2">
        </div>
      </div>

      <div class="form-group col-md-3">
        <label for="living_postal_code">Postal Code <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-mail-bulk"></i></span>
          </div>
          <input id="living_postal_code" name="living_postal_code"
                 value="{{ old('living_postal_code', $profile->living_postal_code) }}"
                 class="form-control postal-format"
                 placeholder="e.g., L1N 0J5"
                 pattern="[A-Za-z]\d[A-Za-z][ ]?\d[A-Za-z]\d"
                 title="Format: A1A 1A1"
                 required autocomplete="postal-code">
        </div>
        <small class="form-text text-muted mt-1">Canadian format (A1A&nbsp;1A1).</small>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group col-md-3">
        <label for="living_country_id">Country <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-globe"></i></span>
          </div>
          <select id="living_country_id" name="living_country_id" class="form-control select2" required autocomplete="country">
            <option value="">Select country</option>
            @foreach($countries as $c)
              <option value="{{ $c->id }}" {{ (int)old('living_country_id', $profile->living_country_id) === (int)$c->id ? 'selected' : '' }}>
                {{ $c->name }}
              </option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="form-group col-md-3">
        <label for="living_province_id">Province <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-location-arrow"></i></span>
          </div>
          <select id="living_province_id" name="living_province_id" class="form-control select2" required autocomplete="address-level1">
            @if($provinces->count())
              @foreach($provinces as $p)
                <option value="{{ $p->id }}" {{ (int)old('living_province_id', $profile->living_province_id) === (int)$p->id ? 'selected' : '' }}>
                  {{ $p->name }}
                </option>
              @endforeach
            @else
              <option value="">Select province</option>
            @endif
          </select>
        </div>
      </div>

      <div class="form-group col-md-3">
        <label for="living_city_id">City <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-city"></i></span>
          </div>
          <select id="living_city_id" name="living_city_id" class="form-control select2" required autocomplete="address-level2">
            @if($cities->count())
              @foreach($cities as $ci)
                <option value="{{ $ci->id }}" {{ (int)old('living_city_id', $profile->living_city_id) === (int)$ci->id ? 'selected' : '' }}>
                  {{ $ci->name }}
                </option>
              @endforeach
            @else
              <option value="">Select city</option>
            @endif
          </select>
        </div>
      </div>

      <div class="form-group col-md-3">
        <label for="living_from">Living From <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="far fa-calendar-alt"></i></span>
          </div>
          <input type="date" id="living_from" name="living_from"
             value="{{ old('living_from', optional($profile->living_from)->format('d M Y')) }}"
             class="form-control" required max="{{ now()->subDay()->toDateString() }}">
        </div>
      </div>
    </div>

  </div>
</div>

<div class="card form-card shadow-sm">
  <div class="card-header card-spc-bg d-flex align-items-center justify-content-between">
    <h5 class="mb-0"><i class="fas fa-user-tie mr-2"></i> Current Landlord</h5>

    {{-- Same Address toggle --}}
    <div class="custom-control custom-checkbox">
      <input type="checkbox" class="custom-control-input" id="ll_same_address">
      <label class="custom-control-label" for="ll_same_address">Same Address</label>
    </div>
    <!-- <small class="text-muted">Who manages your current place</small> -->
  </div>
  <div class="card-body">

    <div class="form-row">
      <div class="form-group col-md-6">
        <label for="current_landlord_name">Landlord Name <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-id-badge"></i></span>
          </div>
          <input id="current_landlord_name" name="current_landlord_name"
                 value="{{ old('current_landlord_name', $profile->current_landlord_name) }}"
                 class="form-control" required autocomplete="name">
        </div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group col-md-3">
        <label for="current_landlord_house_no">House/Apt No. <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-home"></i></span>
          </div>
          <input id="current_landlord_house_no" name="current_landlord_house_no"
                 value="{{ old('current_landlord_house_no', $profile->current_landlord_house_no) }}"
                 class="form-control" required>
        </div>
      </div>

      <div class="form-group col-md-6">
        <label for="current_landlord_street">Street <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-road"></i></span>
          </div>
          <input id="current_landlord_street" name="current_landlord_street"
                 value="{{ old('current_landlord_street', $profile->current_landlord_street) }}"
                 class="form-control" required>
        </div>
      </div>

      <div class="form-group col-md-3">
        <label for="current_landlord_postal_code">Postal Code <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-mail-bulk"></i></span>
          </div>
          <input id="current_landlord_postal_code" name="current_landlord_postal_code"
                 value="{{ old('current_landlord_postal_code', $profile->current_landlord_postal_code) }}"
                 class="form-control postal-format"
                 placeholder="e.g., L1N 0J5"
                 pattern="[A-Za-z]\d[A-Za-z][ ]?\d[A-Za-z]\d"
                 title="Format: A1A 1A1"
                 required>
        </div>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group col-md-3">
        <label for="ll_country_id">Country <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-globe"></i></span>
          </div>
          <select id="ll_country_id" name="current_landlord_country_id" class="form-control select2" required>
            <option value="">Select country</option>
            @foreach($countries as $c)
              <option value="{{ $c->id }}" {{ (int)old('current_landlord_country_id', $profile->current_landlord_country_id) === (int)$c->id ? 'selected' : '' }}>
                {{ $c->name }}
              </option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="form-group col-md-3">
        <label for="ll_province_id">Province <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-location-arrow"></i></span>
          </div>
          <select id="ll_province_id" name="current_landlord_province_id" class="form-control select2" required>
            @if($llProvinces->count())
              @foreach($llProvinces as $p)
                <option value="{{ $p->id }}" {{ (int)old('current_landlord_province_id', $profile->current_landlord_province_id) === (int)$p->id ? 'selected' : '' }}>
                  {{ $p->name }}
                </option>
              @endforeach
            @else
              <option value="">Select province</option>
            @endif
          </select>
        </div>
      </div>

      <div class="form-group col-md-3">
        <label for="ll_city_id">City <span class="text-danger">*</span></label>
        <div class="input-group input-group-elev">
          <div class="input-group-prepend">
            <span class="input-group-text"><i class="fas fa-city"></i></span>
          </div>
          <select id="ll_city_id" name="current_landlord_city_id" class="form-control select2" required>
            @if($llCities->count())
              @foreach($llCities as $ci)
                <option value="{{ $ci->id }}" {{ (int)old('current_landlord_city_id', $profile->current_landlord_city_id) === (int)$ci->id ? 'selected' : '' }}>
                  {{ $ci->name }}
                </option>
              @endforeach
            @else
              <option value="">Select city</option>
            @endif
          </select>
        </div>
      </div>
    </div>

  </div>
</div>


<script>
(function() {
  // ---- URLs for dependent dropdowns (adjust if your routes differ) ----
  const PROVINCES_URL = "{{ url('get-provinces') }}"; // expects /{countryId}
  const CITIES_URL    = "{{ url('get-cities') }}";    // expects /{provinceId}

  // ---- Living address fields ----
  const living = {
    house:   document.getElementById('living_house_no'),
    street:  document.getElementById('living_street'),
    postal:  document.getElementById('living_postal_code'),
    country: document.getElementById('living_country_id'),
    prov:    document.getElementById('living_province_id'),
    city:    document.getElementById('living_city_id')
  };

  // ---- Landlord address fields ----
  const ll = {
    house:   document.getElementById('current_landlord_house_no'),
    street:  document.getElementById('current_landlord_street'),
    postal:  document.getElementById('current_landlord_postal_code'),
    country: document.getElementById('ll_country_id'),
    prov:    document.getElementById('ll_province_id'),
    city:    document.getElementById('ll_city_id')
  };

  const sameCb = document.getElementById('ll_same_address');

  function fetchJSON(url) { return fetch(url, { credentials: 'same-origin' }).then(r => r.json()); }

  // Helpers to refill a select (keeps Select2 happy)
  function refillSelect($select, items, placeholder) {
    const sel = $select instanceof jQuery ? $select : $( $select );
    sel.empty();
    if (placeholder) sel.append($('<option>', { value: '', text: placeholder }));
    items.forEach(it => sel.append($('<option>', { value: String(it.id), text: it.name })));
    sel.trigger('change.select2');
  }

  async function loadLLProvinces(countryId, selectedProvinceId = null) {
    if (!countryId) { refillSelect(ll.prov, [], 'Select province'); refillSelect(ll.city, [], 'Select city'); return; }
    const data = await fetchJSON(`${PROVINCES_URL}/${countryId}`);
    refillSelect(ll.prov, data, 'Select province');
    if (selectedProvinceId) {
      $(ll.prov).val(String(selectedProvinceId)).trigger('change.select2');
    }
    return data;
  }

  async function loadLLCities(provinceId, selectedCityId = null) {
    if (!provinceId) { refillSelect(ll.city, [], 'Select city'); return; }
    const data = await fetchJSON(`${CITIES_URL}/${provinceId}`);
    refillSelect(ll.city, data, 'Select city');
    if (selectedCityId) {
      $(ll.city).val(String(selectedCityId)).trigger('change.select2');
    }
    return data;
  }

  // Copy text inputs
  function copyTextFields() {
    if (living.house && ll.house) ll.house.value = living.house.value || '';
    if (living.street && ll.street) ll.street.value = living.street.value || '';
    if (living.postal && ll.postal) ll.postal.value = living.postal.value || '';
  }

  // Copy selects (with dependent loads)
  async function copySelects() {
    const countryId = living.country ? living.country.value : '';
    const provId    = living.prov    ? living.prov.value    : '';
    const cityId    = living.city    ? living.city.value    : '';

    if (ll.country) {
      $(ll.country).val(countryId || '').trigger('change.select2');
    }

    await loadLLProvinces(countryId, provId);
    await loadLLCities(provId, cityId);
  }

  // Live sync handlers
  const liveHandlers = [];

  function addLiveSync() {
    // Text inputs
    const textPairs = [
      [living.house, ll.house, 'input'],
      [living.street, ll.street, 'input'],
      [living.postal, ll.postal, 'input'],
    ];
    textPairs.forEach(([src, dest, evt]) => {
      if (!src || !dest) return;
      const h = () => { dest.value = src.value; };
      src.addEventListener(evt, h);
      liveHandlers.push([src, evt, h]);
    });

    // Selects
    if (living.country) {
      const hc = async () => {
        $(ll.country).val(living.country.value || '').trigger('change.select2');
        await loadLLProvinces(living.country.value || '', living.prov ? living.prov.value : null);
        await loadLLCities(living.prov ? living.prov.value : '', living.city ? living.city.value : null);
      };
      living.country.addEventListener('change', hc);
      liveHandlers.push([living.country, 'change', hc]);
    }
    if (living.prov) {
      const hp = async () => {
        await loadLLCities(living.prov.value || '', living.city ? living.city.value : null);
      };
      living.prov.addEventListener('change', hp);
      liveHandlers.push([living.prov, 'change', hp]);
    }
    if (living.city) {
      const hci = () => { $(ll.city).val(living.city.value || '').trigger('change.select2'); };
      living.city.addEventListener('change', hci);
      liveHandlers.push([living.city, 'change', hci]);
    }
  }

  function removeLiveSync() {
    while (liveHandlers.length) {
      const [el, evt, h] = liveHandlers.pop();
      el.removeEventListener(evt, h);
    }
  }

  // If user edits any landlord field manually, auto-uncheck same address
  function attachBreakSyncOnLLChange() {
    const llInputs = [ll.house, ll.street, ll.postal, ll.country, ll.prov, ll.city];
    llInputs.forEach(el => {
      if (!el) return;
      const evt = (el.tagName === 'SELECT') ? 'change' : 'input';
      el.addEventListener(evt, () => {
        if (sameCb.checked) {
          sameCb.checked = false;
          removeLiveSync();
        }
      });
    });
  }

  attachBreakSyncOnLLChange();

  // Main toggle
  sameCb.addEventListener('change', async function () {
    if (this.checked) {
      copyTextFields();
      await copySelects();
      addLiveSync();
    } else {
      removeLiveSync();
    }
  });

  // Optional: if you want to auto-check when both addresses already match on load, you can
  // add a small check here and set sameCb.checked = true; then trigger change().
})();
</script>

