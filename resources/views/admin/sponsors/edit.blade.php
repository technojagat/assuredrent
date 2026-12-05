@extends('layouts.admin')
@section('title', 'Edit Sponsor')

@push('styles')
<style>
    .address-search-wrapper {
        position: relative;
        width: 100%;
    }
    
    #sponsor_address {
        padding-right: 35px;
    }
    
    .address-search-icon {
        position: absolute;
        right: 10px;
        top: 38px;
        color: #6c757d;
        z-index: 1;
    }
    
    /* Address suggestions styles */
    .address-suggestions {
        display: none;
        position: absolute !important;
        top: 100% !important;
        left: 0 !important;
        right: 0 !important;
        background: white !important;
        border: 1px solid #ddd !important;
        border-radius: 8px !important;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
        max-height: 350px !important;
        overflow-y: auto !important;
        z-index: 99999 !important;
        margin-top: 2px !important;
    }
    
    .suggestion-item {
        padding: 12px 16px !important;
        cursor: pointer !important;
        border-bottom: 1px solid #f0f0f0 !important;
        transition: background-color 0.2s !important;
    }
    
    .suggestion-item:hover {
        background-color: #f8f9fa !important;
    }
    
    .suggestion-item.selected {
        background-color: #e3f2fd !important;
    }
    
    .suggestion-text {
        font-weight: 600 !important;
        margin-bottom: 4px !important;
        color: #2c3e50 !important;
    }
    
    .suggestion-description {
        font-size: 12px !important;
        color: #6c757d !important;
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
    
    .req:after {
        content: " *";
        color: red;
    }
</style>
@endpush

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0"><i class="fas fa-edit mr-2"></i> Edit Sponsor</h4>
        <a href="{{ route('admin.sponsors.index') }}" class="btn btn-light btn-sm ml-auto">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </div>

    <form method="POST" action="{{ route('admin.sponsors.update', $sponsor) }}" id="sponsorForm">
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="row">
                <!-- Basic Information -->
                <div class="col-md-12 mb-4">
                    <h5 class="border-bottom pb-2 mb-3">Basic Information</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted req">Full Name</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $sponsor->name) }}" required>
                            @error('name')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Business Name</label>
                            <input type="text" name="business_name" class="form-control" value="{{ old('business_name', $sponsor->business_name) }}">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted req">Status</label>
                            <select name="status" class="form-control" required>
                                <option value="active" {{ old('status', $sponsor->status) == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $sponsor->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            @error('status')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <!-- Address Information -->
                <div class="col-md-12 mb-4">
                    <h5 class="border-bottom pb-2 mb-3">Address Information</h5>
                    
                    <!-- Address Search -->
                    <div class="row mb-3">
                        <div class="col-md-12">
                            <div class="address-search-wrapper">
                                <label for="sponsor_address" class="form-label">
                                    <i class="fas fa-search-location mr-1"></i> Search Address
                                </label>
                                <input type="text" 
                                       id="sponsor_address" 
                                       name="sponsor_address" 
                                       class="form-control"
                                       placeholder="Start typing address (e.g., 123 Main St, Toronto)"
                                       value="{{ old('sponsor_address', $sponsor->sponsor_address) }}"
                                       autocomplete="off"
                                       style="padding-left: 40px;">
                                <i class="fas fa-map-marker-alt address-search-icon"></i>
                                <small class="form-text text-muted">
                                    <i class="fas fa-info-circle"></i> Type at least 3 characters to search
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- Address Fields in Correct Order: House No, Street, Country, Province, City, Postal Code -->
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="small text-muted">House/Apt No.</label>
                            <input type="text" 
                                   name="house_no" 
                                   id="house_no"
                                   class="form-control" 
                                   value="{{ old('house_no', $sponsor->house_no) }}"
                                   placeholder="123">
                            @error('house_no')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        
                        <div class="col-md-8 mb-3">
                            <label class="small text-muted">Street Name</label>
                            <input type="text" 
                                   name="street_name" 
                                   id="street_name"
                                   class="form-control" 
                                   value="{{ old('street_name', $sponsor->street_name) }}"
                                   placeholder="Main St">
                            @error('street_name')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="small text-muted">Country</label>
                            <input type="text" 
                                   name="country" 
                                   id="country"
                                   class="form-control" 
                                   value="{{ old('country', $sponsor->country ?? 'Canada') }}"
                                   placeholder="Country">
                            @error('country')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="small text-muted">Province</label>
                            <input type="text" 
                                   name="province" 
                                   id="province"
                                   class="form-control" 
                                   value="{{ old('province', $sponsor->province) }}"
                                   placeholder="Province">
                            @error('province')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="small text-muted">City</label>
                            <input type="text" 
                                   name="city" 
                                   id="city"
                                   class="form-control" 
                                   value="{{ old('city', $sponsor->city) }}"
                                   placeholder="City">
                            @error('city')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="small text-muted">Postal Code</label>
                            <input type="text" 
                                   name="postal_code" 
                                   id="postal_code"
                                   class="form-control postal-format" 
                                   value="{{ old('postal_code', $sponsor->postal_code) }}"
                                   placeholder="L1N 0J5">
                            @error('postal_code')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="col-md-12 mb-4">
                    <h5 class="border-bottom pb-2 mb-3">Contact Information</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Communication Mobile</label>
                            <input type="text" name="communication_mobile" class="form-control" value="{{ old('communication_mobile', $sponsor->communication_mobile) }}" placeholder="416-320-0243">
                            @error('communication_mobile')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Business Mobile</label>
                            <input type="text" name="business_mobile" class="form-control" value="{{ old('business_mobile', $sponsor->business_mobile) }}" placeholder="416-320-0243">
                            @error('business_mobile')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Personal Mobile</label>
                            <input type="text" name="personal_mobile" class="form-control" value="{{ old('personal_mobile', $sponsor->personal_mobile) }}" placeholder="416-320-0243">
                            @error('personal_mobile')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Business Email</label>
                            <input type="email" name="business_email" class="form-control" value="{{ old('business_email', $sponsor->business_email) }}" placeholder="business@example.com">
                            @error('business_email')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small text-muted">Communication Email</label>
                            <input type="email" name="communication_email" class="form-control" value="{{ old('communication_email', $sponsor->communication_email) }}" placeholder="contact@example.com">
                            @error('communication_email')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <!-- Additional Information -->
                <div class="col-md-12 mb-3">
                    <h5 class="border-bottom pb-2 mb-3">Additional Information</h5>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="small text-muted">Remarks</label>
                            <textarea name="remarks" class="form-control" rows="3" placeholder="Any additional notes...">{{ old('remarks', $sponsor->remarks) }}</textarea>
                            @error('remarks')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Update Sponsor
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
    const baseUrl = '{{ url("/") }}';
    
    // ============================================
    // SPONSOR ADDRESS FINDER (Same as Registration)
    // ============================================
    class SponsorAddressFinder {
        constructor() {
            this.input = document.getElementById('sponsor_address');
            this.suggestionsDiv = null;
            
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
            
            if (!this.input) {
                console.error('Address input not found!');
                return;
            }
            
            this.createSuggestionsContainer();
            this.init();
        }
        
        createSuggestionsContainer() {
            this.suggestionsDiv = document.createElement('div');
            this.suggestionsDiv.className = 'address-suggestions';
            this.suggestionsDiv.style.cssText = `
                display: none;
                position: absolute !important;
                top: 100% !important;
                left: 0 !important;
                right: 0 !important;
                background: white !important;
                border: 1px solid #ddd !important;
                border-radius: 8px !important;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;
                max-height: 350px !important;
                overflow-y: auto !important;
                z-index: 99999 !important;
                margin-top: 2px !important;
            `;
            
            const wrapper = this.input.closest('.address-search-wrapper');
            if (wrapper) {
                if (getComputedStyle(wrapper).position === 'static') {
                    wrapper.style.position = 'relative';
                }
                wrapper.appendChild(this.suggestionsDiv);
            }
        }
        
        init() {
            this.bindEvents();
        }
        
        bindEvents() {
            this.input.addEventListener('input', (e) => this.debounce(this.onInput.bind(this), 300)(e));
            this.input.addEventListener('keydown', (e) => this.onKeyDown(e));
            this.input.addEventListener('blur', () => setTimeout(() => this.hideSuggestions(), 200));
            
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
            if (!this.suggestionsDiv || !this.suggestionsDiv.children.length) return;
            
            const items = this.suggestionsDiv.children;
            
            switch(e.key) {
                case 'ArrowDown':
                    e.preventDefault();
                    this.selectedIndex = Math.min(this.selectedIndex + 1, items.length - 1);
                    this.highlightItem();
                    break;
                case 'ArrowUp':
                    e.preventDefault();
                    this.selectedIndex = Math.max(this.selectedIndex - 1, 0);
                    this.highlightItem();
                    break;
                case 'Enter':
                    e.preventDefault();
                    if (this.selectedIndex >= 0 && items[this.selectedIndex]) {
                        items[this.selectedIndex].click();
                    }
                    break;
                case 'Escape':
                    this.hideSuggestions();
                    break;
            }
        }
        
        highlightItem() {
            const items = this.suggestionsDiv.children;
            Array.from(items).forEach((item, index) => {
                if (index === this.selectedIndex) {
                    item.style.backgroundColor = '#e3f2fd';
                    item.classList.add('selected');
                } else {
                    item.style.backgroundColor = '';
                    item.classList.remove('selected');
                }
            });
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
                console.error('Error fetching suggestions:', error);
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
                         data-id="${this.escapeHtml(suggestion.Id || '')}"
                         data-text="${this.escapeHtml(suggestion.Text || '')}"
                         data-description="${this.escapeHtml(suggestion.Description || '')}"
                         style="${isSelected ? 'background-color: #e3f2fd;' : ''}">
                        <div class="suggestion-text">${this.escapeHtml(suggestion.Text || '')}</div>
                        <div class="suggestion-description">${this.escapeHtml(suggestion.Description || '')}</div>
                        <div style="margin-top: 4px;">
                            <span class="badge ${isRetrievable ? 'badge-success' : 'badge-warning'}">
                                ${isRetrievable ? '✓ Select' : '🔍 Select for addresses'}
                            </span>
                        </div>
                    </div>
                `;
            });
            
            this.suggestionsDiv.innerHTML = html;
            this.showSuggestions();
            
            // Add click handlers
            this.suggestionsDiv.querySelectorAll('.suggestion-item').forEach(item => {
                item.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const index = parseInt(item.getAttribute('data-index'));
                    if (this.suggestions[index]) {
                        this.selectSuggestion(this.suggestions[index]);
                    }
                });
            });
        }
        
        escapeHtml(str) {
            if (!str) return '';
            return str.replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }
        
        async selectSuggestion(suggestion) {
            if (!suggestion) return;
            
            console.log('Selected suggestion:', suggestion);
            
            this.input.value = suggestion.Text || '';
            this.hideSuggestions();
            
            this.clearAddressFields();
            
            if (suggestion.Id && (suggestion.Id.includes('|A|') || suggestion.Next === 'Retrieve')) {
                await this.retrieveAddress(suggestion.Id);
            } else {
                this.parseFromTextAndDescription(suggestion);
            }
        }
        
        clearAddressFields() {
            const houseNoField = document.getElementById(this.fields.houseNo);
            const streetField = document.getElementById(this.fields.street);
            const cityField = document.getElementById(this.fields.city);
            const provinceField = document.getElementById(this.fields.province);
            const postalField = document.getElementById(this.fields.postalCode);
            const countryField = document.getElementById(this.fields.country);
            
            if (houseNoField) houseNoField.value = '';
            if (streetField) streetField.value = '';
            if (cityField) cityField.value = '';
            if (provinceField) provinceField.value = '';
            if (postalField) postalField.value = '';
            if (countryField) countryField.value = 'Canada';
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
                console.error('Error retrieving address:', error);
                this.parseFromId(id);
            }
        }
        
        fillFormFields(address) {
            console.log('Filling form fields with address data:', address);
            
            const houseNoInput = document.getElementById(this.fields.houseNo);
            const streetInput = document.getElementById(this.fields.street);
            const cityInput = document.getElementById(this.fields.city);
            const provinceInput = document.getElementById(this.fields.province);
            const postalInput = document.getElementById(this.fields.postalCode);
            const countryInput = document.getElementById(this.fields.country);
            
            // Handle street address (house number + street name)
            let fullAddress = '';
            if (address.line1) {
                fullAddress = address.line1;
            } else if (address.Line1) {
                fullAddress = address.Line1;
            } else if (address.street) {
                fullAddress = address.street;
            } else if (address.Line) {
                fullAddress = address.Line;
            }
            
            if (fullAddress && houseNoInput && streetInput) {
                fullAddress = fullAddress.trim().replace(/\s+/g, ' ');
                const firstSpaceIndex = fullAddress.indexOf(' ');
                
                if (firstSpaceIndex > 0) {
                    const houseNo = fullAddress.substring(0, firstSpaceIndex).trim();
                    const streetName = fullAddress.substring(firstSpaceIndex + 1).trim();
                    houseNoInput.value = houseNo;
                    streetInput.value = streetName;
                    console.log('Parsed - House:', houseNo, 'Street:', streetName);
                } else {
                    streetInput.value = fullAddress;
                    console.log('No house number found, using full address as street name');
                }
            }
            
            // Fallback to individual fields if available
            if (houseNoInput && !houseNoInput.value && address.building_number) {
                houseNoInput.value = address.building_number;
            }
            if (streetInput && !streetInput.value && address.street_name) {
                streetInput.value = address.street_name;
            }
            
            // City
            if (cityInput) {
                cityInput.value = address.city || address.City || '';
            }
            
            // Province
            if (provinceInput) {
                provinceInput.value = address.province || address.Province || address.province_code || '';
            }
            
            // Postal Code
            if (postalInput && address.postal_code) {
                let pc = address.postal_code.toUpperCase().replace(/[^A-Z0-9]/g, '');
                if (pc.length === 6) {
                    pc = pc.substr(0, 3) + ' ' + pc.substr(3, 3);
                }
                postalInput.value = pc;
            }
            
            // Country
            if (countryInput) {
                countryInput.value = address.country || address.Country || 'Canada';
            }
            
            console.log('Final field values:', {
                house_no: houseNoInput?.value,
                street_name: streetInput?.value,
                city: cityInput?.value,
                province: provinceInput?.value,
                postal_code: postalInput?.value,
                country: countryInput?.value
            });
        }
        
        parseFromTextAndDescription(suggestion) {
            console.log('Parsing from text and description:', suggestion);
            
            const houseNoInput = document.getElementById(this.fields.houseNo);
            const streetInput = document.getElementById(this.fields.street);
            const cityInput = document.getElementById(this.fields.city);
            const provinceInput = document.getElementById(this.fields.province);
            const postalInput = document.getElementById(this.fields.postalCode);
            const countryInput = document.getElementById(this.fields.country);
            
            // Parse from Text (contains street address)
            if (suggestion.Text && houseNoInput && streetInput) {
                const addressText = suggestion.Text.trim().replace(/\s+/g, ' ');
                const firstSpaceIndex = addressText.indexOf(' ');
                
                if (firstSpaceIndex > 0) {
                    houseNoInput.value = addressText.substring(0, firstSpaceIndex).trim();
                    streetInput.value = addressText.substring(firstSpaceIndex + 1).trim();
                } else {
                    streetInput.value = addressText;
                }
            }
            
            // Parse from Description (contains city, province)
            if (suggestion.Description) {
                const parts = suggestion.Description.split(',').map(part => part.trim());
                
                if (cityInput && parts.length >= 1) {
                    cityInput.value = parts[0];
                }
                
                if (provinceInput && parts.length >= 2) {
                    let province = parts[1];
                    const provinceMatch = province.match(/([A-Z]{2})/);
                    if (provinceMatch) {
                        provinceInput.value = provinceMatch[1];
                    } else {
                        provinceInput.value = province;
                    }
                }
                
                if (postalInput && parts.length >= 3) {
                    const postalMatch = parts[2].match(/([A-Z0-9]{3}\s?[A-Z0-9]{3})/);
                    if (postalMatch) {
                        postalInput.value = postalMatch[1];
                    }
                }
            }
            
            // Set default country
            if (countryInput) {
                countryInput.value = 'Canada';
            }
        }
        
        parseFromId(id) {
            try {
                console.log('Parsing from ID:', id);
                
                const houseNoInput = document.getElementById(this.fields.houseNo);
                const streetInput = document.getElementById(this.fields.street);
                const cityInput = document.getElementById(this.fields.city);
                const provinceInput = document.getElementById(this.fields.province);
                const postalInput = document.getElementById(this.fields.postalCode);
                const countryInput = document.getElementById(this.fields.country);
                
                const parts = id.split('|');
                console.log('ID parts:', parts);
                
                if (parts.length >= 4) {
                    // Parse street address
                    const streetAddress = parts[3]?.replace(/[-_]/g, ' ') || '';
                    
                    if (streetAddress && houseNoInput && streetInput) {
                        const firstSpaceIndex = streetAddress.indexOf(' ');
                        if (firstSpaceIndex > 0) {
                            houseNoInput.value = streetAddress.substring(0, firstSpaceIndex).trim();
                            streetInput.value = streetAddress.substring(firstSpaceIndex + 1).trim();
                        } else {
                            streetInput.value = streetAddress;
                        }
                    }
                    
                    // City
                    if (cityInput && parts[2]) {
                        cityInput.value = parts[2].replace(/[-_]/g, ' ');
                    }
                    
                    // Province
                    if (provinceInput && parts[1]) {
                        provinceInput.value = parts[1];
                    }
                    
                    // Postal code
                    for (let i = 4; i < parts.length; i++) {
                        if (parts[i] && parts[i].match(/[A-Z0-9]{3}\s?[A-Z0-9]{3}/)) {
                            if (postalInput) {
                                let pc = parts[i].toUpperCase();
                                if (!pc.includes(' ') && pc.length === 6) {
                                    pc = pc.substr(0, 3) + ' ' + pc.substr(3, 3);
                                }
                                postalInput.value = pc;
                            }
                            break;
                        }
                    }
                }
                
                // Country
                if (countryInput) {
                    countryInput.value = 'Canada';
                }
                
            } catch (e) {
                console.error('Error parsing from ID:', e);
            }
        }
        
        showSuggestions() {
            if (this.suggestionsDiv) {
                this.suggestionsDiv.style.display = 'block';
            }
            this.selectedIndex = -1;
        }
        
        hideSuggestions() {
            if (this.suggestionsDiv) {
                this.suggestionsDiv.style.display = 'none';
            }
            this.selectedIndex = -1;
        }
    }
    
    // Initialize Sponsor Address Finder
    // add/update by tanmay das 27-10-26: shared group / blur / doubled-street / browser-autocomplete fixes
    AddressSearch.enhance(new SponsorAddressFinder(), { baseUrl: baseUrl });
    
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
    
    // Phone formatting for all mobile fields
    const phoneInputs = document.querySelectorAll('input[name="communication_mobile"], input[name="business_mobile"], input[name="personal_mobile"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '').substring(0, 10);
            if (value.length > 6) {
                e.target.value = value.substring(0,3) + '-' + value.substring(3,6) + '-' + value.substring(6);
            } else if (value.length > 3) {
                e.target.value = value.substring(0,3) + '-' + value.substring(3);
            } else {
                e.target.value = value;
            }
        });
    });
    
    // Form submission validation
    const form = document.getElementById('sponsorForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            // Optional: Add any pre-submit validation here
            console.log('Form submitted');
        });
    }
});
</script>
@endpush