@push('styles')
<style>
    .address-search-wrapper {
        position: relative !important;
        margin-bottom: 15px;
    }
    
    .address-search-icon {
        position: absolute;
        right: 10px;
        top: 38px;
        color: #6c757d;
        z-index: 10;
        pointer-events: none;
    }
    
    /* Suggestions container - critical styles */
    .address-suggestions {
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
    
    .suggestion-item {
        padding: 12px 15px !important;
        cursor: pointer !important;
        border-bottom: 1px solid #eee !important;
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
        margin-bottom: 4px !important;
    }
    
    .badge-success {
        background-color: #d4edda !important;
        color: #155724 !important;
        padding: 2px 8px !important;
        border-radius: 3px !important;
        font-size: 11px !important;
        font-weight: 600 !important;
    }
    
    .badge-warning {
        background-color: #fff3cd !important;
        color: #856404 !important;
        padding: 2px 8px !important;
        border-radius: 3px !important;
        font-size: 11px !important;
        font-weight: 600 !important;
    }
    
    .highlight {
        font-weight: 700 !important;
        color: #007bff !important;
        background-color: #e7f3ff !important;
        padding: 2px 4px !important;
        border-radius: 3px !important;
    }
</style>
@endpush

<div class="row">
  <div class="col-md-6">
    <div class="form-group">
      <label>Name <span class="text-danger">*</span></label>
      <input name="name" value="{{ old('name') }}" class="form-control" required maxlength="150">
    </div>
  </div>

  <div class="col-md-3">
    <div class="form-group">
      <label>Email</label>
      <input name="email" value="{{ old('email') }}" class="form-control" type="email" maxlength="150">
    </div>
  </div>

  <div class="col-md-3">
    <div class="form-group">
      <label>Phone</label>
      <input name="phone" value="{{ old('phone') }}" class="form-control" maxlength="40" placeholder="999-999-9999">
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-4">
    <div class="form-group">
      <label>Relation <span class="text-danger">*</span></label>
      {{-- add/update by tanmay das 09-10-26: options from the admin-managed relationships table, posted by id --}}
      <select name="relation_id" class="form-control @error('relation_id') is-invalid @enderror" required>
        <option value="" disabled @selected(!old('relation_id'))>Select relation</option>
        @foreach($relationships ?? [] as $rel)
          <option value="{{ $rel->id }}" @selected((string) old('relation_id') === (string) $rel->id)>{{ $rel->name }}</option>
        @endforeach
      </select>
      @error('relation_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>

  <div class="col-md-4">
    <div class="form-group">
      <label>Year Known <span class="text-danger">*</span></label>
      <input name="years_known" value="{{ old('years_known') }}" class="form-control" placeholder="e.g., 3 or 3.5" required>
      <small class="text-muted">Use whole or one decimal (e.g., 2 or 2.5)</small>
    </div>
  </div>

  <div class="col-md-4">
    <div class="form-group">
      <label>Reference File</label>
      <input type="file" name="reference_file" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png,.webp">
      <small class="text-muted">Max 2MB, PDF/JPG/PNG/WEBP</small>
    </div>
  </div>
</div>

<hr class="my-3">
<h5 class="mt-2 mb-3">Reference Address</h5>

{{-- Address Search Field for Reference --}}
<div class="form-row">
  <div class="form-group col-md-12">
    <div class="address-search-wrapper" id="reference-search-wrapper">
      <label class="font-weight-bold">
        <i class="fas fa-search-location mr-1"></i> Search Reference Address
      </label>
      <input type="text" 
             id="reference_address_search" 
             class="form-control reference-address-search"
             placeholder="Start typing reference's address (e.g., 123 Main St, Toronto)"
             autocomplete="off">
      <i class="fas fa-map-marker-alt address-search-icon"></i>
      <div class="address-suggestions" id="reference-suggestions"></div>
      <small class="form-text text-muted">
        <i class="fas fa-info-circle"></i> Type the address and select from Canada Post suggestions
      </small>
    </div>
  </div>
</div>

<div class="form-row">
  <div class="form-group col-md-3">
    <label>House/Apt No. <span class="text-danger">*</span></label>
    <input name="house_no" id="house_no" value="{{ old('house_no') }}" class="form-control" required maxlength="50">
  </div>
  <div class="form-group col-md-6">
    <label>Street <span class="text-danger">*</span></label>
    <input name="street" id="street" value="{{ old('street') }}" class="form-control" required maxlength="150">
  </div>
  
</div>

<div class="form-row">
    <div class="form-group col-md-3">
    <label>Country <span class="text-danger">*</span></label>
    <input type="text" name="country" id="country" class="form-control" value="{{ old('country', 'Canada') }}" required>
    <!-- <small class="text-muted">Auto-filled from address selection</small> -->
  </div>
  <div class="form-group col-md-3">
    <label>Province <span class="text-danger">*</span></label>
    <input type="text" name="province" id="province" class="form-control" value="{{ old('province') }}" required>
    <!-- <small class="text-muted">Auto-filled from address selection</small> -->
  </div>
  <div class="form-group col-md-3">
    <label>City <span class="text-danger">*</span></label>
    <input type="text" name="city" id="city" class="form-control" value="{{ old('city') }}" required>
    <!-- <small class="text-muted">Auto-filled from address selection</small> -->
  </div>
  <div class="form-group col-md-3">
    <label>Postal Code <span class="text-danger">*</span></label>
    <input name="postal_code" id="postal_code" value="{{ old('postal_code') }}" class="form-control postal-format" placeholder="e.g., L1N 0J5" required>
  </div>
  
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const baseUrl = '{{ url("/") }}';
    
    // Address Autocomplete Class for Reference
    class ReferenceAddressFinder {
        constructor(inputId, suggestionsId) {
            this.input = document.getElementById(inputId);
            this.suggestionsDiv = document.getElementById(suggestionsId);
            this.baseUrl = '{{ url("/") }}';
            
            // Reference fields mapping
            this.fields = {
                houseNo: 'house_no',
                street: 'street',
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
                case 'ArrowDown':
                    e.preventDefault();
                    this.selectNext();
                    break;
                case 'ArrowUp':
                    e.preventDefault();
                    this.selectPrevious();
                    break;
                case 'Enter':
                    e.preventDefault();
                    if (this.selectedIndex >= 0) {
                        this.selectSuggestion(this.suggestions[this.selectedIndex]);
                    }
                    break;
                case 'Escape':
                    this.hideSuggestions();
                    break;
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
                const response = await fetch(`${this.baseUrl}/api/address/find?search=${encodeURIComponent(searchTerm)}`);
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
            this.suggestionsDiv.innerHTML = `
                <div class="suggestion-item" style="text-align: center;">
                    <i class="fas fa-spinner fa-spin mr-2"></i>Loading...
                </div>
            `;
            this.showSuggestions();
        }
        
        showNoResults() {
            this.suggestionsDiv.innerHTML = `
                <div class="suggestion-item" style="text-align: center;">
                    No addresses found
                </div>
            `;
            this.showSuggestions();
        }
        
        showError() {
            this.suggestionsDiv.innerHTML = `
                <div class="suggestion-item" style="text-align: center; color: #dc3545;">
                    Error loading suggestions
                </div>
            `;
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
                
                // Highlight text if available
                let displayText = suggestion.Text || '';
                if (suggestion.Highlight && suggestion.Text) {
                    try {
                        const parts = suggestion.Highlight.split(',');
                        parts.forEach(part => {
                            const [start, end] = part.split('-').map(Number);
                            const highlighted = `<span class="highlight">${suggestion.Text.substring(start, end + 1)}</span>`;
                            displayText = displayText.replace(suggestion.Text.substring(start, end + 1), highlighted);
                        });
                    } catch (e) {
                        // Keep original text if highlighting fails
                    }
                }
                
                html += `
                    <div class="suggestion-item ${isSelected ? 'selected' : ''}" 
                         data-index="${index}"
                         data-id="${suggestion.Id || ''}"
                         data-text="${suggestion.Text || ''}"
                         data-description="${suggestion.Description || ''}"
                         style="${isSelected ? 'background-color: #e3f2fd;' : ''}">
                        <div class="suggestion-text">${displayText}</div>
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
            
            // Add click handlers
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
            
            // Try to get full address details
            if (suggestion.Id && (suggestion.Id.includes('|A|') || suggestion.Next === 'Retrieve')) {
                await this.retrieveAddress(suggestion.Id);
            } else {
                this.parseSuggestion(suggestion);
            }
        }
        
        async retrieveAddress(id) {
            try {
                const response = await fetch(`${this.baseUrl}/api/address/retrieve?id=${encodeURIComponent(id)}`);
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
            // Get street address
            const streetAddress = address.Line1 || address.Line || address.street || '';
            
            // Parse house number and street name
            if (streetAddress) {
                // Match house number (with optional letters) and street name
                const match = streetAddress.match(/^(\d+[A-Za-z]?)\s+(.+)$/);
                
                if (match) {
                    // Found house number and street name
                    document.getElementById(this.fields.houseNo).value = match[1];
                    document.getElementById(this.fields.street).value = match[2];
                } else {
                    // No house number found, put everything in street
                    document.getElementById(this.fields.street).value = streetAddress;
                }
            }
            
            // Fill city
            if (this.fields.city && (address.city || address.City)) {
                document.getElementById(this.fields.city).value = address.city || address.City || '';
            }
            
            // Fill province
            if (this.fields.province) {
                document.getElementById(this.fields.province).value = address.province || address.province_code || address.Province || '';
            }
            
            // Fill country
            if (this.fields.country) {
                document.getElementById(this.fields.country).value = address.country || 'Canada';
            }
            
            // Fill postal code
            if (this.fields.postalCode && (address.postal_code || address.PostalCode)) {
                let pc = (address.postal_code || address.PostalCode || '').toUpperCase();
                if (!pc.includes(' ') && pc.length === 6) {
                    pc = pc.substr(0, 3) + ' ' + pc.substr(3, 3);
                }
                document.getElementById(this.fields.postalCode).value = pc;
            }
        }
        
        parseSuggestion(suggestion) {
            // Parse from suggestion text for house number and street
            if (suggestion.Text) {
                const match = suggestion.Text.match(/^(\d+[A-Za-z]?)\s+(.+)$/);
                
                if (match) {
                    document.getElementById(this.fields.houseNo).value = match[1];
                    document.getElementById(this.fields.street).value = match[2];
                } else {
                    document.getElementById(this.fields.street).value = suggestion.Text;
                }
            }
            
            // Parse from description for city, province
            if (suggestion.Description) {
                const parts = suggestion.Description.split(',');
                
                if (parts.length >= 2) {
                    // City
                    if (this.fields.city && parts[0]) {
                        document.getElementById(this.fields.city).value = parts[0].trim();
                    }
                    
                    // Province (remove postal code if present)
                    if (this.fields.province && parts[1]) {
                        let province = parts[1].trim();
                        province = province.replace(/[A-Z0-9]{3}\s?[A-Z0-9]{3}$/, '').trim();
                        document.getElementById(this.fields.province).value = province;
                    }
                }
            }
            
            // Set country to Canada by default
            if (this.fields.country) {
                document.getElementById(this.fields.country).value = 'Canada';
            }
        }
        
        parseFromId(id) {
            try {
                const parts = id.split('|');
                if (parts.length >= 4) {
                    // Parse street address from location part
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
                    
                    // Parse city and province from description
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
                    
                    // Set country to Canada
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

    // Initialize Reference Address Finder
    // add/update by tanmay das 27-10-26: shared group / blur / doubled-street / browser-autocomplete fixes
    AddressSearch.enhance(new ReferenceAddressFinder('reference_address_search', 'reference-suggestions'), { baseUrl: baseUrl });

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

    // Phone number formatting (optional)
    const phoneInput = document.querySelector('input[name="phone"]');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let v = e.target.value.replace(/\D/g, '').substring(0, 10);
            if (v.length > 6) {
                e.target.value = v.substring(0,3) + '-' + v.substring(3,6) + '-' + v.substring(6);
            } else if (v.length > 3) {
                e.target.value = v.substring(0,3) + '-' + v.substring(3);
            }
        });
    }
});
</script>
@endpush