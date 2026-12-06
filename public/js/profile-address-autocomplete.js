// public/js/profile-address-autocomplete.js

class ProfileAddressAutocomplete {
    constructor(options) {
        this.input = options.input;
        this.countryInput = options.countryInput;
        this.provinceInput = options.provinceInput;
        this.cityInput = options.cityInput;
        this.houseNoInput = options.houseNoInput;
        this.streetNameInput = options.streetNameInput;
        this.baseUrl = options.baseUrl || window.location.origin;
        
        this.suggestionsContainer = null;
        this.selectedIndex = -1;
        
        this.init();
    }
    
    init() {
        this.createContainer();
        this.bindEvents();
    }
    
    createContainer() {
        // Remove existing container if any
        if (this.suggestionsContainer) {
            this.suggestionsContainer.remove();
        }
        
        this.suggestionsContainer = document.createElement('div');
        this.suggestionsContainer.className = 'profile-address-suggestions';
        this.suggestionsContainer.style.cssText = `
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            max-height: 250px;
            overflow-y: auto;
            z-index: 99999;
            margin-top: 2px;
        `;
        
        // Make sure parent has position relative
        const parent = this.input.parentElement;
        if (getComputedStyle(parent).position === 'static') {
            parent.style.position = 'relative';
        }
        
        parent.appendChild(this.suggestionsContainer);
    }
    
    bindEvents() {
        // Input events
        this.input.addEventListener('input', (e) => this.onInput(e));
        this.input.addEventListener('keydown', (e) => this.onKeyDown(e));
        this.input.addEventListener('blur', () => this.hideSuggestions());
        
        // Click outside to close
        document.addEventListener('click', (e) => {
            if (!this.input.contains(e.target) && !this.suggestionsContainer.contains(e.target)) {
                this.hideSuggestions();
            }
        });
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
        if (!this.suggestionsContainer.children.length) return;
        
        const items = this.suggestionsContainer.children;
        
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
                if (this.selectedIndex >= 0) {
                    items[this.selectedIndex].click();
                }
                break;
                
            case 'Escape':
                this.hideSuggestions();
                break;
        }
    }
    
    highlightItem() {
        const items = this.suggestionsContainer.children;
        Array.from(items).forEach((item, index) => {
            if (index === this.selectedIndex) {
                item.style.backgroundColor = '#e3f2fd';
            } else {
                item.style.backgroundColor = '';
            }
        });
    }
    
    async fetchSuggestions(searchTerm) {
        try {
            const response = await fetch(`${this.baseUrl}/api/address/find?search=${encodeURIComponent(searchTerm)}`);
            const data = await response.json();
            
            if (data.success && data.data && data.data.length > 0) {
                this.renderSuggestions(data.data);
            } else {
                this.suggestionsContainer.innerHTML = '<div style="padding: 10px; text-align: center;">No addresses found</div>';
                this.showSuggestions();
            }
        } catch (error) {
            console.error('Error:', error);
            this.suggestionsContainer.innerHTML = '<div style="padding: 10px; text-align: center; color: red;">Error loading addresses</div>';
            this.showSuggestions();
        }
    }
    
    renderSuggestions(suggestions) {
        let html = '';
        
        suggestions.forEach((suggestion, index) => {
            const isRetrievable = suggestion.Id && (suggestion.Id.includes('|A|') || suggestion.Next === 'Retrieve');
            const badgeColor = isRetrievable ? '#d4edda' : '#fff3cd';
            const badgeText = isRetrievable ? '#155724' : '#856404';
            const badgeLabel = isRetrievable ? 'Select' : 'Refine';
            
            html += `
                <div class="suggestion-item" data-index="${index}" data-id="${suggestion.Id || ''}" data-text="${suggestion.Text || ''}" data-description="${suggestion.Description || ''}" style="padding: 10px; cursor: pointer; border-bottom: 1px solid #eee;">
                    <div style="font-weight: 600;">${suggestion.Text || ''}</div>
                    <div style="font-size: 12px; color: #666;">${suggestion.Description || ''}</div>
                    <div style="margin-top: 4px;">
                        <span style="background: ${badgeColor}; color: ${badgeText}; padding: 2px 6px; border-radius: 3px; font-size: 11px;">${badgeLabel}</span>
                    </div>
                </div>
            `;
        });
        
        this.suggestionsContainer.innerHTML = html;
        
        // Add click handlers directly
        this.suggestionsContainer.querySelectorAll('.suggestion-item').forEach(item => {
            item.addEventListener('mousedown', (e) => {
                e.preventDefault(); // Prevent blur
                const id = item.dataset.id;
                const text = item.dataset.text;
                const description = item.dataset.description;
                
                this.input.value = text;
                this.hideSuggestions();
                
                if (id && id.includes('|A|')) {
                    this.retrieveAddress(id);
                } else {
                    this.parseDescription(description);
                }
            });
            
            item.addEventListener('mouseenter', () => {
                item.style.backgroundColor = '#f8f9fa';
            });
            
            item.addEventListener('mouseleave', () => {
                item.style.backgroundColor = '';
            });
        });
        
        this.showSuggestions();
    }
    
    async retrieveAddress(id) {
        try {
            const response = await fetch(`${this.baseUrl}/api/address/retrieve?id=${encodeURIComponent(id)}`);
            const data = await response.json();
            
            if (data.success && data.data) {
                this.fillAddress(data.data);
            }
        } catch (error) {
            console.error('Error retrieving address:', error);
        }
    }
    
    parseDescription(description) {
        if (!description) return;
        
        const parts = description.split(',');
        
        if (parts.length >= 2) {
            if (this.cityInput) this.cityInput.value = parts[0].trim();
            if (this.provinceInput) {
                let province = parts[1].trim();
                province = province.replace(/[A-Z0-9]{3}\s?[A-Z0-9]{3}$/, '').trim();
                this.provinceInput.value = province;
            }
        }
        
        if (this.countryInput) this.countryInput.value = 'Canada';
    }
    
    fillAddress(address) {
        console.log('Filling address:', address);
        
        if (this.countryInput) {
            this.countryInput.value = address.country || 'Canada';
        }
        
        if (this.provinceInput) {
            this.provinceInput.value = address.province || address.Province || address.ProvinceName || '';
        }
        
        if (this.cityInput) {
            this.cityInput.value = address.city || address.City || '';
        }
        
        // Handle street address - split into house number and street name
        if (this.houseNoInput && this.streetNameInput && address.street) {
            const street = address.street || address.Line1 || 
                          (address.BuildingNumber && address.Street ? 
                           `${address.BuildingNumber} ${address.Street}` : '');
            
            // Try to split street into house number and street name
            const match = street.match(/^(\d+[A-Za-z]?)\s+(.+)$/);
            if (match) {
                this.houseNoInput.value = match[1];
                this.streetNameInput.value = match[2];
            } else {
                this.streetNameInput.value = street;
            }
        }
    }
    
    showSuggestions() {
        this.suggestionsContainer.style.display = 'block';
        this.selectedIndex = -1;
    }
    
    hideSuggestions() {
        this.suggestionsContainer.style.display = 'none';
    }
}