<style>
.upload-tile {
    border: 2px dashed #e2e8f0;
    border-radius: 12px;
    background: #fafbff;
    transition: all .15s ease;
}
.upload-drop {
    display: block;
    padding: 30px;
    text-align: center;
    cursor: pointer;
    position: relative;
}
.upload-drop:hover {
    background: #f1f5ff;
    border-radius: 12px;
}
.upload-icon {
    font-size: 32px;
    color: #7480ff;
    margin-bottom: 6px;
    display: block;
}
.upload-help strong {
    display: block;
    margin-bottom: 5px;
}
.upload-input {
    position: absolute;
    inset: 0;
    opacity: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
}
</style>
<div class="row">
  <div class="col-md-12">
    <div class="row">

      <div class="col-md-3 mb-3">
        <label class="small text-muted req" for="property_title">Name of Property</label>
        <input id="property_title" type="text" name="property_title" class="form-control"
               placeholder="E.g., Sunny 2BR Basement"
               value="{{ old('property_title', $property->property_title ?? '') }}"
               required aria-required="true">
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted req" for="property_type">Property Type</label>
        <select id="property_type" name="property_type" class="form-control"
                required aria-required="true">
          <option value="" disabled {{ old('property_type', $property->property_type ?? '') ? '' : 'selected' }}>Select a type</option>
          @foreach ($propertyTypearray as $val)
            <option value="{{ $val }}" {{ (old('property_type', $property->property_type ?? '') == $val) ? 'selected' : '' }}>{{ $val }}</option>
          @endforeach
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted req" for="property_price">Monthly Rent (CAD$)</label>
        <input id="property_price" 
               type="number" 
               step="0.01" 
               min="0" 
               name="property_price" 
               class="form-control"
               placeholder="Property rent per month"
               value="{{ old('property_price', $property->property_price ?? '') }}"
               required 
               aria-required="true">
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted req" for="available_from">
          Property Available From
        </label>
        <input
          id="available_from"
          type="date"
          min="{{ now()->format('Y-m-d') }}"
          name="available_from"
          class="form-control"
          value="{{ old('available_from', isset($property->available_from) ? \Carbon\Carbon::parse($property->available_from)->format('Y-m-d') : '') }}"
          required
          aria-required="true"
        >
        {{-- add/update by tanmay das 18-07-26 --}}
        <input type="hidden" id="available_from_tz" name="available_from_tz">
      </div>

    <div class="col-md-3 mb-3">
          <label class="small text-muted req" for="property_address">
              <i class="fas fa-search-location mr-1"></i> Address Search
          </label>
          <input id="property_address" type="text" name="property_address" class="form-control"
                 placeholder="Start typing address (e.g., 123 Main St, Toronto)"
                 value="{{ old('property_address', $property->property_address ?? '') }}"
                 required aria-required="true"
                 autocomplete="off">
          <small class="form-text text-muted">
              <i class="fas fa-info-circle"></i> Type address and select from suggestions
          </small>
      </div>  

<div class="col-md-2 mb-3">
    <label class="small text-muted req" for="property_country">Country</label>
    <input id="property_country" type="text" name="property_country" class="form-control"
           placeholder="Country"
           value="{{ old('property_country', $property->property_country ?? 'Canada') }}"
           required aria-required="true">
</div>

<div class="col-md-2 mb-3">
    <label class="small text-muted req" for="property_state">Province</label>
    <input id="property_state" type="text" name="property_state" class="form-control"
           placeholder="Province/State"
           value="{{ old('property_state', $property->property_state ?? '') }}"
           required aria-required="true">
</div>

<div class="col-md-3 mb-3">
    <label class="small text-muted req" for="property_city">City</label>
    <input id="property_city" type="text" name="property_city" class="form-control"
           placeholder="City"
           value="{{ old('property_city', $property->property_city ?? '') }}"
           required aria-required="true">
</div>

