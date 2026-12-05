
<div class="row">
  <div class="col-md-12">
    <div class="row">

      <div class="col-md-4 mb-3">
        <label class="small text-muted req" for="property_title">Name of Property</label>
        <input id="property_title" type="text" name="property_title" class="form-control"
               placeholder="E.g., Sunny 2BR Basement"
               value="{{ old('property_title', $property->property_title ?? '') }}"
               required aria-required="true">
      </div>

      <div class="col-md-4 mb-3">
        <label class="small text-muted req" for="property_type">Property Type</label>
        <select id="property_type" name="property_type" class="form-control"
                required aria-required="true">
          <option value="" disabled {{ old('property_type', $property->property_type ?? '') ? '' : 'selected' }}>Select a type</option>
          @foreach ($propertyTypearray as $val)
            <option value="{{ $val }}" {{ (old('property_type', $property->property_type ?? '') == $val) ? 'selected' : '' }}>{{ $val }}</option>
          @endforeach
        </select>
      </div>

      <div class="col-md-4 mb-3">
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
      </div>


      <div class="col-md-3 mb-3">
        <label class="small text-muted req" for="property_country">Country</label>
        <select id="property_country" name="property_country" class="form-control select2"
                required aria-required="true">
          <option value="">-- Select Country --</option>
          @foreach ($countries as $country)
            <option value="{{ $country->id }}" {{ (old('property_country', $property->property_country ?? '') == $country->id) ? 'selected' : '' }}>
              {{ $country->name }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted req" for="property_state">Province</label>
        <select id="property_state" name="property_state" class="form-control select2"
                required aria-required="true">
          <option value="">-- Select Province --</option>
          @foreach ($Provinces as $province)
            <option value="{{ $province->id }}" {{ (old('property_state', $property->property_state ?? '') == $province->id) ? 'selected' : '' }}>
              {{ $province->name }}
            </option>
          @endforeach
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted req" for="property_city">City</label>
        <select id="property_city" name="property_city" class="form-control select2"
                required aria-required="true">
          <option value="">-- Select City --</option>
          @foreach ($Cities as $City)
            <option value="{{ $City->id }}" {{ (old('property_city', $property->property_city ?? '') == $City->id) ? 'selected' : '' }}>
              {{ $City->name }}
            </option>
          @endforeach
        </select>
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

      <div class="col-md-4 mb-3">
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


      {{-- Postal code field --}}
      <div class="col-md-3 mb-3">
          <label class="small text-muted req" for="property_pin">Postal Code</label>
          <input id="property_pin" type="text" name="property_pin" class="form-control postal-format"
                 placeholder="e.g., L1N 0J5"
                 value="{{ old('property_pin', $property->property_pin ?? '') }}"
                 required aria-required="true"
                 pattern="^[A-Z]\d[A-Z]\s\d[A-Z]\d$"
                 title="Enter a valid Canadian postal code (e.g., L1N 0J5)">
          <div class="invalid-feedback">
              Please enter a valid Canadian postal code in the format <strong>L1N 0J5</strong>.
          </div>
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

      {{-- ===== Additional Facilities ===== --}}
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
          <option value="0" {{ old('pet_friendly', $property->pet_friendly ?? '') === 0 ? 'selected' : '' }}>No</option>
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
          <option value="0" {{ old('wifi_included', $property->wifi_included ?? '') === 0 ? 'selected' : '' }}>No</option>
        </select>
      </div>

      <div class="col-md-3 mb-3">
        <label class="small text-muted" for="utilities_type">Utilities</label>
        <select id="utilities_type" name="utilities_type" class="form-control select2">
          <option value="" disabled {{ old('utilities_type', $property->utilities_type ?? '') ? '' : 'selected' }}>Select Utilities</option>
          <option value="included" {{ old('utilities_type', $property->utilities_type ?? '') == 'included' ? 'selected' : '' }}>Included</option>
          <option value="one_third" {{ old('utilities_type', $property->utilities_type ?? '') == 'one_third' ? 'selected' : '' }}>One third on the actual invoices</option>
          <option value="as_agreed" {{ old('utilities_type', $property->utilities_type ?? '') == 'as_agreed' ? 'selected' : '' }}>As agreed on the agreemen</option>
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

      

      <div class="col-md-12 mb-3">
        <label class="small text-muted" for="property_description">Property Description</label>
        <textarea id="property_description" name="property_description" class="form-control" rows="4"
                  placeholder="A short description that highlights the best parts of this property.">{{ old('property_description', $property->property_description ?? '') }}</textarea>
      </div>

    </div>
  </div>
</div>
<script>
document.getElementById('property_price').addEventListener('blur', function() {
  if (this.value) {
    this.value = parseFloat(this.value).toFixed(2);
  }
});
</script>