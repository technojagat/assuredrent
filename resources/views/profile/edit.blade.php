@extends('layouts.admin')

@section('title', 'Edit Profile')

@push('styles')
<style>
  /* Address Search Wrapper */
  .address-search-wrapper {
    position: relative !important;
    width: 100%;
    margin-bottom: 10px;
  }
  
  #user_address {
    padding-right: 35px;
  }
  
  .address-search-icon {
    position: absolute;
    right: 10px;
    top: 38px;
    color: #6c757d;
    z-index: 1;
    pointer-events: none;
  }
  
  /* Suggestions container */
  .profile-address-suggestions {
    position: absolute !important;
    top: 100% !important;
    left: 0 !important;
    right: 0 !important;
    width: 100% !important;
    background: white !important;
    border: 1px solid #ddd !important;
    border-radius: 4px !important;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15) !important;
    max-height: 250px !important;
    overflow-y: auto !important;
    z-index: 99999 !important;
    margin-top: 2px !important;
    display: none;
  }
  
  .profile-address-suggestions .suggestion-item {
    padding: 12px 15px !important;
    cursor: pointer !important;
    border-bottom: 1px solid #eee !important;
    transition: background-color 0.2s !important;
  }
  
  .profile-address-suggestions .suggestion-item:hover {
    background-color: #f8f9fa !important;
  }
  
  .profile-address-suggestions .suggestion-item.selected {
    background-color: #e3f2fd !important;
  }
  
  .profile-address-suggestions .suggestion-text {
    font-weight: 600 !important;
    margin-bottom: 4px !important;
    color: #2c3e50 !important;
  }
  
  .profile-address-suggestions .suggestion-description {
    font-size: 12px !important;
    color: #6c757d !important;
    margin-bottom: 4px !important;
  }
  
  .profile-address-suggestions .badge-success {
    background-color: #d4edda !important;
    color: #155724 !important;
    padding: 2px 8px !important;
    border-radius: 3px !important;
    font-size: 11px !important;
  }
  
  .profile-address-suggestions .badge-warning {
    background-color: #fff3cd !important;
    color: #856404 !important;
    padding: 2px 8px !important;
    border-radius: 3px !important;
    font-size: 11px !important;
  }
  
  .profile-address-suggestions .highlight {
    font-weight: 700 !important;
    color: #007bff !important;
    background-color: #e7f3ff !important;
    padding: 2px 4px !important;
    border-radius: 3px !important;
  }
  
  /* Make country/province/city fields readonly style */
  #country, #province, #city, #postal_code {
    background-color: #f8f9fa;
    cursor: default;
  }
</style>
@endpush

