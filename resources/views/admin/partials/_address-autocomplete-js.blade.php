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
        // Remove any existing container
        if (this.suggestionsContainer) {
            this.suggestionsContainer.remove();
        }
        
        this.suggestionsContainer = document.createElement('div');
        this.suggestionsContainer.className = 'address-suggestions';
        this.suggestionsContainer.style.cssText = `
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            width: 100%;
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            max-height: 350px;
            overflow-y: auto;
            font-size: 14px;
            z-index: 10000;
            margin-top: 2px;
        `;
        
        // Ensure parent has position relative
        const parent = this.input.parentElement;
        if (getComputedStyle(parent).position === 'static') {
            parent.style.position = 'relative';
        }
        
        parent.appendChild(this.suggestionsContainer);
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
            console.log('Fetching suggestions from:', url);
            
            const response = await fetch(url);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            console.log('Suggestions received:', data);
            
            if (data.success && data.data && data.data.length > 0) {
                this.suggestions = data.data;
                this.renderSuggestions();
            } else {
                this.suggestions = [];
                this.showNoResults();
            }
        } catch (error) {
            console.error('Error fetching address suggestions:', error);
            this.suggestions = [];
            this.showError('Failed to fetch suggestions');
        } finally {
            this.isLoading = false;
        }
    }
    
    showLoading() {
        this.suggestionsContainer.innerHTML = `
            <div class="suggestion-item loading" style="padding: 12px 16px; text-align: center; color: #6c757d;">
                <i class="fas fa-spinner fa-spin mr-2"></i>
                Loading suggestions...
            </div>
        `;
        this.showSuggestions();
    }
    
    showNoResults() {
        this.suggestionsContainer.innerHTML = `
            <div class="suggestion-item" style="padding: 12px 16px; text-align: center; color: #6c757d;">
                No addresses found. Please try a different search.
            </div>
        `;
        this.showSuggestions();
    }
    
    showError(message) {
        this.suggestionsContainer.innerHTML = `
            <div class="suggestion-item" style="padding: 12px 16px; text-align: center; color: #dc3545;">
                <i class="fas fa-exclamation-circle mr-2"></i>
                ${message}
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
            
            html += `
                <div class="suggestion-item ${isSelected ? 'selected' : ''}" 
                     data-index="${index}"
                     data-id="${suggestion.Id || ''}"
                     data-next="${suggestion.Next || ''}"
                     style="padding: 12px 16px; cursor: pointer; border-bottom: 1px solid #f0f0f0; ${isSelected ? 'background-color: #e3f2fd;' : ''}">
                    <div style="font-weight: 600; margin-bottom: 4px; color: #2c3e50;">
                        ${suggestion.Text || ''}
                    </div>
                    <div style="font-size: 12px; color: #6c757d; margin-bottom: 4px;">
                        ${suggestion.Description || ''}
                    </div>
                    <div style="margin-top: 4px;">
                        <span style="display: inline-block; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background-color: ${isRetrievable ? '#d4edda' : '#fff3cd'}; color: ${isRetrievable ? '#155724' : '#856404'};">
                            ${isRetrievable ? '✓ Select' : '🔍 Select to see addresses'}
                        </span>
                    </div>
                </div>
            `;
        });
        
        this.suggestionsContainer.innerHTML = html;
        this.showSuggestions();
        
        // Add click handlers
        this.suggestionsContainer.querySelectorAll('.suggestion-item').forEach(item => {
            item.addEventListener('click', () => {
                const index = parseInt(item.getAttribute('data-index'));
                this.selectSuggestion(this.suggestions[index]);
            });
            
            item.addEventListener('mouseenter', () => {
                const index = parseInt(item.getAttribute('data-index'));
                this.selectedIndex = index;
                this.renderSuggestions();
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
        this.input.value = suggestion.Text;
        this.hideSuggestions();
        
        try {
            // If it's a retrievable address
            if (suggestion.Id && (suggestion.Id.includes('|A|') || suggestion.Next === 'Retrieve')) {
                await this.retrieveAddress(suggestion.Id);
            } else if (suggestion.Id) {
                // Try to parse from description
                this.parseFromDescription(suggestion);
            }
        } catch (error) {
            console.error('Error processing address:', error);
            this.parseFromDescription(suggestion);
        }
    }
    
    async retrieveAddress(id) {
        try {
            console.log('Retrieving address with ID:', id);
            const response = await fetch(`${this.baseUrl}/api/address/retrieve?id=${encodeURIComponent(id)}`);
            const data = await response.json();
            console.log('Retrieved address data:', data);
            
            if (data.success && data.data) {
                this.fillFormFields(data.data);
            } else {
                console.error('Retrieve failed:', data);
            }
        } catch (error) {
            console.error('Error retrieving address details:', error);
        }
    }
    
    parseFromDescription(suggestion) {
        if (suggestion.Description) {
            const parts = suggestion.Description.split(',');
            
            if (parts.length >= 2) {
                if (this.cityInput && parts[0]) {
                    this.cityInput.value = parts[0].trim();
                }
                
                if (this.provinceInput && parts[1]) {
                    let province = parts[1].trim();
                    province = province.replace(/[A-Z0-9]{3}\s?[A-Z0-9]{3}$/, '').trim();
                    this.provinceInput.value = province;
                }
            }
            
            if (this.countryInput) {
                this.countryInput.value = 'Canada';
            }
        }
    }
    
    fillFormFields(address) {
        console.log('Filling form fields with address:', address);
        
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
            let postalCode = address.postal_code.toUpperCase();
            if (!postalCode.includes(' ') && postalCode.length === 6) {
                postalCode = postalCode.substr(0, 3) + ' ' + postalCode.substr(3, 3);
            }
            this.postalCodeInput.value = postalCode;
            
            // Trigger inputmask if available
            if (this.postalCodeInput.inputmask) {
                this.postalCodeInput.inputmask.setValue(postalCode);
            }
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
        
        this.suggestionsContainer.style.top = `${rect.bottom + scrollY}px`;
        this.suggestionsContainer.style.left = `${rect.left}px`;
        this.suggestionsContainer.style.width = `${rect.width}px`;
    }
}
</script>