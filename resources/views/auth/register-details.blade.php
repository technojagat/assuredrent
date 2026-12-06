@extends('layouts.custom-guest')
@section('title', 'Register - Step 2')
@section('wrapper-class', 'wrapper-wide')

<style type="text/css">
  .form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
  }

  .address-grid {
    display: grid;
    grid-template-columns: 2fr 3fr 2fr;
    gap: 12px;
  }

  @media (max-width: 768px) {
    .form-grid { grid-template-columns: 1fr; }
    .address-grid { grid-template-columns: 1fr; }
  }

  .form-row-3 {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    width: 100%;
  }

  @media (max-width: 768px) {
    .form-row-3 { grid-template-columns: 1fr; }
  }

  /* add/update by tanmay das 30-11-26: date of birth - icon stays centred on the input, not the help text below it */
  /* add/update by tanmay das 02-12-26: first / middle / last name + date of birth share one aligned row */
  .identity-row { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; width: 100%; align-items: start; }
  .identity-row .form-group i { top: 25px !important; }
  .identity-row .form-group input { width: 100%; min-width: 0; height: 50px; }
  .dob-group input { padding-right: 12px !important; }
  @media (max-width: 1100px) { .identity-row { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 14px; } }
  @media (max-width: 576px) { .identity-row { grid-template-columns: 1fr; } }
  .dob-help { display: block; margin-top: 4px; font-size: 12.5px; color: #475569; }
  .field-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: var(--brand-navy);
    margin-bottom: 6px;
  }

  /* Address Autocomplete Styles */
  .address-search-wrapper {
    position: relative;
    width: 100%;
    margin-bottom: 15px;
  }

  .address-search-wrapper .form-group {
    position: relative;
    margin-bottom: 0;
  }

  .address-search-icon {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
    z-index: 5;
    pointer-events: none;
  }

  /* Suggestions container */
  .address-suggestions {
    position: absolute !important;
    top: 100% !important;
    left: 0 !important;
    right: 0 !important;
    width: 100% !important;
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    max-height: 350px;
    overflow-y: auto;
    font-size: 14px;
    z-index: 10000 !important;
    margin-top: 2px;
  }

  .suggestion-item {
    padding: 12px 16px;
    cursor: pointer;
    border-bottom: 1px solid #f0f0f0;
    transition: background-color 0.2s;
  }

  .suggestion-item:hover {
    background-color: #f8f9fa;
  }

  .suggestion-item.selected {
    background-color: #e3f2fd;
  }

  .suggestion-text {
    font-weight: 600;
    margin-bottom: 4px;
    color: #2c3e50;
  }

  /* add/update by tanmay das 27-10-26: profile picture label + reference photo popup */
  .profile-pic-label {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    justify-content: space-between;
    gap: 4px 12px;
    margin-bottom: 10px;
  }
  .photo-ref-link {
    font-size: 13px;
    font-weight: 600;
    color: #00695a;
    text-decoration: underline;
    white-space: nowrap;
  }
  .photo-ref-link:hover { color: #1C2E4A; }
  .photo-ref-link:focus-visible { outline: 2px solid #00CEA8; outline-offset: 2px; border-radius: 3px; }
  /* scoped under .modal-overlay: this page's <style> is printed before the layout's, so equal-specificity rules would lose */
  .modal-overlay .photo-ref-content { max-width: 520px; }
  .modal-overlay .photo-ref-body { max-height: none; }
  .photo-ref-intro { margin: 0 0 14px 0; }
  .photo-ref-intro .ok { color: #1b8a4c; }
  .photo-ref-intro .no { color: #c62828; }
  /* height-capped so the whole popup (header, text, image, Close) fits the screen without scrolling */
  .modal-overlay .photo-ref-img { display: block; width: auto; height: auto; max-width: 100%; max-height: min(48vh, 400px); margin: 0 auto; border-radius: 8px; }

  /* add/update by tanmay das 27-10-26: heading over a group's address list */
  .suggestion-group-head {
    padding: 8px 14px;
    font-size: 12px;
    font-weight: 600;
    color: #1C2E4A;
    background: #eef6ff;
    border-bottom: 1px solid #dbe7f5;
  }

  .suggestion-description {
    font-size: 12px;
    color: #6c757d;
    margin-bottom: 4px;
  }

  .badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
  }

  .badge-success {
    background-color: #d4edda;
    color: #155724;
  }

  .badge-warning {
    background-color: #fff3cd;
    color: #856404;
  }

  .highlight {
    font-weight: 700;
    color: #007bff;
    background-color: #e7f3ff;
    padding: 2px 4px;
    border-radius: 3px;
  }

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

  .captcha-input { position: relative; display: flex; align-items: center; max-width: 280px; width: 100%; }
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

  .captcha-figure-row {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }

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
    .form-grid,
    .address-grid,
    .form-row-3 {
      gap: 0 !important;
    }
  }
</style>

@section('form')
  <div class="logo-header-box">
    <div class="brand-logo-frame">
      <img src="{{ \App\Support\Settings::logoUrl() }}" alt="AssuredRent Logo">
    </div>
    <br>
    <div class="header-badge">
      <i class="fas fa-id-card"></i>Profile Completion
    </div>
    <p class="card-sub-title">Fill in your identity and address details to finalize your verified account.</p>
  </div>

  {{-- add/update by tanmay das 16-09-26: this page never showed flash errors or a summary for its long form --}}
  @if(session('error'))
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-1"></i> {{ session('error') }}</div>
  @endif
  @if($errors->any())
    <div class="alert alert-danger" role="alert"><i class="fas fa-exclamation-circle me-1"></i> Please correct the highlighted fields below and try again.</div>
  @endif

  <form method="POST" action="{{ route('register.details.store') }}" enctype="multipart/form-data" class="disable-on-submit">
    @csrf
    {{-- add/update by tanmay das 27-10-26: the browser time zone, stored as users.registration_timezone --}}
    <input type="hidden" id="submission_tz" name="submission_tz">
    <script>(function(){try{var tz=Intl.DateTimeFormat().resolvedOptions().timeZone;if(tz)document.getElementById("submission_tz").value=tz;}catch(e){}})();</script>

    {{-- Row: First / Middle / Last name / Date of birth (tenants and landlords, must be 18+) --}}
    <div class="identity-row">
      <div>
        <label class="field-label" for="first_name">First Name</label>
        <div class="form-group">
          <i class="fas fa-user"></i>
          <input type="text" name="first_name" id="first_name" placeholder="First Name" value="{{ old('first_name') }}" required>
          @error('first_name') <div class="text-danger">{{ $message }}</div> @enderror
        </div>
      </div>

      <div>
        <label class="field-label" for="middle_name">Middle Name</label>
        <div class="form-group">
          <i class="fas fa-user"></i>
          <input type="text" name="middle_name" id="middle_name" placeholder="Optional" value="{{ old('middle_name') }}">
          @error('middle_name') <div class="text-danger">{{ $message }}</div> @enderror
        </div>
      </div>

      <div>
        <label class="field-label" for="last_name">Last Name</label>
        <div class="form-group">
          <i class="fas fa-user"></i>
          <input type="text" name="last_name" id="last_name" placeholder="Last Name" value="{{ old('last_name') }}" required>
          @error('last_name') <div class="text-danger">{{ $message }}</div> @enderror
        </div>
      </div>

      <div>
        <label class="field-label" for="date_of_birth">Date of Birth</label>
        <div class="form-group dob-group">
          <i class="fas fa-calendar-alt"></i>
          <input type="date" name="date_of_birth" id="date_of_birth" value="{{ old('date_of_birth') }}"
                 min="1900-01-01" max="{{ \App\Models\User::dateOfBirthMax() }}" required
                 data-years-back="90" data-year-search
                 aria-describedby="dobHelp" title="Date of birth - you must be at least {{ \App\Models\User::MIN_AGE }} years old">
          <small id="dobHelp" class="dob-help">Minimum age: {{ \App\Models\User::MIN_AGE }} years</small>
          @error('date_of_birth') <div class="text-danger">{{ $message }}</div> @enderror
        </div>
      </div>
    </div>

    {{-- Address Search --}}
    <div class="address-search-wrapper" id="register-address-wrapper">
      <label class="field-label" for="user_address">Enter Permanent Address</label>
      <div class="form-group" style="margin-bottom: 0;">
        <i class="fas fa-search-location" style="color: #666; top: 50%; transform: translateY(-50%);"></i>
        {{-- add/update by tanmay das 27-10-26: browser suggestions off. Edge/Chrome ignore autocomplete="off" on
             address-like fields, but an unrecognised token stops their saved-address Autofill; and their
             typed-entry history is keyed by the field name, so the visible box gets a random name each load.
             The value reaches the server as user_address through the hidden input below (synced on submit). --}}
        <input type="text"
               id="user_address"
               name="address_search_{{ \Illuminate\Support\Str::random(8) }}"
               class="form-control"
               placeholder="Search your address (e.g., 123 Main St, Toronto)"
               value="{{ old('user_address') }}"
               autocomplete="address-search-no-autofill"
               autocorrect="off"
               autocapitalize="off"
               spellcheck="false"
               data-lpignore="true"
               data-1p-ignore
               data-form-type="other"
               style="padding-left: 40px;">
        <input type="hidden" name="user_address" id="user_address_value" value="{{ old('user_address') }}">
        <i class="fas fa-map-marker-alt address-search-icon"></i>
      </div>
      <div class="address-suggestions" id="register-suggestions"></div>
      <small class="form-text text-muted">
        <i class="fas fa-info-circle"></i> Type your address and select from suggestions
      </small>
    </div>

    {{-- Address (House smaller, Street bigger) --}}
    <div class="address-grid">
      <div class="form-group">
        <i class="fas fa-home"></i>
        <input type="text" id="house_no" name="UserDetailsHouseNo" placeholder="House No" value="{{ old('UserDetailsHouseNo') }}" required>
        @error('UserDetailsHouseNo') <div class="text-danger">{{ $message }}</div> @enderror
      </div>
      <div class="form-group">
        <i class="fas fa-road"></i>
        <input type="text" id="street_name" name="UserDetailsRoadName" placeholder="Street Name" value="{{ old('UserDetailsRoadName') }}" required>
        @error('UserDetailsRoadName') <div class="text-danger">{{ $message }}</div> @enderror
      </div>

      <div class="form-group">
        <i style="top: 40%!important;" class="fas fa-globe"></i>
        <input type="text"
               id="country"
               name="UserDetailsCountry"
               class="form-control"
               placeholder="Country"
               value="{{ old('UserDetailsCountry', 'Canada') }}"
               required>
        @error('UserDetailsCountry') <div class="text-danger">{{ $message }}</div> @enderror
      </div>

    </div>

    {{-- City / Province / Country --}}
    <div class="form-row-3">

      <div class="form-group">
        <i style="top: 40%!important;" class="fas fa-map-marker-alt"></i>
        <input type="text"
               id="province"
               name="UserDetailsState"
               class="form-control"
               placeholder="Province"
               value="{{ old('UserDetailsState') }}"
               required>
        @error('UserDetailsState') <div class="text-danger">{{ $message }}</div> @enderror
      </div>

      <div class="form-group">
        <i class="fas fa-city"></i>
        <input type="text"
               id="city"
               name="UserDetailsCity"
               class="form-control"
               placeholder="City"
               value="{{ old('UserDetailsCity') }}"
               required>
        @error('UserDetailsCity') <div class="text-danger">{{ $message }}</div> @enderror
      </div>

       <div class="form-group">
            <i style="top: 40%!important;" class="fas fa-mail-bulk"></i>
            <input type="text"
               id="postal_code"
               name="UserDetailsPostalCode"
               class="form-control postal-format"
               placeholder="Postal Code (e.g., L1N 0J5)"
               value="{{ old('UserDetailsPostalCode') }}"
               required>
            @error('UserDetailsPostalCode') <div class="text-danger">{{ $message }}</div> @enderror
            <!--small class="text-muted">Format: A1A 1A1</small-->
        </div>
    </div>


    {{-- Profile Picture --}}
    <div class="form-group">
      {{-- add/update by tanmay das 27-10-26: link to a reference photo showing the accepted format --}}
      <div class="profile-pic-label">
        <span>Choose Profile Picture:</span>
        <a href="{{ asset('public/images/profile-photo-reference.jpg') }}" id="showPhotoReference" class="photo-ref-link"
           aria-haspopup="dialog" aria-controls="photoReferenceModal">
          <i class="fas fa-image" aria-hidden="true"></i> View reference photo format
        </a>
      </div>
      <i class="fas fa-image" style="color: #fff!important; top: 68%!important;"></i>
      <input type="file" name="profile_picture" id="profile_picture" accept="image/png,image/jpeg,image/webp" title="Upload Profile Picture">
      @error('profile_picture') <div class="text-danger">{{ $message }}</div> @enderror
      {{-- add/update by tanmay das 30-11-26: result of the in-browser face check on the chosen photo --}}
      <div id="faceCheckStatus" class="face-check-status" role="status" aria-live="polite" hidden></div>

      <div style="margin-top:8px">
        {{-- add/update by tanmay das 16-09-26: no src="#" - "#" resolves to this page's own URL, so the browser fetched
             /register/details as an image on every load. That second request raced /captcha.svg for the session and
             could save it back without the new CAPTCHA code, so a correctly typed CAPTCHA was rejected. --}}
        <img id="avatarPreview" alt="Selected profile picture preview" style="max-width:120px; display:none; border-radius:8px;">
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
      <div style="margin-bottom: 10px">Verify you're human:</div>

      <div class="captcha-wrap">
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

  {{-- add/update by tanmay das 27-10-26: reference photo popup (reuses the layout's terms-modal styles) --}}
  <div id="photoReferenceModal" class="modal-overlay" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="photoReferenceTitle">
    <div class="modal-content photo-ref-content" role="document">
      <div class="modal-header-top">
        <h3 id="photoReferenceTitle"><i class="fas fa-id-badge"></i> Profile Photo Reference</h3>
        <button type="button" class="modal-close" id="closePhotoReferenceX" aria-label="Close">&times;</button>
      </div>
      <div class="modal-body photo-ref-body">
        <p class="photo-ref-intro">
          Use a clear, front-facing photo like the one marked <strong class="ok">&#10004;</strong>:
          neutral expression, head straight, plain light background, and your face and shoulders fully in frame.
          Photos like the ones marked <strong class="no">&#10008;</strong> are not accepted.
        </p>
        <img src="{{ asset('public/images/profile-photo-reference.jpg') }}"
             alt="Reference profile photos: one accepted example of a front-facing person with a neutral expression and plain background, and three rejected examples with a tilted head, a wide smile and a raised chin"
             class="photo-ref-img">
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-outline" id="closePhotoReference">Close</button>
      </div>
    </div>
  </div>
@endsection

@push('custom-script')
{{-- add/update by tanmay das 02-12-26: same date picker as the dashboards, for the date of birth --}}
<link rel="stylesheet" href="{{ asset('public/admin/css/modern-datepicker.css') }}?v={{ @filemtime(public_path('admin/css/modern-datepicker.css')) }}">
<script src="{{ asset('public/admin/js/modern-datepicker.js') }}?v={{ @filemtime(public_path('admin/js/modern-datepicker.js')) }}"></script>
{{-- add/update by tanmay das 30-11-26: shared profile-picture face check --}}
<script src="{{ asset('public/js/face-check.js') }}?v={{ @filemtime(public_path('js/face-check.js')) }}"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
  const baseUrl = '{{ url("/") }}';

  // Avatar preview
  const fileInput = document.getElementById('profile_picture');
  const preview   = document.getElementById('avatarPreview');
  // add/update by tanmay das 30-11-26: the profile picture must show one face - shared check in public/js/face-check.js
  if (window.FaceCheck && fileInput) {
    FaceCheck.attach({
      input: fileInput,
      preview: preview,
      status: document.getElementById('faceCheckStatus'),
      libUrl: '{{ asset("public/vendor/face-api/face-api.js") }}',
      modelUrl: '{{ asset("public/vendor/face-api/model") }}',
      noFaceMessage: 'No face detected in this photo. Please upload a clear, front-facing photo of your face (see "View reference photo format").',
    });
  }

  // ============================================
  // REGISTER ADDRESS FINDER - DEBUG VERSION
  // ============================================
  class RegisterAddressFinder {
    constructor() {
      this.input = document.getElementById('user_address');
      this.suggestionsDiv = document.getElementById('register-suggestions');

      this.fields = {
        houseNo: 'house_no',
        street: 'street_name',
        city: 'city',
        province: 'province',
        postalCode: 'postal_code',
        country: 'country'
      };

      this.suggestions = [];
      this.selectedIndex = -1;
      this.isLoading = false;
      this.debounceTimer = null;

      if (!this.input || !this.suggestionsDiv) return;

      this.init();
    }

    init() {
      this.bindEvents();
    }

    bindEvents() {
      this.input.addEventListener('input', (e) => this.debounce(this.onInput.bind(this), 300)(e));
      this.input.addEventListener('keydown', (e) => this.onKeyDown(e));
      this.input.addEventListener('blur', () => this.onBlur());
      this.input.addEventListener('focus', () => this.onFocus());

      document.addEventListener('click', (e) => {
        if (!this.input.contains(e.target) && !this.suggestionsDiv.contains(e.target)) {
          this.hideSuggestions();
        }
      });

      // add/update by tanmay das 27-10-26: pressing a suggestion must not blur the search box. A blur starts
      // onBlur()'s 200ms hide timer, which could fire right after a group ("- 2 Addresses") had been opened
      // into its address list - the list vanished and nothing was filled.
      this.suggestionsDiv.addEventListener('mousedown', (e) => e.preventDefault());
    }

    debounce(func, wait) {
      return (e) => {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = setTimeout(() => func(e), wait);
      };
    }

    onInput(e) {
      const value = e.target.value.trim();
      if (value.length < 3) {
        this.hideSuggestions();
        return;
      }
      this.fetchSuggestions(value);
    }

    onKeyDown(e) {
      switch(e.key) {
        case 'ArrowDown': e.preventDefault(); this.selectNext(); break;
        case 'ArrowUp': e.preventDefault(); this.selectPrevious(); break;
        case 'Enter':
          e.preventDefault();
          if (this.selectedIndex >= 0) {
            this.selectSuggestion(this.suggestions[this.selectedIndex]);
          }
          break;
        case 'Escape': this.hideSuggestions(); break;
      }
    }

    onBlur() {
      // add/update by tanmay das 27-10-26: a group's address list stays open when the box loses focus
      // (e.g. clicking into the browser's DevTools); clicking outside it on the page or Escape still closes it.
      if (this.groupLabel) return;
      setTimeout(() => {
        if (!document.activeElement || !this.suggestionsDiv.contains(document.activeElement)) {
          this.hideSuggestions();
        }
      }, 200);
    }

    onFocus() {
      if (this.input.value.length >= 3 && this.suggestions.length > 0) {
        this.showSuggestions();
      }
    }

    async fetchSuggestions(searchTerm) {
      if (this.isLoading) return;
      this.isLoading = true;
      this.groupLabel = ''; // a new search is no longer inside a group
      this.showLoading();

      try {
        console.log('Fetching suggestions for:', searchTerm);
        const response = await fetch(`${baseUrl}/api/address/find?search=${encodeURIComponent(searchTerm)}`);
        const data = await response.json();

        console.log('Suggestions response:', data);

        if (data.success && data.data && data.data.length > 0) {
          this.suggestions = data.data;
          this.renderSuggestions();
        } else {
          this.suggestions = [];
          this.showNoResults();
        }
      } catch (error) {
        console.error('Error:', error);
        this.suggestions = [];
        this.showError();
      } finally {
        this.isLoading = false;
      }
    }

    showLoading() {
      this.suggestionsDiv.innerHTML = '<div class="suggestion-item" style="text-align: center;"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</div>';
      this.showSuggestions();
    }

    showNoResults() {
      this.suggestionsDiv.innerHTML = '<div class="suggestion-item" style="text-align: center;">No addresses found</div>';
      this.showSuggestions();
    }

    showError() {
      this.suggestionsDiv.innerHTML = '<div class="suggestion-item" style="text-align: center; color: #dc3545;">Error loading suggestions</div>';
      this.showSuggestions();
    }

    renderSuggestions() {
      if (this.suggestions.length === 0) {
        this.hideSuggestions();
        return;
      }

      let html = '';
      this.suggestions.forEach((suggestion, index) => {
        const isSelected = index === this.selectedIndex;
        const isRetrievable = suggestion.Next === 'Retrieve' || (suggestion.Id && suggestion.Id.includes('|A|'));

        html += `
          <div class="suggestion-item ${isSelected ? 'selected' : ''}"
               data-index="${index}"
               data-id="${suggestion.Id || ''}"
               data-text="${suggestion.Text || ''}"
               data-description="${suggestion.Description || ''}"
               style="${isSelected ? 'background-color: #e3f2fd;' : ''}">
            <div class="suggestion-text">${suggestion.Text || ''}</div>
            <div class="suggestion-description">${suggestion.Description || ''}</div>
            <div style="margin-top: 4px;">
              <span class="badge ${isRetrievable ? 'badge-success' : 'badge-warning'}">
                ${isRetrievable ? '✓ Select' : '🔍 Select for addresses'}
              </span>
            </div>
          </div>
        `;
      });

      this.suggestionsDiv.innerHTML = html;
      // add/update by tanmay das 27-10-26: heading over a group's address list (see openGroup())
      if (this.groupLabel) {
        const head = document.createElement('div');
        head.className = 'suggestion-group-head';
        head.textContent = `Select your exact address at ${this.groupLabel} (${this.suggestions.length})`;
        this.suggestionsDiv.prepend(head);
      }
      this.showSuggestions();

      this.suggestionsDiv.querySelectorAll('.suggestion-item').forEach(item => {
        item.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          const index = parseInt(item.getAttribute('data-index'));
          this.selectSuggestion(this.suggestions[index]);
        });
      });
    }

    selectNext() {
      if (this.suggestions.length === 0) return;
      this.selectedIndex = Math.min(this.selectedIndex + 1, this.suggestions.length - 1);
      this.renderSuggestions();
    }

    selectPrevious() {
      if (this.suggestions.length === 0) return;
      this.selectedIndex = Math.max(this.selectedIndex - 1, 0);
      this.renderSuggestions();
    }

    async selectSuggestion(suggestion) {
      if (!suggestion) return;

      console.log('==================================');
      console.log('SELECTED SUGGESTION:', suggestion);
      console.log('==================================');

      this.input.value = suggestion.Text || '';
      this.hideSuggestions();

      if (suggestion.Id && (suggestion.Id.includes('|A|') || suggestion.Next === 'Retrieve')) {
        this.groupLabel = ''; // an exact address was picked - leave group mode
        // Clear existing fields first
        this.clearAddressFields();
        console.log('This is a retrievable address, calling retrieveAddress...');
        await this.retrieveAddress(suggestion.Id);
      } else {
        // add/update by tanmay das 27-10-26: a "Next: Find" row is a street or building ("Calgary AB T2A -
        // 177 Addresses"), not an address. Parsing it filled house "36", street "St NE" and city
        // "Calgary AB T2A - 177 Addresses". Like the landlord property form, drill down instead - here via
        // Canada Post's LastId, which lists the real addresses inside that group - and let the user pick one.
        await this.openGroup(suggestion);
      }
    }

    // add/update by tanmay das 27-10-26: fill what a group row already tells us, so the fields aren't left
    // empty while the user picks the exact address. A building group carries a full postal code
    // ("567 Appleby Dr" / "Saskatoon SK S7M 4B7 - 2 Addresses") and its text starts with the house number;
    // a street group only has the 3-character area ("36 St NE" / "Calgary AB T2A - 177 Addresses"), and its
    // leading number is part of the street name, so only street / city / province are filled for it.
    prefillFromGroup(suggestion) {
      const provinces = { AB: 'Alberta', BC: 'British Columbia', MB: 'Manitoba', NB: 'New Brunswick',
        NL: 'Newfoundland and Labrador', NS: 'Nova Scotia', NT: 'Northwest Territories', NU: 'Nunavut',
        ON: 'Ontario', PE: 'Prince Edward Island', QC: 'Quebec', SK: 'Saskatchewan', YT: 'Yukon' };
      const desc = (suggestion.Description || '').replace(/\s*-\s*\d+\s+Addresses?\s*$/i, '').trim();
      const m = desc.match(/^(.*?)\s+([A-Z]{2})(?:\s+([A-Z]\d[A-Z])(?:\s?(\d[A-Z]\d))?)?$/);
      if (!m) return;

      const text = (suggestion.Text || '').trim().replace(/\s+/g, ' ');
      const isBuilding = !!m[4];
      const set = (key, value) => { const el = document.getElementById(this.fields[key]); if (el) el.value = value; };

      this.clearAddressFields();
      set('city', m[1]);
      set('province', provinces[m[2]] || m[2]);
      set('country', 'Canada');
      if (isBuilding) {
        set('postalCode', `${m[3]} ${m[4]}`);
        const hs = text.match(/^(\S+)\s+(.+)$/);
        if (hs) { set('houseNo', hs[1]); set('street', hs[2]); } else { set('street', text); }
      } else {
        set('street', text);
      }
    }

    // add/update by tanmay das 27-10-26: list the addresses inside a "Next: Find" group
    async openGroup(suggestion) {
      console.log('Opening address group:', suggestion.Text, '-', suggestion.Description);
      this.prefillFromGroup(suggestion);
      this.groupLabel = suggestion.Text || ''; // set before the fetch so a blur meanwhile can't close the list
      this.isLoading = true;
      this.showLoading();
      try {
        const url = `${baseUrl}/api/address/find?search=${encodeURIComponent(suggestion.Text || '')}`
                  + `&last_id=${encodeURIComponent(suggestion.Id || '')}&max=50`;
        const response = await fetch(url);
        const data = await response.json();
        const items = (data.success && Array.isArray(data.data)) ? data.data : [];

        const addresses = items.filter(s => s.Next === 'Retrieve' || (s.Id && s.Id.includes('|A|')));
        if (addresses.length === 1 && items.length === 1) {
          // Only one address in the group - nothing to choose, fill it straight away
          await this.selectSuggestion(addresses[0]);
        } else if (items.length > 0) {
          this.suggestions = items;
          this.selectedIndex = -1;
          this.renderSuggestions();
          this.input.focus();
        } else {
          this.suggestions = [];
          this.showNoResults();
        }
      } catch (error) {
        console.error('Error opening address group:', error);
        this.suggestions = [];
        this.showError();
      } finally {
        this.isLoading = false;
      }
    }

    clearAddressFields() {
      document.getElementById(this.fields.houseNo).value = '';
      document.getElementById(this.fields.street).value = '';
      document.getElementById(this.fields.city).value = '';
      document.getElementById(this.fields.province).value = '';
      document.getElementById(this.fields.postalCode).value = '';
      document.getElementById(this.fields.country).value = 'Canada';

      console.log('Cleared all address fields');
    }

    async retrieveAddress(id) {
      try {
        console.log('RETRIEVING address with ID:', id);
        const response = await fetch(`${baseUrl}/api/address/retrieve?id=${encodeURIComponent(id)}`);
        const data = await response.json();

        console.log('RETRIEVE RESPONSE (FULL):', data);

        if (data.success && data.data) {
          console.log('Retrieve successful, calling fillFormFields with:', data.data);
          this.fillFormFields(data.data);
        } else {
          console.log('Retrieve failed, falling back to parseFromId');
          this.parseFromId(id);
        }
      } catch (error) {
        console.error('Retrieve error:', error);
        this.parseFromId(id);
      }
    }

fillFormFields(address) {
  console.log('==================================');
  console.log('FILL FORM FIELDS CALLED WITH:');
  console.log(JSON.stringify(address, null, 2));
  console.log('==================================');

  // Get all input elements
  const houseNoInput = document.getElementById(this.fields.houseNo);
  const streetInput = document.getElementById(this.fields.street);
  const cityInput = document.getElementById(this.fields.city);
  const provinceInput = document.getElementById(this.fields.province);
  const postalInput = document.getElementById(this.fields.postalCode);
  const countryInput = document.getElementById(this.fields.country);

  // ============================================
  // 1. HANDLE STREET ADDRESS (HOUSE NO + STREET NAME)
  // ============================================

  // IMPORTANT: Use line1 first as it has the correct format!
  let fullAddress = '';

  if (address.line1) {
    fullAddress = address.line1;
    console.log('Using line1:', fullAddress);
  } else if (address.Line1) {
    fullAddress = address.Line1;
    console.log('Using Line1:', fullAddress);
  } else if (address.street) {
    fullAddress = address.street;
    console.log('Using street (fallback):', fullAddress);
  } else if (address.Line) {
    fullAddress = address.Line;
    console.log('Using Line:', fullAddress);
  }

  console.log('Selected fullAddress:', fullAddress);

  if (fullAddress && houseNoInput && streetInput) {
    // CLEAN the address first
    fullAddress = fullAddress.trim().replace(/\s+/g, ' ');
    console.log('Cleaned address:', fullAddress);

    // Find the FIRST space in the address
    const firstSpaceIndex = fullAddress.indexOf(' ');
    console.log('First space at index:', firstSpaceIndex);

    if (firstSpaceIndex > 0) {
      // Everything BEFORE first space = house number
      const houseNo = fullAddress.substring(0, firstSpaceIndex).trim();

      // Everything AFTER first space = street name
      const streetName = fullAddress.substring(firstSpaceIndex + 1).trim();

      console.log('PARSED - House Number:', houseNo);
      console.log('PARSED - Street Name:', streetName);

      // Set the values
      houseNoInput.value = houseNo;
      streetInput.value = streetName;

      console.log('Set house_no to:', houseNoInput.value);
      console.log('Set street_name to:', streetInput.value);
    } else {
      // If no space found, put everything in street name
      console.log('No space found, using full address as street name');
      streetInput.value = fullAddress;
    }
  }

  // Use the already-parsed fields from the API if available (as fallback)
  if (!houseNoInput.value && address.building_number) {
    houseNoInput.value = address.building_number;
    console.log('Set house_no from building_number:', address.building_number);
  }

  if (!streetInput.value && address.street_name) {
    streetInput.value = address.street_name;
    console.log('Set street_name from street_name:', address.street_name);
  }

  // ============================================
  // 2. HANDLE CITY
  // ============================================
  if (cityInput) {
    if (address.city) {
      cityInput.value = address.city;
      console.log('Set city from city:', address.city);
    } else if (address.City) {
      cityInput.value = address.City;
      console.log('Set city from City:', address.City);
    }
  }

  // ============================================
  // 3. HANDLE PROVINCE
  // ============================================
  if (provinceInput) {
    if (address.province) {
      provinceInput.value = address.province;
      console.log('Set province from province:', address.province);
    } else if (address.Province) {
      provinceInput.value = address.Province;
      console.log('Set province from Province:', address.Province);
    } else if (address.province_code) {
      provinceInput.value = address.province_code;
      console.log('Set province from province_code:', address.province_code);
    }
  }

  // ============================================
  // 4. HANDLE POSTAL CODE
  // ============================================
  if (postalInput) {
    let postalCode = '';

    if (address.postal_code) {
      postalCode = address.postal_code;
      console.log('Found postal_code:', postalCode);
    } else if (address.PostalCode) {
      postalCode = address.PostalCode;
      console.log('Found PostalCode:', postalCode);
    }

    if (postalCode) {
      // Format postal code
      postalCode = postalCode.toUpperCase().replace(/[^A-Z0-9]/g, '');
      if (postalCode.length === 6) {
        postalCode = postalCode.substr(0, 3) + ' ' + postalCode.substr(3, 3);
      }
      postalInput.value = postalCode;
      console.log('Formatted postal code:', postalCode);
    }
  }

  // ============================================
  // 5. HANDLE COUNTRY
  // ============================================
  if (countryInput) {
    if (address.country) {
      countryInput.value = address.country;
      console.log('Set country from country:', address.country);
    } else if (address.Country) {
      countryInput.value = address.Country;
      console.log('Set country from Country:', address.Country);
    } else {
      countryInput.value = 'Canada';
      console.log('Set country to default: Canada');
    }
  }

  console.log('==================================');
  console.log('FINAL FIELD VALUES:');
  console.log('house_no:', houseNoInput.value);
  console.log('street_name:', streetInput.value);
  console.log('city:', cityInput.value);
  console.log('province:', provinceInput.value);
  console.log('postal_code:', postalInput.value);
  console.log('country:', countryInput.value);
  console.log('==================================');
}

    // Parse from Text and Description for non-retrievable addresses
    parseFromTextAndDescription(suggestion) {
      console.log('==================================');
      console.log('PARSE FROM TEXT AND DESCRIPTION:');
      console.log('Text:', suggestion.Text);
      console.log('Description:', suggestion.Description);
      console.log('==================================');

      const houseNoInput = document.getElementById(this.fields.houseNo);
      const streetInput = document.getElementById(this.fields.street);
      const cityInput = document.getElementById(this.fields.city);
      const provinceInput = document.getElementById(this.fields.province);
      const postalInput = document.getElementById(this.fields.postalCode);
      const countryInput = document.getElementById(this.fields.country);

      // ============================================
      // Parse from Text (usually contains street address)
      // ============================================
      if (suggestion.Text && houseNoInput && streetInput) {
        const addressText = suggestion.Text.trim().replace(/\s+/g, ' ');
        console.log('Address text to parse:', addressText);

        const firstSpaceIndex = addressText.indexOf(' ');
        console.log('First space at index:', firstSpaceIndex);

        if (firstSpaceIndex > 0) {
          const houseNo = addressText.substring(0, firstSpaceIndex).trim();
          const streetName = addressText.substring(firstSpaceIndex + 1).trim();

          console.log('Parsed - House:', houseNo);
          console.log('Parsed - Street:', streetName);

          houseNoInput.value = houseNo;
          streetInput.value = streetName;
        } else {
          console.log('No space found, using full text as street name');
          streetInput.value = addressText;
        }
      }

      // ============================================
      // Parse from Description (usually contains city, province)
      // ============================================
      if (suggestion.Description) {
        const parts = suggestion.Description.split(',').map(part => part.trim());
        console.log('Description parts:', parts);

        // City is usually the first part
        if (cityInput && parts.length >= 1) {
          cityInput.value = parts[0];
          console.log('Set city from description part 1:', parts[0]);
        }

        // Province is usually the second part
        if (provinceInput && parts.length >= 2) {
          let province = parts[1];
          console.log('Raw province from description:', province);

          // Extract just the province code (usually 2 letters)
          const provinceMatch = province.match(/([A-Z]{2})/);
          if (provinceMatch) {
            provinceInput.value = provinceMatch[1];
            console.log('Set province from match:', provinceMatch[1]);
          } else {
            provinceInput.value = province;
            console.log('Set province as-is:', province);
          }
        }

        // Postal code might be in the third part
        if (postalInput && parts.length >= 3) {
          const postalMatch = parts[2].match(/([A-Z0-9]{3}\s?[A-Z0-9]{3})/);
          if (postalMatch) {
            postalInput.value = postalMatch[1];
            console.log('Set postal from description part 3:', postalMatch[1]);
          }
        }
      }

      // Set country to Canada by default
      if (countryInput) {
        countryInput.value = 'Canada';
        console.log('Set country to Canada');
      }

      console.log('Final values from parse:');
      console.log('house_no:', houseNoInput.value);
      console.log('street_name:', streetInput.value);
      console.log('city:', cityInput.value);
      console.log('province:', provinceInput.value);
      console.log('postal_code:', postalInput.value);
      console.log('==================================');
    }

    parseFromId(id) {
      try {
        console.log('==================================');
        console.log('PARSE FROM ID:', id);
        console.log('==================================');

        const houseNoInput = document.getElementById(this.fields.houseNo);
        const streetInput = document.getElementById(this.fields.street);
        const cityInput = document.getElementById(this.fields.city);
        const provinceInput = document.getElementById(this.fields.province);
        const postalInput = document.getElementById(this.fields.postalCode);
        const countryInput = document.getElementById(this.fields.country);

        // Canada Post address IDs format: "ENG|ON|TORONTO|123 MAIN ST|..."
        const parts = id.split('|');
        console.log('ID parts:', parts);

        if (parts.length >= 4) {
          // ============================================
          // Parse street address (usually in parts[3])
          // ============================================
          const streetAddress = parts[3]?.replace(/[-_]/g, ' ') || '';
          console.log('Street address from ID part 3:', streetAddress);

          if (streetAddress && houseNoInput && streetInput) {
            const firstSpaceIndex = streetAddress.indexOf(' ');
            console.log('First space in street address:', firstSpaceIndex);

            if (firstSpaceIndex > 0) {
              const houseNo = streetAddress.substring(0, firstSpaceIndex).trim();
              const streetName = streetAddress.substring(firstSpaceIndex + 1).trim();

              console.log('Parsed from ID - House:', houseNo);
              console.log('Parsed from ID - Street:', streetName);

              houseNoInput.value = houseNo;
              streetInput.value = streetName;
            } else {
              console.log('No space found, using full street address');
              streetInput.value = streetAddress;
            }
          }

          // ============================================
          // Parse city (usually in parts[2])
          // ============================================
          if (cityInput && parts[2]) {
            cityInput.value = parts[2].replace(/[-_]/g, ' ');
            console.log('City from ID part 2:', cityInput.value);
          }

          // ============================================
          // Parse province (usually in parts[1])
          // ============================================
          if (provinceInput && parts[1]) {
            provinceInput.value = parts[1];
            console.log('Province from ID part 1:', provinceInput.value);
          }

          // ============================================
          // Look for postal code in later parts
          // ============================================
          for (let i = 4; i < parts.length; i++) {
            console.log(`Checking part ${i} for postal code:`, parts[i]);
            if (parts[i] && parts[i].match(/[A-Z0-9]{3}\s?[A-Z0-9]{3}/)) {
              if (postalInput) {
                let pc = parts[i].toUpperCase();
                if (!pc.includes(' ') && pc.length === 6) {
                  pc = pc.substr(0, 3) + ' ' + pc.substr(3, 3);
                }
                postalInput.value = pc;
                console.log('Postal code from ID part', i, ':', pc);
              }
              break;
            }
          }
        }

        // Set country
        if (countryInput) {
          countryInput.value = 'Canada';
          console.log('Country set to Canada');
        }

        console.log('Final values from ID parse:');
        console.log('house_no:', houseNoInput.value);
        console.log('street_name:', streetInput.value);
        console.log('city:', cityInput.value);
        console.log('province:', provinceInput.value);
        console.log('postal_code:', postalInput.value);
        console.log('==================================');

      } catch (e) {
        console.error('Error parsing from ID:', e);
      }
    }

    showSuggestions() {
      this.suggestionsDiv.style.display = 'block';
    }

    hideSuggestions() {
      this.suggestionsDiv.style.display = 'none';
      this.selectedIndex = -1;
    }
  }

  // Initialize Register Address Finder
  new RegisterAddressFinder();

  // Postal code formatting
  const postalInput = document.getElementById('postal_code');
  if (postalInput) {
    postalInput.addEventListener('input', function(e) {
      let v = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
      if (v.length > 3) {
        v = v.slice(0, 3) + ' ' + v.slice(3, 6);
      }
      e.target.value = v.slice(0, 7);
    });
  }

  // add/update by tanmay das 27-10-26: the visible address box has a random name (no browser history),
  // so copy its value into the hidden user_address field the server reads
  const addrVisible = document.getElementById('user_address');
  const addrHidden  = document.getElementById('user_address_value');
  if (addrVisible && addrHidden) {
    const syncAddr = () => { addrHidden.value = addrVisible.value; };
    addrVisible.addEventListener('input', syncAddr);
    addrVisible.addEventListener('change', syncAddr);
    // window + capture phase: runs before every other submit handler (the layout's terms check stops the event
    // at document level), and also covers values the address finder set in code without an input event
    window.addEventListener('submit', (e) => { if (e.target === addrVisible.form) syncAddr(); }, true);
  }

  // add/update by tanmay das 27-10-26: reference photo popup
  const refLink  = document.getElementById('showPhotoReference');
  const refModal = document.getElementById('photoReferenceModal');
  if (refLink && refModal) {
    // The form card has backdrop-filter, which makes it the containing block for position:fixed children -
    // inside it the overlay was sized to the card, not the screen. Move it to <body>, like the terms modal.
    document.body.appendChild(refModal);
    const refClose = document.getElementById('closePhotoReference');
    const openRef = (e) => {
      e.preventDefault();
      refModal.classList.add('active');
      refModal.setAttribute('aria-hidden', 'false');
      refClose.focus();
    };
    const closeRef = () => {
      refModal.classList.remove('active');
      refModal.setAttribute('aria-hidden', 'true');
      refLink.focus();
    };
    refLink.addEventListener('click', openRef);
    refClose.addEventListener('click', closeRef);
    document.getElementById('closePhotoReferenceX').addEventListener('click', closeRef);
    refModal.addEventListener('click', (e) => { if (e.target === refModal) closeRef(); });
    document.addEventListener('keydown', (e) => {
      if (!refModal.classList.contains('active')) return;
      if (e.key === 'Escape') { closeRef(); return; }
      if (e.key === 'Tab') { // keep focus inside the popup
        const focusables = [...refModal.querySelectorAll('button')];
        const first = focusables[0], last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
  }

  // CAPTCHA refresh
  const capBtn = document.getElementById('captchaRefresh');
  const capImg = document.getElementById('captchaImage');
  const capInput = document.getElementById('captcha');

  if (capBtn && capImg) {
    const refreshCaptcha = () => {
      capBtn.classList.add('spin');
      capBtn.disabled = true;
      capImg.style.opacity = '0.65';
      if (capInput) capInput.value = '';
      const url = "{{ route('captcha.svg') }}?t=" + Date.now();
      const onLoad = () => {
        capBtn.classList.remove('spin');
        capBtn.disabled = false;
        capImg.style.opacity = '1';
        if (capInput) capInput.focus();
        capImg.removeEventListener('load', onLoad);
      };
      capImg.addEventListener('load', onLoad);
      capImg.src = url;
    };
    capBtn.addEventListener('click', refreshCaptcha);
  }
});
</script>
@endpush