<div class="col-md-2 mb-3">
          <label class="small text-muted req" for="property_pin">Postal Code</label>
          <input id="property_pin" type="text" name="property_pin" class="form-control postal-format"
                 placeholder="e.g., L1N 0J5"
                 value="{{ old('property_pin', $property->property_pin ?? '') }}"
                 required aria-required="true"
                 pattern="^[A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d$"
                 title="Enter a valid Canadian postal code (e.g., L1N 0J5)">
          <div class="invalid-feedback">
              Please enter a valid Canadian postal code in the format <strong>L1N 0J5</strong>.
          </div>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted req" for="house_type">House Type</label>
        <select id="house_type" name="house_type" class="form-control select2" required aria-required="true">
          <option value="" disabled {{ old('house_type', $property->house_type ?? '') ? '' : 'selected' }}>Select</option>
          @foreach ($housetypeoptions as $val)
            <option value="{{ $val }}" {{ (old('house_type', $property->house_type ?? '') == $val) ? 'selected' : '' }}>{{ $val }}</option>
          @endforeach
        </select>
      </div>

      

      

      <div class="col-md-3 mb-3">
        <label class="small text-muted req" for="no_of_bedrooms">Bedrooms</label>
        <select id="no_of_bedrooms" name="no_of_bedrooms" class="form-control select2" required aria-required="true">
          <option value="" disabled {{ old('no_of_bedrooms', $property->no_of_bedrooms ?? '') ? '' : 'selected' }}>No of Bedrooms</option>
          @foreach ($numberarray as $n)
            <option value="{{ $n }}" {{ (old('no_of_bedrooms', $property->no_of_bedrooms ?? '') == $n) ? 'selected' : '' }}>{{ $n }}</option>
          @endforeach
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted req" for="no_of_washrooms">Washrooms</label>
        <select id="no_of_washrooms" name="no_of_washrooms" class="form-control select2" required aria-required="true">
          <option value="" disabled {{ old('no_of_washrooms', $property->no_of_washrooms ?? '') ? '' : 'selected' }}>No of Washrooms</option>
          @foreach ($numberarray as $n)
            <option value="{{ $n }}" {{ (old('no_of_washrooms', $property->no_of_washrooms ?? '') == $n) ? 'selected' : '' }}>{{ $n }}</option>
          @endforeach
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted" for="parking_type">Parking</label>
        <select id="parking_type" name="parking_type" class="form-control select2">
          <option value="" disabled {{ old('parking_type', $property->parking_type ?? '') ? '' : 'selected' }}>Select Parking</option>
          <option value="none" {{ old('parking_type', $property->parking_type ?? '') == 'none' ? 'selected' : '' }}>No Parking</option>
          <option value="one" {{ old('parking_type', $property->parking_type ?? '') == 'one' ? 'selected' : '' }}>1 Parking</option>
          <option value="two" {{ old('parking_type', $property->parking_type ?? '') == 'two' ? 'selected' : '' }}>2 Parking</option>
          <option value="street" {{ old('parking_type', $property->parking_type ?? '') == 'street' ? 'selected' : '' }}>Street Parking</option>
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted" for="pet_friendly">Pet Friendly</label>
        <select id="pet_friendly" name="pet_friendly" class="form-control select2">
          <option value="" disabled {{ old('pet_friendly', $property->pet_friendly ?? '') === null ? 'selected' : '' }}>Select</option>
          <option value="1" {{ old('pet_friendly', $property->pet_friendly ?? '') == 1 ? 'selected' : '' }}>Yes</option>
          <option value="0" {{ old('pet_friendly', $property->pet_friendly ?? '') === '0' ? 'selected' : '' }}>No</option>
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted" for="smoking_vaping">On Premise Smoking / Vaping</label>
        <select id="smoking_vaping" name="smoking_vaping" class="form-control select2">
          <option value="" disabled {{ old('smoking_vaping', $property->smoking_vaping ?? '') ? '' : 'selected' }}>Select</option>
          <option value="allowed" {{ old('smoking_vaping', $property->smoking_vaping ?? '') == 'allowed' ? 'selected' : '' }}>Allowed</option>
          <option value="not_allowed" {{ old('smoking_vaping', $property->smoking_vaping ?? '') == 'not_allowed' ? 'selected' : '' }}>Not Allowed</option>
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted" for="wifi_included">Wi-Fi Included</label>
        <select id="wifi_included" name="wifi_included" class="form-control select2">
          <option value="" disabled {{ old('wifi_included', $property->wifi_included ?? '') === null ? 'selected' : '' }}>Select</option>
          <option value="1" {{ old('wifi_included', $property->wifi_included ?? '') == 1 ? 'selected' : '' }}>Yes</option>
          <option value="0" {{ old('wifi_included', $property->wifi_included ?? '') === '0' ? 'selected' : '' }}>No</option>
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted" for="utilities_type">Utilities</label>
        <select id="utilities_type" name="utilities_type" class="form-control select2">
          <option value="" disabled {{ old('utilities_type', $property->utilities_type ?? '') ? '' : 'selected' }}>Select Utilities</option>
          <option value="included" {{ old('utilities_type', $property->utilities_type ?? '') == 'included' ? 'selected' : '' }}>Included</option>
          <option value="one_third" {{ old('utilities_type', $property->utilities_type ?? '') == 'one_third' ? 'selected' : '' }}>One third on the actual invoices</option>
          <option value="as_agreed" {{ old('utilities_type', $property->utilities_type ?? '') == 'as_agreed' ? 'selected' : '' }}>As agreed on the agreement</option>
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted" for="washing_machine">Washing Machine</label>
        <select id="washing_machine" name="washing_machine" class="form-control select2">
          <option value="" disabled {{ old('washing_machine', $property->washing_machine ?? '') ? '' : 'selected' }}>Select</option>
          @foreach ($washingMachinearray as $val)
            <option value="{{ $val }}" {{ (old('washing_machine', $property->washing_machine ?? '') == $val) ? 'selected' : '' }}>
              {{ ucfirst($val) }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted" for="separate_entrance">Separate Entrance</label>
        <select id="separate_entrance" name="separate_entrance" class="form-control select2">
          <option value="" disabled {{ old('separate_entrance', $property->separate_entrance ?? '') ? '' : 'selected' }}>Select</option>
          @foreach ($separateEntarray as $key => $val)
            <option value="{{ $key }}" {{ (old('separate_entrance', $property->separate_entrance ?? '') == $key) ? 'selected' : '' }}>
              {{ $val }}
            </option>
          @endforeach
        </select>
      </div>

      {{-- add/update by tanmay das 20-08-26: description is now required, 50-5000 characters --}}
      <div class="col-md-12 mb-3">
        <label class="small text-muted" for="property_description">
          Property Description <span class="text-danger">*</span>
        </label>
        <textarea id="property_description" name="property_description"
                  class="form-control @error('property_description') is-invalid @enderror" rows="4"
                  required minlength="50" maxlength="5000"
                  aria-describedby="property_description_help"
                  placeholder="A short description that highlights the best parts of this property.">{{ old('property_description', $property->property_description ?? '') }}</textarea>
        <small class="text-muted d-block mt-1" id="property_description_help">
          Minimum <strong>50</strong> characters, maximum <strong>5000</strong> characters.
          <span id="property_description_counter" aria-live="polite">&mdash; 0 / 5000</span>
        </small>
        @error('property_description')
          <div class="text-danger small">{{ $message }}</div>
        @enderror
      </div>

      {{-- add/update by tanmay das 06-11-26: agreement and property tax side by side (was full width); the extra red * was
           a duplicate of the one .req already adds --}}
      <div class="col-md-6 mb-3">
    <label class="small text-muted req" for="agreement_file">
        Upload Agreement
    </label>
    
    @if(isset($property) && $property->agreement_file_path)
        <div class="mb-2">
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-file-pdf mr-2"></i>
                    <strong>Current Agreement:</strong> 
                    {{ $property->agreement_original_name ?? 'Agreement File' }}
                    @if($property->agreement_file_exists)
                    <a href="{{ $property->agreement_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary doc-view-btn"><i class="fas fa-file-pdf mr-1"></i> View Agreement</a>
                    @else
                        <span class="text-muted small ml-1">(file not available — please upload it again)</span>
                    @endif
                </div>
                <div class="form-check">
                    <input type="checkbox" name="remove_agreement" id="remove_agreement" 
                           class="form-check-input" value="1">
                    <label class="form-check-label text-danger" for="remove_agreement">
                        Remove existing agreement
                    </label>
                </div>
            </div>
        </div>
    @endif
    
    <div class="upload-tile">
        <label class="upload-drop">
            <i class="fas fa-file-upload upload-icon"></i>
            <div class="upload-help">
                <strong>Click to upload</strong> or drag & drop
                <div class="text-muted">PDF only (Max 5MB)</div>
            </div>
            <input type="file" 
                   name="agreement_file" 
                   id="agreement_file"
                   class="upload-input" 
                   accept=".pdf"
                   {{ !isset($property) || !$property->agreement_file_path ? 'required' : '' }}>
        </label>
    </div>
    <small class="form-text text-muted">
        <i class="fas fa-info-circle"></i> 
        Please upload the standard lease agreement template. This will be visible to tenants before they apply.
    </small>
    @error('agreement_file')
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
</div>

    {{-- add/update by tanmay das 06-11-26: property tax document, beside the agreement. PDF only; tenants and admin can view it. --}}
    <div class="col-md-6 mb-3">
    <label class="small text-muted req" for="property_tax_file">
        Upload Property Tax Bill
    </label>

    @if(isset($property) && $property->property_tax_file_path)
        <div class="mb-2">
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-file-pdf mr-2"></i>
                    <strong>Current Property Tax Bill:</strong>
                    {{ $property->property_tax_original_name ?? 'Property Tax Bill' }}
                    @if($property->property_tax_file_exists)
                    <a href="{{ $property->property_tax_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary doc-view-btn"><i class="fas fa-file-pdf mr-1"></i> View Property Tax Bill</a>
                    @else
                        <span class="text-muted small ml-1">(file not available — please upload it again)</span>
                    @endif
                </div>
                <div class="form-check">
                    <input type="checkbox" name="remove_property_tax" id="remove_property_tax" class="form-check-input" value="1">
                    <label class="form-check-label text-danger" for="remove_property_tax">
                        Remove existing file
                    </label>
                </div>
            </div>
        </div>
    @endif

    <div class="upload-tile">
        <label class="upload-drop">
            <i class="fas fa-file-invoice-dollar upload-icon"></i>
            <div class="upload-help">
                <strong>Click to upload</strong> or drag & drop
                <div class="text-muted">PDF only (Max 5MB)</div>
            </div>
            <input type="file"
                   name="property_tax_file"
                   id="property_tax_file"
                   class="upload-input"
                   accept=".pdf,application/pdf"
                   {{ empty($property?->exists) ? 'required' : '' }}>
        </label>
    </div>
    <small class="form-text text-muted">
        <i class="fas fa-info-circle"></i>
        Please upload the latest property tax bill for this property. Tenants and AssuredRent can view it.
    </small>
    @error('property_tax_file')
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
</div>

    </div>
  </div>
</div>
<script>
document.getElementById('property_price')?.addEventListener('blur', function() {
  if (this.value) {
    this.value = parseFloat(this.value).toFixed(2);
  }
});
</script>
<script>
// add/update by tanmay das 18-07-26
(function () {
  var tzInput = document.getElementById('available_from_tz');
  if (!tzInput) return;

  function stampTimezone() {
    try {
      var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
      if (tz) tzInput.value = tz;
    } catch (e) {
      console.warn('Could not detect browser timezone:', e);
    }
  }

  stampTimezone();

  // Safety net: re-stamp right before submit in case the field was reset
  // or the page was restored from bfcache without re-running this script.
  var form = tzInput.closest('form');
  if (form) {
    form.addEventListener('submit', stampTimezone);
  }
})();
</script>
<script>

// add/update by tanmay das 06-11-26: same file-name preview for the property tax upload
['agreement_file', 'property_tax_file'].forEach(function (id) { document.getElementById(id)?.addEventListener('change', function(e) {
    const label = this.closest('.upload-drop');
    const helpDiv = label.querySelector('.upload-help');
    if (this.files && this.files[0]) {
        helpDiv.innerHTML = `<strong>${this.files[0].name}</strong>
                             <div class="text-muted">Ready to upload (${(this.files[0].size / 1024 / 1024).toFixed(2)} MB)</div>`;
    } else if (!this.hasAttribute('required') || !this.value) {
        helpDiv.innerHTML = `<strong>Click to upload</strong> or drag & drop
                             <div class="text-muted">PDF only (Max 5MB)</div>`;
    }
}); });
</script>

{{-- add/update by tanmay das 20-08-26: live character counter for Property Description --}}
<script>
(function () {
  var box = document.getElementById('property_description');
  var out = document.getElementById('property_description_counter');
  if (!box || !out) return;

  var MIN = 50, MAX = 5000;

  function update() {
    var len = box.value.trim().length;
    out.textContent = '\u2014 ' + len + ' / ' + MAX;
    var tooShort = len > 0 && len < MIN;
    out.classList.toggle('text-danger', tooShort);
    out.classList.toggle('text-muted', !tooShort);
  }

  box.addEventListener('input', update);
  update();
})();
</script>
