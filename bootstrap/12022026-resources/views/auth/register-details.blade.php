@extends('layouts.custom-guest')
@section('title', 'Register - Step 2')

<style type="text/css">
  .form-container {
    align-items: flex-start!important;
    padding: 40px 0!important;
    background: #e0e3cf!important;
  }

  /* Base two-column grid */
  .form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
  }

  /* Address row: House No smaller, Street Name bigger */
  .address-grid {
    display: grid;
    grid-template-columns: 1fr 2fr; /* 1:2 ratio */
    gap: 8px;
  }

  @media (max-width: 768px) {
    .form-grid { grid-template-columns: 1fr; }
    .address-grid { grid-template-columns: 1fr; } /* stack on mobile */
  }

  .form-check {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 20px;
    padding-left: 4px;
  }

  .form-box { max-width: 90%!important; }
  .form-row-3 {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px; width: 100%;
  }
  .form-group { margin-bottom: 10px!important; }

  @media (max-width: 768px) {
    .form-row-3 { grid-template-columns: 1fr; }
  }

  .login-wrapper{ display: block!important; }
  .left-panel { display: none!important; } /* hide artwork on register page for full-width form */
  .right-panel {
    width: 100%!important; background: #fff; display: flex;
  }
  .form-box{ max-width: 60%!important; }
  .form-container{ padding: 20px 0!important; }

  /* Ensure Select2 expands properly */
  .select2-container { width: 100% !important; }
</style>

<style>
  /* --- allow the register page to grow and scroll --- */
  html, body { height: auto !important; min-height: 100%; overflow: auto !important; }
  .login-wrapper { height: auto !important; min-height: 100vh; }
  .right-panel { height: auto !important; min-height: 100vh; overflow: visible !important; display: block !important; width: 100% !important; }
  .form-container { height: auto !important; min-height: unset !important; overflow: visible !important; align-items: flex-start !important; }
  .form-box{ margin: 0 auto; max-width: 860px; width: 100%; }
  @media (max-width: 576px) { .form-container { padding: 24px 12px !important; } }
</style>