@section('content')
<div class="container-fluid">
  <div class="row justify-content-center">
    <div class="col-md-10">
      @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger">
          <ul class="mb-0">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
          <h4 class="mb-0">
            <i class="fas fa-user-edit mr-2"></i> Edit <span style="text-transform: capitalize;">{{auth()->user()->role}}</span> Profile 

            @if(auth()->user()->role == 'landlord')
            <span class="badge badge-dark mr-2" style="font-size: 0.9rem;">
            <i class="fas fa-hashtag"></i>{{ auth()->user()->landlord_id }}</span>
            @endif
            @if(auth()->user()->role == 'tenant')
            <span class="badge badge-dark mr-2" style="font-size: 0.9rem;">
            <i class="fas fa-hashtag"></i>{{ auth()->user()->tenant_id }}</span>
            @endif
          </h4>
        </div>

        <div class="card-body">
          @if(\App\Support\AdminAccess::isPanelUser(auth()->user()))
          <!-- Tab Nav -->
          <ul class="nav nav-tabs mb-3" id="profileTabs" role="tablist">
            <li class="nav-item">
              <a class="nav-link active" id="info-tab" data-toggle="tab" href="#info" role="tab">
                <i class="fas fa-user mr-1"></i> Profile Info
              </a>
            </li>
            <li class="nav-item">
              <a class="nav-link" id="password-tab" data-toggle="tab" href="#password" role="tab">
                <i class="fas fa-key mr-1"></i> Change Password
              </a>
            </li>
          </ul>
          @endif

          <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <div class="tab-content" id="profileTabsContent">

              <!-- Profile Info Tab -->
              <div class="tab-pane fade show active" id="info" role="tabpanel">

                {{-- add/update by tanmay das 14-10-26: name + email locked after KYC approval --}}
                @if(!empty($identityLocked))
                  <div class="alert alert-info py-2">
                    <i class="fas fa-lock mr-1" aria-hidden="true"></i>
                    {{-- add/update by tanmay das 28-10-26: wording follows why it is locked --}}
                    @if(($identityLockReason ?? null) === 'profile')
                      Your profile has been approved by AssuredRent, so your name and login email can no longer be changed.
                    @else
                      Your identity has been verified (KYC approved), so your name and email can no longer be changed.
                    @endif
                    Please contact support if any of them is wrong.
                  </div>
                @endif

                {{-- Name parts --}}
                <div class="form-row">
                  <div class="form-group col-md-4">
                    <label>First Name <span class="text-danger">*</span></label>
                    <input type="text" name="first_name" value="{{ old('first_name', $user->first_name) }}" class="form-control" required {{ !empty($identityLocked) ? 'disabled' : '' }}>
                  </div>
                  <div class="form-group col-md-4">
                    <label>Middle Name</label>
                    <input type="text" name="middle_name" value="{{ old('middle_name', $user->middle_name) }}" class="form-control" {{ !empty($identityLocked) ? 'disabled' : '' }}>
                  </div>
                  <div class="form-group col-md-4">
                    <label>Last Name <span class="text-danger">*</span></label>
                    <input type="text" name="last_name" value="{{ old('last_name', $user->last_name) }}" class="form-control" required {{ !empty($identityLocked) ? 'disabled' : '' }}>
                  </div>
                </div>

                <div class="form-row">
                  <div class="form-group {{ !empty($showDob) ? 'col-md-4' : 'col-md-6' }}">
                    <label>Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required {{ !empty($identityLocked) ? 'disabled' : '' }}>
                  </div>

                  {{-- add/update by tanmay das 30-11-26: date of birth (tenant / landlord) --}}
                  @if(!empty($showDob))
                    <div class="form-group col-md-4">
                      <label for="date_of_birth">Date of Birth @if($dobEditable)<span class="text-danger">*</span>@endif</label>
                      <input type="date" name="date_of_birth" id="date_of_birth"
                             value="{{ old('date_of_birth', optional($user->date_of_birth)->format('Y-m-d')) }}"
                             class="form-control @error('date_of_birth') is-invalid @enderror"
                             min="1900-01-01" max="{{ \App\Models\User::dateOfBirthMax() }}"
                             {{ $dobEditable ? 'required' : 'disabled' }}>
                      <small class="form-text text-muted">{{ $dobEditable ? 'You must be at least '.\App\Models\User::MIN_AGE.' years old.' : 'Locked with your name after approval.' }}</small>
                      @error('date_of_birth') <small class="text-danger d-block">{{ $message }}</small> @enderror
                    </div>
                  @endif

                  <div class="form-group {{ !empty($showDob) ? 'col-md-4' : 'col-md-6' }}">
                    <label>Mobile <small class="text-muted">(format: 000-000-0000)</small> <span class="text-danger">*</span></label>
                    <input
                      type="text"
                      name="mobile"
                      id="mobile"
                      value="{{ old('mobile', $user->mobile) }}"
                      class="form-control"
                      maxlength="12"
                      pattern="\d{3}-\d{3}-\d{4}"
                      title="Use format 416-320-0243"
                      required
                    >
                  </div>
                </div>

                {{-- Address Search --}}
                <div class="form-row">
                  <div class="form-group col-md-12">
                    <div class="address-search-wrapper" id="profile-address-wrapper">
                      <label for="user_address">
                        <i class="fas fa-search-location mr-1"></i> Search Your Address
                      </label>
                      <input type="text" 
                             id="user_address" 
                             name="user_address" 
                             class="form-control"
                             placeholder="Start typing your address (e.g., 123 Main St, Toronto)"
                             value="{{ old('user_address', $user->user_address) }}"
                             autocomplete="off"
                             style="padding-right: 35px;">
                      <i class="fas fa-map-marker-alt address-search-icon"></i>
                      <div class="profile-address-suggestions" id="profile-suggestions"></div>
                    </div>
                    <small class="form-text text-muted">
                      <i class="fas fa-info-circle"></i> Type at least 3 characters to see suggestions
                    </small>
                  </div>
                </div>

                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label>House No</label>
                    <input type="text" id="house_no" name="house_no" value="{{ old('house_no', $user->house_no) }}" class="form-control" placeholder="123">
                  </div>

                  <div class="form-group col-md-6">
                    <label>Street Name</label>
                    <input type="text" id="street_name" name="street_name" value="{{ old('street_name', $user->street_name) }}" class="form-control" placeholder="Main St">
                  </div>
                </div>

                {{-- Location --}}
                <div class="form-row">
                  <div class="form-group col-md-3">
                    <label for="country">Country <span class="text-danger">*</span></label>
                    <input type="text" 
                           id="country" 
                           name="country" 
                           class="form-control"
                           value="{{ old('country', $user->country) }}" 
                           placeholder="Canada"
                           required>
                  </div>

                  <div class="form-group col-md-3">
                    <label for="province">Province <span class="text-danger">*</span></label>
                    <input type="text" 
                           id="province" 
                           name="province" 
                           class="form-control"
                           value="{{ old('province', $user->province) }}" 
                           placeholder="Ontario"
                           required>
                  </div>

                  <div class="form-group col-md-3">
                    <label for="city">City <span class="text-danger">*</span></label>
                    <input type="text" 
                           id="city" 
                           name="city" 
                           class="form-control"
                           value="{{ old('city', $user->city) }}" 
                           placeholder="Toronto"
                           required>
                  </div>

                  {{-- NEW Postal Code Field --}}
                  <div class="form-group col-md-3">
                    <label for="postal_code">Postal Code <span class="text-danger">*</span></label>
                    <input type="text" 
                           id="postal_code" 
                           name="postal_code" 
                           class="form-control postal-format"
                           value="{{ old('postal_code', $user->postal_code) }}" 
                           placeholder="L1N 0J5"
                           required>
                    <small class="text-muted">Format: A1A 1A1</small>
                  </div>
                </div>

                {{-- Profile Picture --}}
                <div class="form-row">
                  <div class="form-group col-md-3 d-flex align-items-end">
                    <div>
                      <img id="avatarPreview" 
                           src="{{ $user->avatar_url ?? '' }}" 
                           alt="Profile picture preview" 
                           style="max-width:120px;border-radius:8px;{{ $user->avatar_url ? '' : 'display:none;' }}">
                    </div>
                  </div>

                  <div class="form-group col-md-6">
                    <label for="profile_picture">Profile Picture</label>
                    <input type="file" name="profile_picture" id="profile_picture" class="form-control-file" accept="image/png,image/jpeg,image/webp">
                    <small class="form-text text-muted">Max 2 MB. JPG, PNG, or WEBP. The photo must clearly show your face.</small>
                    @error('profile_picture') <small class="text-danger">{{ $message }}</small> @enderror
                    {{-- add/update by tanmay das 30-11-26: result of the in-browser face check on the chosen photo --}}
                    <div id="faceCheckStatus" class="face-check-status" role="status" aria-live="polite" hidden></div>
                  </div>
                </div>

              </div>

              @if(\App\Support\AdminAccess::isPanelUser(auth()->user()))
              <!-- Password Tab -->
              <div class="tab-pane fade" id="password" role="tabpanel">
                <div class="form-group col-md-6 pl-0">
                  <label for="current_password">Current Password</label>
                  <input type="password" name="current_password" class="form-control">
                  @error('current_password') <small class="text-danger">{{ $message }}</small> @enderror
                </div>

                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label for="new_password">New Password</label>
                    <input type="password" name="new_password" class="form-control">
                    @error('new_password') <small class="text-danger">{{ $message }}</small> @enderror
                  </div>

                  <div class="form-group col-md-6">
                    <label for="new_password_confirmation">Confirm New Password</label>
                    <input type="password" name="new_password_confirmation" class="form-control">
                  </div>
                </div>

                <small class="form-text text-muted mb-3 ml-1">
                  Leave password fields blank if you don't want to change your password.
                </small>
              </div>
              @endif
            </div>

            <div class="mt-3">
              <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Update Profile
              </button>
            </div>

          </form>
        </div>
      </div>

    </div>
  </div>
