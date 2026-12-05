<script>
class AddressAutocomplete {
    constructor(options) {
        this.input = options.input;
        this.countrySelect = options.countrySelect;
        this.provinceSelect = options.provinceSelect;
        this.citySelect = options.citySelect;
        this.postalCodeInput = options.postalCodeInput;
        this.baseUrl = options.baseUrl || '{{ url("/") }}';
        
        console.log('Base URL:', this.baseUrl);
        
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
        // Input events
        this.input.addEventListener('input', this.debounce(this.onInput.bind(this), 300));
        this.input.addEventListener('keydown', this.onKeyDown.bind(this));
        this.input.addEventListener('blur', this.onBlur.bind(this));
        this.input.addEventListener('focus', this.onFocus.bind(this));
        
        // Click outside to close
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
            const response = await fetch(`${this.baseUrl}/api/address/find?search=${encodeURIComponent(searchTerm)}`);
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
            
            html += `
                <div class="suggestion-item ${isSelected ? 'selected' : ''}" 
                     data-index="${index}"
                     data-id="${suggestion.Id}">
                    <div class="suggestion-text">${text}</div>
                    ${suggestion.Description ? `<div class="suggestion-description">${suggestion.Description}</div>` : ''}
                </div>
            `;
        });
        
        this.suggestionsContainer.innerHTML = html;
        this.showSuggestions();
        
        // Bind click events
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
            // URL encode the ID to handle special characters like |
            const encodedId = encodeURIComponent(suggestion.Id);
            const response = await fetch(`${this.baseUrl}/api/address/retrieve?id=${encodedId}`);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success && data.data) {
                this.fillFormFields(data.data);
            } else {
                console.error('API returned unsuccessful response:', data);
            }
        } catch (error) {
            console.error('Error retrieving address details:', error);
            // Show a user-friendly error message
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Unable to retrieve address details. Please fill the form manually.',
                });
            }
        }
    }
    
    async fillFormFields(address) {
        console.log('Filling form fields with address data:', address);
        
        // Step 1: Set Country to Canada (ID 1)
        if (this.countrySelect) {
            this.countrySelect.value = '1'; // Canada's ID is 1 based on your SQL
            console.log('Setting country to Canada (ID: 1)');
            
            // Wait a bit for country change to register
            await new Promise(resolve => setTimeout(resolve, 100));
            
            // Trigger change to load provinces
            if (typeof jQuery !== 'undefined') {
                $(this.countrySelect).trigger('change');
            } else {
                this.countrySelect.dispatchEvent(new Event('change'));
            }
            
            // Wait for provinces to load
            await new Promise(resolve => setTimeout(resolve, 500));
            
            // Step 2: Find and select Province by code
            if (this.provinceSelect && address.province_code) {
                console.log('Looking for province with code:', address.province_code);
                
                // Wait a bit more for province dropdown to populate
                await new Promise(resolve => setTimeout(resolve, 200));
                
                // Find province by code (look for data-code attribute or text)
                let provinceOption = null;
                const options = Array.from(this.provinceSelect.options);
                
                // First try to find by data-code attribute
                for (const option of options) {
                    if (option.getAttribute('data-code') && 
                        option.getAttribute('data-code').toUpperCase() === address.province_code.toUpperCase()) {
                        provinceOption = option;
                        break;
                    }
                }
                
                // If not found by data-code, try by text
                if (!provinceOption) {
                    for (const option of options) {
                        if (option.text && option.text.toUpperCase().includes(address.province_code.toUpperCase())) {
                            provinceOption = option;
                            break;
                        }
                    }
                }
                
                // If still not found, try by province name
                if (!provinceOption && address.province) {
                    for (const option of options) {
                        if (option.text && option.text.toUpperCase().includes(address.province.toUpperCase())) {
                            provinceOption = option;
                            break;
                        }
                    }
                }
                
                if (provinceOption) {
                    this.provinceSelect.value = provinceOption.value;
                    console.log('Found province, setting value to:', provinceOption.value);
                    
                    // Trigger change to load cities
                    if (typeof jQuery !== 'undefined') {
                        $(this.provinceSelect).trigger('change');
                    } else {
                        this.provinceSelect.dispatchEvent(new Event('change'));
                    }
                    
                    // Wait for cities to load
                    await new Promise(resolve => setTimeout(resolve, 500));
                    
                    // Step 3: Find and select City
                    if (this.citySelect && address.city) {
                        console.log('Looking for city:', address.city);
                        
                        // Clean city name (remove province/country if included)
                        let cityName = address.city;
                        if (cityName.includes(',')) {
                            cityName = cityName.split(',')[0].trim();
                        }
                        
                        // Wait a bit more for city dropdown to populate
                        await new Promise(resolve => setTimeout(resolve, 300));
                        
                        // Try to find city
                        const cityOptions = Array.from(this.citySelect.options);
                        let cityOption = null;
                        
                        // First try exact match
                        for (const option of cityOptions) {
                            if (option.text && option.text.toLowerCase() === cityName.toLowerCase()) {
                                cityOption = option;
                                break;
                            }
                        }
                        
                        // Then try contains
                        if (!cityOption) {
                            for (const option of cityOptions) {
                                if (option.text && option.text.toLowerCase().includes(cityName.toLowerCase())) {
                                    cityOption = option;
                                    break;
                                }
                            }
                        }
                        
                        // Then try reverse (city name contains option text)
                        if (!cityOption) {
                            for (const option of cityOptions) {
                                if (option.text && cityName.toLowerCase().includes(option.text.toLowerCase())) {
                                    cityOption = option;
                                    break;
                                }
                            }
                        }
                        
                        if (cityOption) {
                            this.citySelect.value = cityOption.value;
                            console.log('Found city, setting value to:', cityOption.value);
                        } else {
                            console.log('City not found in dropdown:', cityName);
                            // Try to add the city
                            this.addOptionToSelect(this.citySelect, cityName, cityName);
                        }
                    }
                } else {
                    console.log('Province not found:', address.province_code, address.province);
                    // Try to add the province
                    this.addOptionToSelect(this.provinceSelect, address.province_code, address.province);
                }
            }
        }
        
        // Fill postal code
        if (this.postalCodeInput && address.postal_code) {
            this.postalCodeInput.value = address.postal_code;
            
            // Trigger input mask validation
            if (typeof Inputmask !== 'undefined') {
                $(this.postalCodeInput).trigger('complete');
            }
        }
    }
    
    addOptionToSelect(selectElement, value, text) {
        if (!selectElement || !text) return;
        
        const option = document.createElement('option');
        option.value = value;
        option.text = text;
        selectElement.add(option);
        selectElement.value = value;
    }

    
    findOptionByAttribute(selectElement, attribute, value) {
        if (!selectElement || !value) return null;
        
        const options = Array.from(selectElement.options);
        return options.find(option => 
            option.getAttribute(attribute) && 
            option.getAttribute(attribute).toLowerCase() === value.toLowerCase()
        );
    }
    
    findOptionByText(selectElement, searchText) {
        if (!selectElement || !searchText) return null;
        
        const options = Array.from(selectElement.options);
        return options.find(option => 
            option.text.toLowerCase().includes(searchText.toLowerCase())
        );
    }
    
    findCityByName(cityName) {
        if (!this.citySelect || !cityName) return null;
        
        const options = Array.from(this.citySelect.options);
        
        // Clean city name (remove common suffixes)
        const cleanCityName = cityName.toLowerCase()
            .replace(/\(.*\)/, '') // Remove anything in parentheses
            .replace(/\s+$/, '')   // Remove trailing spaces
            .trim();
        
        // First try exact match
        const exactMatch = options.find(option => 
            option.text.toLowerCase().trim() === cleanCityName
        );
        if (exactMatch) return exactMatch;
        
        // Then try contains
        return options.find(option => 
            option.text.toLowerCase().includes(cleanCityName) ||
            cleanCityName.includes(option.text.toLowerCase())
        );
    }
    
    findCityByFuzzyMatch(cityName) {
        if (!this.citySelect || !cityName) return null;
        
        const options = Array.from(this.citySelect.options);
        const cleanCityName = cityName.toLowerCase().replace(/\(.*\)/, '').trim();
        
        // Try common variations
        for (const option of options) {
            const optionText = option.text.toLowerCase();
            
            // Check if option contains city name or city name contains option
            if (optionText.includes(cleanCityName) || cleanCityName.includes(optionText)) {
                return option;
            }
            
            // Check for partial matches (for multi-word cities)
            const cityWords = cleanCityName.split(/\s+/);
            const optionWords = optionText.split(/\s+/);
            
            // If any word matches
            if (cityWords.some(word => optionWords.includes(word)) ||
                optionWords.some(word => cityWords.includes(word))) {
                return option;
            }
        }
        
        return null;
    }
    
    async triggerChangeAndWait(element) {
        if (!element) return;
        
        return new Promise(resolve => {
            // Trigger change
            if (typeof jQuery !== 'undefined') {
                $(element).trigger('change');
            } else {
                element.dispatchEvent(new Event('change'));
            }
            
            // Wait a bit for AJAX to load
            setTimeout(resolve, 200);
        });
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

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    const addressInput = document.getElementById('property_address');
    const countrySelect = document.getElementById('property_country');
    const provinceSelect = document.getElementById('property_state');
    const citySelect = document.getElementById('property_city');
    const postalCodeInput = document.getElementById('property_pin');
    
    if (addressInput) {
        window.addressAutocomplete = new AddressAutocomplete({
            input: addressInput,
            countrySelect: countrySelect,
            provinceSelect: provinceSelect,
            citySelect: citySelect,
            postalCodeInput: postalCodeInput
        });
    }
});
</script>