<style>
  /* CAPTCHA UI */
  .captcha-group .text-danger { margin-top: 6px; }

  .captcha-wrap {
    display: grid;
    grid-auto-flow: column;
    grid-auto-columns: max-content 1fr;
    align-items: center;
    gap: 14px; width: 100%;
  }
  .captcha-figure {
    position: relative; display: inline-block;
    border-radius: 10px; overflow: hidden;
    box-shadow: 0 6px 18px rgba(0,0,0,.08);
    border: 1px solid #e8e8e8; background: #fff;
  }
  .captcha-figure img { display: block; width: 180px; height: 60px; }

  .cap-refresh {
    position: absolute; right: 6px; top: 6px;
    display: grid; place-items: center;
    width: 32px; height: 32px;
    border: 0; border-radius: 50%;
    background: rgba(255,255,255,.85);
    backdrop-filter: blur(4px);
    color: #034f8f; cursor: pointer;
    transition: transform .15s ease, background .2s ease, opacity .2s ease;
  }
  .cap-refresh:hover { background: #ffffff; transform: scale(1.05); }
  .cap-refresh:active { transform: scale(.96); }
  .cap-refresh.spin i { animation: cap-spin 800ms linear infinite; }
  @keyframes cap-spin { to { transform: rotate(360deg) } }

  .captcha-input { position: relative; display: flex; align-items: center; max-width: 280px; width: 100%; } /* smaller input */
  .captcha-input i {
    position: absolute; left: 12px; color: #7a7a7a; pointer-events: none;
  }
  .captcha-input input {
    width: 100%; padding: 11px 12px 11px 40px;
    border: 1px solid #cfcfcf; border-radius: 10px;
    font-size: 15px; outline: none;
    transition: box-shadow .2s ease, border-color .2s ease, background .2s;
    background: #fff;
  }
  .captcha-input input:focus {
    border-color: #1c79c7; box-shadow: 0 0 0 3px rgba(28,121,199,.15);
  }

  @media (max-width: 576px) {
    .captcha-wrap { grid-auto-flow: row; grid-auto-columns: unset; gap: 10px; }
    .captcha-figure img { width: 100%; height: auto; }
  }

  /* Image + refresh side by side (button outside the image) */
  .captcha-figure-row {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap; /* allows neat wrap on very small widths */
  }

  /* Override the old absolute-positioned button when used outside */
  .cap-refresh.cap-outside {
    position: static;
    right: auto; top: auto;
    width: 36px; height: 36px;
    border: 1px solid #e8e8e8;
    border-radius: 8px;
    color: #034f8f;
    box-shadow: 0 2px 10px rgba(0,0,0,.06);
    background: #fff;
  }
  .cap-refresh.cap-outside:hover { background: #ffffff; transform: scale(1.05); }
  .cap-refresh.cap-outside:active { transform: scale(.96); }
  .cap-refresh.cap-outside:focus-visible { outline: 2px solid #1c79c7; outline-offset: 2px; }

    @media (max-width: 768px) {
    .form-box {
      max-width: none !important;
      width: 100% !important;
      padding-left: 16px;
      padding-right: 16px;
    }

    /* One consistent vertical rhythm on mobile */
    .form-group { margin-bottom: 14px !important; }

    /* Same gap between items in every grid on mobile */
    .form-grid,
    .address-grid,
    .form-row-3 {
      gap: 0 !important;
    }
  }
</style>

@section('form')
  <div class="logo">
    <img src="{{ asset('public/images/logo.png') }}" alt="Illustration">
  </div>
  <h2>Complete Your Profile</h2>
  <p>Fill in your personal details to finish registration.</p>

  <form method="POST" action="{{ route('register.details.store') }}" enctype="multipart/form-data" class="disable-on-submit">
    @csrf

    {{-- Row: First / Middle / Last name --}}
    <div class="form-row-3">
      <div class="form-group">
        <i class="fas fa-user"></i>
        <input type="text" name="first_name" placeholder="First Name" value="{{ old('first_name') }}" required>
        @error('first_name') <div class="text-danger">{{ $message }}</div> @enderror
      </div>

      <div class="form-group">
        <i class="fas fa-user"></i>
        <input type="text" name="middle_name" placeholder="Middle Name (optional)" value="{{ old('middle_name') }}">
        @error('middle_name') <div class="text-danger">{{ $message }}</div> @enderror
      </div>

      <div class="form-group">
        <i class="fas fa-user"></i>
        <input type="text" name="last_name" placeholder="Last Name" value="{{ old('last_name') }}" required>
        @error('last_name') <div class="text-danger">{{ $message }}</div> @enderror
      </div>
    </div>

    {{-- Address (House smaller, Street bigger) --}}
    <div class="address-grid">
      <div class="form-group">
        <i class="fas fa-home"></i>
        <input type="text" name="UserDetailsHouseNo" placeholder="House No" value="{{ old('UserDetailsHouseNo') }}" required>
        @error('UserDetailsHouseNo') <div class="text-danger">{{ $message }}</div> @enderror
      </div>
      <div class="form-group">
        <i class="fas fa-road"></i>
        <input type="text" name="UserDetailsRoadName" placeholder="Street Name" value="{{ old('UserDetailsRoadName') }}" required>
        @error('UserDetailsRoadName') <div class="text-danger">{{ $message }}</div> @enderror
      </div>
    </div>

    {{-- Country / Province / City --}}
    <div class="form-row-3">
      {{-- Country --}}
      <div class="form-group">
        <i class="fas fa-globe"></i>
        <select id="UserDetailsCountry" class="select2bs4" name="UserDetailsCountry" required>
          <option value="">Select Country</option>
          @foreach(App\Models\Country::all() as $country)
            <option value="{{ $country->id }}" {{ old('UserDetailsCountry') == $country->id ? 'selected' : '' }}>
              {{ $country->name }}
            </option>
          @endforeach
        </select>
        @error('UserDetailsCountry') <div class="text-danger">{{ $message }}</div> @enderror
      </div>

      {{-- Province (with server-side fallback selected option) --}}
      <div class="form-group">
        <i class="fas fa-map-marker-alt"></i>
        <select id="UserDetailsState" class="select2bs4" name="UserDetailsState" required>
          <option value="">Select Province</option>
          @php
            $oldStateId = old('UserDetailsState');
            $oldProvince = $oldStateId ? App\Models\Province::find($oldStateId) : null;
          @endphp
          @if($oldProvince)
            <option value="{{ $oldProvince->id }}" selected>{{ $oldProvince->name }}</option>
          @endif
        </select>
        @error('UserDetailsState') <div class="text-danger">{{ $message }}</div> @enderror
      </div>

      {{-- City (with server-side fallback selected option) --}}
      <div class="form-group">
        <i class="fas fa-city"></i>
        <select id="UserDetailsCity" class="select2bs4" name="UserDetailsCity" required>
          <option value="">Select City</option>
          @php
            $oldCityId = old('UserDetailsCity');
            $oldCity = $oldCityId ? App\Models\City::find($oldCityId) : null;
          @endphp
          @if($oldCity)
            <option value="{{ $oldCity->id }}" selected>{{ $oldCity->name }}</option>
          @endif
        </select>
        @error('UserDetailsCity') <div class="text-danger">{{ $message }}</div> @enderror
      </div>
    </div>

    {{-- Profile Picture --}}
    <div class="form-group">
      <div style="margin-bottom: 10px;">Choose Profile Picture: </div>
      <i class="fas fa-image" style="color: #fff!important; top: 68%!important;"></i>
      <input type="file" name="profile_picture" id="profile_picture" accept="image/png,image/jpeg,image/webp" title="Upload Profile Picture">
      @error('profile_picture') <div class="text-danger">{{ $message }}</div> @enderror

      <div style="margin-top:8px">
        <img id="avatarPreview" src="#" alt="Preview" style="max-width:120px; display:none; border-radius:8px;">
      </div>
    </div>

    {{-- Terms --}}
    <div class="form-check">
      <input type="checkbox" name="terms" id="terms" value="1" disabled required>
      <label for="terms">
        I agree and accept the
        <a href="#" id="showTerms">terms and conditions</a>
      </label>
      @error('terms') <div class="text-danger">{{ $message }}</div> @enderror
    </div>

    {{-- CAPTCHA --}}
    <div class="form-group captcha-group">
      <div style="margin-bottom: 10px">Verify you’re human:</div>

      <div class="captcha-wrap">
        <!-- Image + outside refresh button (side by side) -->
        <div class="captcha-figure-row">
          <div class="captcha-figure">
            <img id="captchaImage"
                 src="{{ route('captcha.svg') }}?t={{ now()->timestamp }}"
                 alt="CAPTCHA"
                 width="180" height="60"
                 referrerpolicy="no-referrer"
                 decoding="async" />
          </div>

          <button type="button"
                  id="captchaRefresh"
                  class="cap-refresh cap-outside"
                  aria-label="Refresh CAPTCHA"
                  title="Refresh CAPTCHA">
            <i class="fa-solid fa-rotate-right"></i>
          </button>
        </div>

        <!-- Smaller input on the right -->
        <div class="captcha-input">
          <i class="fa-solid fa-lock"></i>
          <input type="text"
                 name="captcha"
                 id="captcha"
                 inputmode="latin"
                 autocomplete="off"
                 maxlength="8"
                 placeholder="Type the text"
                 required />
        </div>
      </div>

      @error('captcha') <div class="text-danger">{{ $message }}</div> @enderror
    </div>

    <button type="submit" class="btn">Complete Registration</button>

    <div class="form-links mt-2">
      Already have an account? <a href="{{ route('login') }}">Login</a>
    </div>
  </form>
@endsection

@push('custom-script')
<script>
document.addEventListener("DOMContentLoaded", function () {
  // ----- Avatar preview -----
  const fileInput = document.getElementById('profile_picture');
  const preview   = document.getElementById('avatarPreview');
  if (fileInput && preview) {
    fileInput.addEventListener('change', function () {
      const [file] = fileInput.files;
      if (file) { preview.src = URL.createObjectURL(file); preview.style.display = 'block'; }
      else { preview.src = '#'; preview.style.display = 'none'; }
    });
  }

  // jQuery Select2 elements
  const $country  = $('#UserDetailsCountry');
  const $province = $('#UserDetailsState');
  const $city     = $('#UserDetailsCity');

  // Helpers
  const resetSelect2 = ($el, placeholder) => {
    $el.empty().append(new Option(placeholder, '', true, false)).trigger('change');
  };
  const fillSelect2 = ($el, items, placeholder) => {
    const hadSelected = !!$el.find('option:selected').length;
    if (!window.__hydrating || !hadSelected) {
      resetSelect2($el, placeholder);
    }
    items.forEach(item => $el.append(new Option(item.name, String(item.id), false, false)));
    $el.trigger('change.select2'); // refresh without auto-select
  };
  function fetchJSON(url) { return fetch(url).then(r => r.json()); }

  async function loadProvinces(countryId) {
    $province.prop('disabled', true); $city.prop('disabled', true);
    const data = await fetchJSON(`{{ url('get-provinces') }}/` + countryId);
    fillSelect2($province, data, 'Select Province');
    $province.prop('disabled', false);
    return data;
  }
  async function loadCities(stateId) {
    $city.prop('disabled', true);
    const data = await fetchJSON(`{{ url('get-cities') }}/` + stateId);
    fillSelect2($city, data, 'Select City');
    $city.prop('disabled', false);
    return data;
  }

  // Change handlers (blocked during hydration)
  $country.on('change', async function () {
    if (window.__hydrating) return;
    const countryId = this.value;
    resetSelect2($province, 'Select Province');
    resetSelect2($city, 'Select City');
    if (!countryId) { $province.prop('disabled', true); $city.prop('disabled', true); return; }
    await loadProvinces(countryId);
  });

  $province.on('change', async function () {
    if (window.__hydrating) return;
    const provinceId = this.value;
    resetSelect2($city, 'Select City');
    if (!provinceId) { $city.prop('disabled', true); return; }
    await loadCities(provinceId);
  });

  // ----- Hydrate old() values AFTER global Select2 init (window load) -----
  const oldCountry = @json(old('UserDetailsCountry'));
  const oldState   = @json(old('UserDetailsState'));
  const oldCityVal = @json(old('UserDetailsCity'));

  async function hydrateFromOld() {
    if (!oldCountry) return;
    window.__hydrating = true;

    // Set country visually
    $country.val(String(oldCountry)).trigger('change.select2');

    // Load & select state
    await loadProvinces(oldCountry);
    if (oldState) {
      $province.val(String(oldState)).trigger('change.select2');

      // Load & select city
      await loadCities(oldState);
      if (oldCityVal) {
        $city.val(String(oldCityVal)).trigger('change.select2');
      }
    }

    window.__hydrating = false;
  }

  // Run after window load so layout's Select2 init has executed
  $(window).on('load', function () {
    hydrateFromOld().catch(console.warn);
  });

  // ----- CAPTCHA refresh (icon + focus) -----
  const capBtn   = document.getElementById('captchaRefresh');
  const capImg   = document.getElementById('captchaImage');
  const capInput = document.getElementById('captcha');

  if (capBtn && capImg) {
    const refreshCaptcha = () => {
      capBtn.classList.add('spin'); capBtn.disabled = true;
      capImg.style.opacity = '0.65';
      if (capInput) capInput.value = '';
      const url = "{{ route('captcha.svg') }}?t=" + Date.now();
      const onLoad = () => {
        capBtn.classList.remove('spin'); capBtn.disabled = false;
        capImg.style.opacity = '1';
        if (capInput) capInput.focus();
        capImg.removeEventListener('load', onLoad);
      };
      capImg.addEventListener('load', onLoad);
      capImg.src = url;
    };
    capBtn.addEventListener('click', refreshCaptcha);
    capImg.addEventListener('keydown', (e) => {
      if (e.key.toLowerCase() === 'r') { e.preventDefault(); refreshCaptcha(); }
    });
    capImg.tabIndex = 0;
  }
});
</script>
@endpush
