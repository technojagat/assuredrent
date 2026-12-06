<script>
class AddressAutocomplete {
    constructor(options) {
        this.input = options.input;
        this.countryInput = options.countryInput;
        this.provinceInput = options.provinceInput;
        this.cityInput = options.cityInput;
        this.postalCodeInput = options.postalCodeInput;
        this.baseUrl = options.baseUrl || '{{ url("/") }}';
        
        this.suggestionsContainer = null;
        this.suggestions = [];
        this.selectedIndex = -1;
        this.isLoading = false;
        this.debounceTimer = null;
        
        this.init();
    }
        
    init() {
        this.createSuggestionsContainer();
        this.bindEvents();
    }
    
    createSuggestionsContainer() {
        this.suggestionsContainer = document.createElement('div');
        this.suggestionsContainer.className = 'address-suggestions';
        this.suggestionsContainer.style.display = 'none';
        this.suggestionsContainer.style.position = 'absolute';
        this.suggestionsContainer.style.zIndex = '9999';
        this.input.parentNode.appendChild(this.suggestionsContainer);
    }
    
    bindEvents() {
        this.input.addEventListener('input', this.debounce(this.onInput.bind(this), 300));
        this.input.addEventListener('keydown', this.onKeyDown.bind(this));
        this.input.addEventListener('blur', this.onBlur.bind(this));
        this.input.addEventListener('focus', this.onFocus.bind(this));
        
        document.addEventListener('click', (e) => {
            if (!this.input.contains(e.target) && !this.suggestionsContainer.contains(e.target)) {
                this.hideSuggestions();
            }
        });
    }
    
