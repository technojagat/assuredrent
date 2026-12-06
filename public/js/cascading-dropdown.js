/**
 * Cascading Dropdown for Country -> Province -> City
 * Usage: Add class "cascading-dropdown" to your form and data attributes:
 * data-country="#country_id" data-province="#province_id" data-city="#city_id"
 * data-base-url="{{ url('/') }}"
 * 
 * For edit forms, also add:
 * data-initial-country="country_id" data-initial-province="province_id" data-initial-city="city_id"
 */
class CascadingDropdown {
    constructor(element) {
        this.form = element;
        this.countrySelect = $(element).find(element.dataset.country || '#country_id');
        this.provinceSelect = $(element).find(element.dataset.province || '#province_id');
        this.citySelect = $(element).find(element.dataset.city || '#city_id');
        
        // Get base URL from data attribute or use default
        this.baseUrl = element.dataset.baseUrl || window.location.origin;
        
        this.initialCountry = element.dataset.initialCountry || '';
        this.initialProvince = element.dataset.initialProvince || '';
        this.initialCity = element.dataset.initialCity || '';
        
        this.init();
    }
    
    init() {
        this.bindEvents();
        this.initializeValues();
    }
    
    bindEvents() {
        // Country change event
        this.countrySelect.on('change', (e) => {
            this.loadProvinces(e.target.value);
        });
        
        // Province change event
        this.provinceSelect.on('change', (e) => {
            this.loadCities(e.target.value);
        });
    }
    
    initializeValues() {
        // If we have initial country, load its provinces
        if (this.initialCountry) {
            this.loadProvinces(this.initialCountry, true);
        }
    }
    
    loadProvinces(countryId, isInitialLoad = false) {
        if (!countryId) {
            this.provinceSelect.html('<option value="">-- Select Province --</option>');
            this.citySelect.html('<option value="">-- Select City --</option>');
            return;
        }
        
        this.provinceSelect.html('<option value="">Loading...</option>');
        this.citySelect.html('<option value="">-- Select City --</option>');
        
        // Use baseUrl in the AJAX call
        $.get(`${this.baseUrl}/get-provinces/${countryId}`, (data) => {
            let options = '<option value="">-- Select Province --</option>';
            $.each(data, (index, province) => {
                let selected = '';
                if (isInitialLoad && province.id == this.initialProvince) {
                    selected = 'selected';
                }
                options += `<option value="${province.id}" ${selected}>${province.name}</option>`;
            });
            this.provinceSelect.html(options);
            
            // If we have initial province on initial load, load its cities
            if (isInitialLoad && this.initialProvince) {
                this.loadCities(this.initialProvince, true);
            }
        }).fail(() => {
            this.provinceSelect.html('<option value="">Error loading provinces</option>');
        });
    }
    
    loadCities(provinceId, isInitialLoad = false) {
        if (!provinceId) {
            this.citySelect.html('<option value="">-- Select City --</option>');
            return;
        }
        
        this.citySelect.html('<option value="">Loading...</option>');
        
        // Use baseUrl in the AJAX call
        $.get(`${this.baseUrl}/get-cities/${provinceId}`, (data) => {
            let options = '<option value="">-- Select City --</option>';
            $.each(data, (index, city) => {
                let selected = '';
                if (isInitialLoad && city.id == this.initialCity) {
                    selected = 'selected';
                }
                options += `<option value="${city.id}" ${selected}>${city.name}</option>`;
            });
            this.citySelect.html(options);
        }).fail(() => {
            this.citySelect.html('<option value="">Error loading cities</option>');
        });
    }
}

// Auto-initialize all forms with cascading-dropdown class
$(document).ready(function() {
    $('.cascading-dropdown').each(function() {
        new CascadingDropdown(this);
    });
});