</div>
@endsection

@push('scripts')
{{-- add/update by tanmay das 30-11-26: shared profile-picture face check --}}
<script src="{{ asset('public/js/face-check.js') }}?v={{ @filemtime(public_path('js/face-check.js')) }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const baseUrl = '{{ url("/") }}';
  
  // Phone mask
  const phone = document.getElementById('mobile');
  if (phone) {
    phone.addEventListener('input', function (e) {
      let v = e.target.value.replace(/\D/g, '').substring(0, 10);
      if (v.length > 6) {
        e.target.value = v.substring(0,3) + '-' + v.substring(3,6) + '-' + v.substring(6);
      } else if (v.length > 3) {
        e.target.value = v.substring(0,3) + '-' + v.substring(3);
      } else {
        e.target.value = v;
      }
    });
  }

  // Avatar preview
  const fileInput = document.getElementById('profile_picture');
  const preview = document.getElementById('avatarPreview');
  // add/update by tanmay das 30-11-26: preview + "must show one face" check, shared with register/details
  // (public/js/face-check.js). A rejected photo puts the current avatar back in the preview.
  if (window.FaceCheck && fileInput) {
    FaceCheck.attach({
      input: fileInput,
      preview: preview,
      status: document.getElementById('faceCheckStatus'),
      libUrl: '{{ asset("public/vendor/face-api/face-api.js") }}',
      modelUrl: '{{ asset("public/vendor/face-api/model") }}',
    });
  }

  // Profile Address Finder Class
  class ProfileAddressFinder {
    constructor() {
      this.input = document.getElementById('user_address');
      this.suggestionsDiv = document.getElementById('profile-suggestions');
      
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
      this.showLoading();
      
      try {
        const response = await fetch(`${baseUrl}/api/address/find?search=${encodeURIComponent(searchTerm)}`);
        const data = await response.json();
        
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
              <span class="${isRetrievable ? 'badge-success' : 'badge-warning'}">
                ${isRetrievable ? '✓ Select' : '🔍 Select for addresses'}
              </span>
            </div>
          </div>
        `;
      });
      
      this.suggestionsDiv.innerHTML = html;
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
      
      this.input.value = suggestion.Text || '';
      this.hideSuggestions();
      
      if (suggestion.Id && (suggestion.Id.includes('|A|') || suggestion.Next === 'Retrieve')) {
        await this.retrieveAddress(suggestion.Id);
      } else {
        this.parseSuggestion(suggestion);
      }
    }
    
    async retrieveAddress(id) {
      try {
        const response = await fetch(`${baseUrl}/api/address/retrieve?id=${encodeURIComponent(id)}`);
        const data = await response.json();
        
        if (data.success && data.data) {
          this.fillFormFields(data.data);
        } else {
          this.parseFromId(id);
        }
      } catch (error) {
        console.error('Retrieve error:', error);
        this.parseFromId(id);
      }
    }
    
    fillFormFields(address) {
      const streetAddress = address.Line1 || address.Line || address.street || '';
      
      if (streetAddress) {
        const match = streetAddress.match(/^(\d+[A-Za-z]?)\s+(.+)$/);
        if (match) {
          document.getElementById(this.fields.houseNo).value = match[1];
          document.getElementById(this.fields.street).value = match[2];
        } else {
          document.getElementById(this.fields.street).value = streetAddress;
        }
      }
      
      if (this.fields.city && (address.city || address.City)) {
        document.getElementById(this.fields.city).value = address.city || address.City || '';
      }
      
      if (this.fields.province) {
        document.getElementById(this.fields.province).value = address.province || address.province_code || address.Province || '';
      }
      
      if (this.fields.country) {
        document.getElementById(this.fields.country).value = address.country || 'Canada';
      }
      
      if (this.fields.postalCode && (address.postal_code || address.PostalCode)) {
        let pc = (address.postal_code || address.PostalCode || '').toUpperCase();
        if (!pc.includes(' ') && pc.length === 6) {
          pc = pc.substr(0, 3) + ' ' + pc.substr(3, 3);
        }
        document.getElementById(this.fields.postalCode).value = pc;
      }
    }
    
    parseSuggestion(suggestion) {
      if (suggestion.Text) {
        const match = suggestion.Text.match(/^(\d+[A-Za-z]?)\s+(.+)$/);
        if (match) {
          document.getElementById(this.fields.houseNo).value = match[1];
          document.getElementById(this.fields.street).value = match[2];
        } else {
          document.getElementById(this.fields.street).value = suggestion.Text;
        }
      }
      
      if (suggestion.Description) {
        const parts = suggestion.Description.split(',');
        if (parts.length >= 2) {
          if (this.fields.city && parts[0]) {
            document.getElementById(this.fields.city).value = parts[0].trim();
          }
          if (this.fields.province && parts[1]) {
            let province = parts[1].trim();
            province = province.replace(/[A-Z0-9]{3}\s?[A-Z0-9]{3}$/, '').trim();
            document.getElementById(this.fields.province).value = province;
          }
        }
      }
      
      if (this.fields.country) {
        document.getElementById(this.fields.country).value = 'Canada';
      }
    }
    
    parseFromId(id) {
      try {
        const parts = id.split('|');
        if (parts.length >= 4) {
          const streetAddress = parts[3]?.replace(/[-_]/g, ' ') || '';
          if (streetAddress) {
            const match = streetAddress.match(/^(\d+[A-Za-z]?)\s+(.+)$/);
            if (match) {
              document.getElementById(this.fields.houseNo).value = match[1];
              document.getElementById(this.fields.street).value = match[2];
            } else {
              document.getElementById(this.fields.street).value = streetAddress;
            }
          }
          
          if (parts.length > 4) {
            const desc = parts[4]?.split(',') || [];
            if (desc.length >= 1 && this.fields.city) {
              document.getElementById(this.fields.city).value = desc[0]?.trim() || '';
            }
            if (desc.length >= 2 && this.fields.province) {
              const provincePart = desc[1]?.trim() || '';
              document.getElementById(this.fields.province).value = provincePart.replace(/[A-Z0-9]{3}\s?[A-Z0-9]{3}$/, '').trim();
            }
          }
          
          if (this.fields.country) {
            document.getElementById(this.fields.country).value = 'Canada';
          }
        }
      } catch (e) {
        console.error('Parse error:', e);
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

  // Initialize Profile Address Finder
  // add/update by tanmay das 27-10-26: shared group / blur / doubled-street / browser-autocomplete fixes
  AddressSearch.enhance(new ProfileAddressFinder(), { baseUrl: baseUrl });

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
});
</script>
@endpush