    debounce(func, wait) {
        return (...args) => {
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => func.apply(this, args), wait);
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
            if (!document.activeElement || !this.suggestionsContainer.contains(document.activeElement)) {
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
            const url = `${this.baseUrl}/api/address/find?search=${encodeURIComponent(searchTerm)}`;
            const response = await fetch(url);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success) {
                this.suggestions = data.data || [];
                this.renderSuggestions();
            } else {
                this.suggestions = [];
                this.hideSuggestions();
            }
        } catch (error) {
            console.error('Error fetching address suggestions:', error);
            this.suggestions = [];
            this.hideSuggestions();
        } finally {
            this.isLoading = false;
        }
    }
    
    showLoading() {
        this.suggestionsContainer.innerHTML = `
            <div class="suggestion-item loading">
                <i class="fas fa-spinner fa-spin mr-2"></i>
                Loading suggestions...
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
            const text = this.highlightText(suggestion.Text, suggestion.Highlight);
            const isRetrievable = suggestion.Next === 'Retrieve' || suggestion.Id.includes('|A|');
            const badgeClass = isRetrievable ? 'badge-success' : 'badge-warning';
            const badgeText = isRetrievable ? '✓ Select' : '🔍 Select to see addresses';
            
            html += `
                <div class="suggestion-item ${isSelected ? 'selected' : ''}" 
                     data-index="${index}"
                     data-id="${suggestion.Id}"
                     data-next="${suggestion.Next || ''}"
                     data-text="${suggestion.Text}"
                     data-description="${suggestion.Description || ''}">
                    <div class="suggestion-text">${text}</div>
                    <div class="suggestion-description">${suggestion.Description || ''}</div>
                    <div class="mt-1">
                        <span class="badge ${badgeClass}">${badgeText}</span>
                        ${!isRetrievable ? '<small class="text-muted ml-2">Select to see specific addresses</small>' : ''}
                    </div>
                </div>
            `;
        });
        
        this.suggestionsContainer.innerHTML = html;
        this.showSuggestions();
        
        this.suggestionsContainer.querySelectorAll('.suggestion-item').forEach(item => {
            item.addEventListener('click', () => {
                const index = parseInt(item.getAttribute('data-index'));
                this.selectSuggestion(this.suggestions[index]);
            });
        });
    }
    
    highlightText(text, highlight) {
        if (!highlight || !text) return text;
        
        const parts = highlight.split(',');
        let result = text;
        
        parts.forEach(part => {
            const [start, end] = part.split('-').map(Number);
            const highlighted = `<span class="highlight">${text.substring(start, end + 1)}</span>`;
            result = result.replace(text.substring(start, end + 1), highlighted);
        });
        
        return result;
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
    this.input.value = suggestion.Text;
    this.hideSuggestions();
    
    try {
        // If it's a retrievable address (has |A| in ID or Next=Retrieve)
        if (suggestion.Id.includes('|A|') || suggestion.Next === 'Retrieve') {
            await this.retrieveAddress(suggestion.Id);
        } 
        // If it's a street/city level (has ENG in ID or Next=Find)
        else if (suggestion.Id.includes('|ENG|') || suggestion.Next === 'Find') {
            await this.findSpecificAddresses(suggestion);
        }
        // Fallback - try to parse from description
        else {
            this.parseFromDescription(suggestion);
        }
        
        // DISPATCH CUSTOM EVENT AFTER ADDRESS IS SELECTED
        // Wait a moment for fields to be populated
        setTimeout(() => {
            // Collect all address data
            const addressData = {
                street: document.getElementById('street_name')?.value || '',
                houseNo: document.getElementById('house_no')?.value || '',
                city: document.getElementById('city')?.value || '',
                province: document.getElementById('province')?.value || '',
                country: document.getElementById('country')?.value || 'Canada',
                postalCode: document.getElementById('property_pin')?.value || '',
                fullAddress: this.input.value
            };
            
            console.log('Dispatching addressSelected event with data:', addressData);
            
            // Dispatch custom event
            this.input.dispatchEvent(new CustomEvent('addressSelected', {
                detail: addressData,
                bubbles: true
            }));
        }, 500); // Small delay to ensure fields are populated
        
    } catch (error) {
        console.error('Error processing address:', error);
        this.parseFromDescription(suggestion);
    }
}
    
async retrieveAddress(id) {
    try {
        const response = await fetch(`${this.baseUrl}/api/address/retrieve?id=${encodeURIComponent(id)}`);
        const data = await response.json();
        
        if (data.success && data.data) {
            this.fillFormFields(data.data);
            // Show success message
            if (data.message) {
                this.showInfo(data.message);
            }
        } else {
            console.error('Retrieve failed:', data);
            
            // Try to parse from the ID as fallback
            const parsedAddress = this.parseAddressFromId(id);
            if (parsedAddress) {
                this.fillFormFields(parsedAddress);
                this.showInfo('Address information extracted from selection. Please verify.');
            } else {
                this.showError(data.message || 'Could not get full address details. Please fill the fields manually.');
            }
        }
    } catch (error) {
        console.error('Error retrieving address details:', error);
        
        // Try to parse from the ID as fallback
        const parsedAddress = this.parseAddressFromId(id);
        if (parsedAddress) {
            this.fillFormFields(parsedAddress);
            this.showInfo('Address information extracted from selection. Please verify.');
        } else {
            this.showError('Could not retrieve address. Please fill the fields manually.');
        }
    }
}

parseAddressFromId(id) {
    try {
        const parts = id.split('|');
        
        if (parts.length < 4) return null;
        
        const address = {
            street: '',
            city: '',
            province: '',
            province_code: '',
            postal_code: '',
            country: 'Canada'
        };
        
        // Parse location part
        const location = parts[3] || '';
        
        // Check if it's a specific address (contains |A|)
        if (id.includes('|A|') && parts.length > 4) {
            const desc = parts[4] || '';
            const descParts = desc.split(',');
            
            if (descParts.length >= 2) {
                address.city = descParts[0].trim();
                
                // Extract province and postal code
                const provincePostal = descParts[1].trim();
                const provinceMatch = provincePostal.match(/^([A-Z]{2})/);
                if (provinceMatch) {
                    address.province_code = provinceMatch[1];
                    address.province = this.mapProvinceCode(provinceMatch[1]);
                }
                
                // Extract postal code
                if (descParts.length >= 3) {
                    address.postal_code = descParts[2].trim();
                }
            }
        }
        
        // Parse street address from location
        if (location.match(/^\d+/)) {
            address.street = location.replace(/[-_]/g, ' ');
        }
        
        return address;
    } catch (e) {
        console.error('Error parsing address from ID:', e);
        return null;
    }
}

mapProvinceCode(code) {
    const provinces = {
        'ON': 'Ontario',
        'QC': 'Quebec',
        'NS': 'Nova Scotia',
        'NB': 'New Brunswick',
        'MB': 'Manitoba',
        'BC': 'British Columbia',
        'PE': 'Prince Edward Island',
        'SK': 'Saskatchewan',
        'AB': 'Alberta',
        'NL': 'Newfoundland and Labrador',
        'NT': 'Northwest Territories',
        'YT': 'Yukon',
        'NU': 'Nunavut'
    };
    return provinces[code] || code;
}
    
    async findSpecificAddresses(suggestion) {
        // Create a more specific search term
        let searchTerm = suggestion.Text;
        if (suggestion.Description) {
            // Extract city from description (format: "City, Province, Postal Code")
            const parts = suggestion.Description.split(',');
            if (parts.length > 0) {
                const city = parts[0].trim();
                searchTerm = `${suggestion.Text}, ${city}`;
            }
        }
        
        try {
            const response = await fetch(`${this.baseUrl}/api/address/find?search=${encodeURIComponent(searchTerm)}&max=20`);
            const data = await response.json();
            
            if (data.success && data.data) {
                const retrieveableAddresses = data.data.filter(addr => 
                    addr.Id.includes('|A|') || addr.Next === 'Retrieve'
                );
                
                if (retrieveableAddresses.length > 0) {
                    this.suggestions = retrieveableAddresses;
                    this.renderSuggestions();
                    this.showSuggestions();
                    this.showInfo(`Found ${retrieveableAddresses.length} specific addresses. Please select one.`);
                } else {
                    // If no specific addresses, try to parse from the original suggestion
                    this.parseFromDescription(suggestion);
                }
            } else {
                this.parseFromDescription(suggestion);
            }
        } catch (error) {
            console.error('Error finding specific addresses:', error);
            this.parseFromDescription(suggestion);
        }
    }
    
    parseFromDescription(suggestion) {
        // Try to extract city and province from the description
        if (suggestion.Description) {
            const parts = suggestion.Description.split(',');
            
            if (parts.length >= 2) {
                // City is usually the first part
                if (this.cityInput && parts[0]) {
                    this.cityInput.value = parts[0].trim();
                }
                
                // Province is usually the second part
                if (this.provinceInput && parts[1]) {
                    let province = parts[1].trim();
                    // Remove postal code if present
                    province = province.replace(/[A-Z0-9]{3}\s?[A-Z0-9]{3}$/, '').trim();
                    this.provinceInput.value = province;
                }
            }
            
            if (this.countryInput) {
                this.countryInput.value = 'Canada';
            }
        }
        
        this.showInfo('Address selected. Please verify the city and province are correct.');
    }
    
    // In _address-autocomplete-js.blade.php, update the fillFormFields method
    fillFormFields(address) {
        if (this.countryInput) {
            this.countryInput.value = address.country || 'Canada';
        }
        
        if (this.provinceInput) {
            this.provinceInput.value = address.province || address.province_code || '';
        }
        
        if (this.cityInput) {
            this.cityInput.value = address.city || '';
        }
        
        if (this.postalCodeInput && address.postal_code) {
            // Format postal code: A1A 1A1
            let postalCode = address.postal_code.toUpperCase();
            if (!postalCode.includes(' ') && postalCode.length === 6) {
                postalCode = postalCode.substr(0, 3) + ' ' + postalCode.substr(3, 3);
            }
            this.postalCodeInput.value = postalCode;
            
            // Trigger input mask validation if available
            if (typeof Inputmask !== 'undefined' && this.postalCodeInput.inputmask) {
                this.postalCodeInput.inputmask.setValue(postalCode);
            }
        }
        
        // PARSE STREET ADDRESS INTO HOUSE NUMBER AND STREET NAME
        // Check for street address in various possible fields
        const streetAddress = address.Line1 || address.Line || address.street || '';
        
        if (streetAddress) {
            console.log('Parsing street address:', streetAddress);
            
            // Try to parse Canadian address format: "123 Main St" or "45A Queen's Park Cres"
            // This regex matches numbers (optionally with letters) at the beginning, followed by the street name
            const match = streetAddress.match(/^(\d+[A-Za-z]?)\s+(.+)$/);
            
            // Get references to house number and street name inputs
            const houseNoInput = document.getElementById('house_no');
            const streetNameInput = document.getElementById('street_name');
       
            if (match && houseNoInput && streetNameInput) {
                // Successfully parsed
               
                const houseNo = match[1];      // "123" or "45A"
                const streetName = match[2];    // "Main St" or "Queen's Park Cres"
                
                console.log('Parsed - House:', houseNo, 'Street:', streetName);
                
                // Set the values
                houseNoInput.value = houseNo;
                streetNameInput.value = streetName;
                
                // Trigger input events to ensure any validation/formatters run
                houseNoInput.dispatchEvent(new Event('input', { bubbles: true }));
                streetNameInput.dispatchEvent(new Event('input', { bubbles: true }));
            } else if (houseNoInput && streetNameInput) {
                // If parsing fails, put the whole address in street name
                console.log('Could not parse house number, using full address as street name');
                streetNameInput.value = streetAddress;
                streetNameInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
        
        // Also check if the address has explicit house number/street fields
        if (address.BuildingNumber) {
            const houseNoInput = document.getElementById('house_no');
            if (houseNoInput) {
                houseNoInput.value = address.BuildingNumber;
                houseNoInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
        
        if (address.StreetName) {
            const streetNameInput = document.getElementById('street_name');
            if (streetNameInput) {
                streetNameInput.value = address.StreetName;
                streetNameInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    }
    
    showError(message) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'error',
                title: 'Address Error',
                text: message,
                timer: 3000,
                showConfirmButton: true
            });
        } else {
            alert(message);
        }
    }
    
    showInfo(message) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'info',
                title: 'Address Info',
                text: message,
                timer: 2000,
                showConfirmButton: false
            });
        }
    }
    
    showSuggestions() {
        this.suggestionsContainer.style.display = 'block';
        this.positionSuggestions();
    }
    
    hideSuggestions() {
        this.suggestionsContainer.style.display = 'none';
        this.selectedIndex = -1;
    }
    
    positionSuggestions() {
        const rect = this.input.getBoundingClientRect();
        const scrollY = window.scrollY || document.documentElement.scrollTop;
        const scrollX = window.scrollX || document.documentElement.scrollLeft;
        
        this.suggestionsContainer.style.top = `${rect.bottom + scrollY}px`;
        this.suggestionsContainer.style.left = `${rect.left + scrollX}px`;
        this.suggestionsContainer.style.width = `${rect.width}px`;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const addressInput = document.getElementById('property_address');
    const countryInput = document.getElementById('property_country');
    const provinceInput = document.getElementById('property_state');
    const cityInput = document.getElementById('property_city');
    const postalCodeInput = document.getElementById('property_pin');
    
    if (addressInput) {
        window.addressAutocomplete = new AddressAutocomplete({
            input: addressInput,
            countryInput: countryInput,
            provinceInput: provinceInput,
            cityInput: cityInput,
            postalCodeInput: postalCodeInput,
            baseUrl: '{{ url("/") }}'
        });
        // add/update by tanmay das 27-10-26: "N Addresses" rows now open the addresses inside them (the old
        // findSpecificAddresses() re-searched the text and usually got groups back), plus the shared blur and
        // browser-autocomplete fixes. The property form has no house/street inputs, so only these four are filled.
        AddressSearch.enhance(window.addressAutocomplete, {
            baseUrl: '{{ url("/") }}',
            suggestionsEl: window.addressAutocomplete.suggestionsContainer,
            fields: { city: 'property_city', province: 'property_state', postalCode: 'property_pin', country: 'property_country' }
        });
    }
});
</script>

<style>
.address-suggestions {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    max-height: 350px;
    overflow-y: auto;
    font-size: 14px;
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

.suggestion-item.loading {
    color: #6c757d;
    font-style: italic;
    text-align: center;
    padding: 20px;
}

.highlight {
    font-weight: 700;
    color: #007bff;
    background-color: #e7f3ff;
    padding: 2px 4px;
    border-radius: 3px;
}
</style>
