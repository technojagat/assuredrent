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

    /* add/update by tanmay das 27-10-26: heading over a group's address list */
    .suggestion-group-head {
        padding: 8px 14px;
        font-size: 12px;
        font-weight: 600;
        color: #1C2E4A;
        background: #eef6ff;
        border-bottom: 1px solid #dbe7f5;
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

    .spc-cheader {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .spc-cheader h4 {
        color: white;
        margin: 0;
    }

    .form-section {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
        border: 1px solid #e9ecef;
    }

    .form-section h5 {
        color: #495057;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 2px solid #dee2e6;
    }

    .form-label {
        font-weight: 500;
        color: #495057;
    }

    .req:after {
        content: " *";
        color: red;
    }
</style>
@endpush

<div class="row">
    <div class="col-12">
        {{-- add/update by tanmay das 16-09-26: Permanent and Current Address side by side (stacked below 1200px).
             Permanent is prefilled from the address entered at register/details. Its "same as" checkbox mirrors
             it into the Current Address inputs, which stay visible but read-only while ticked. The stored column
             is saved as tenant_profiles.current_address_same; permanent_address_different is kept as its inverse
             (TenantProfileRequest derives it). --}}
        @php
            $currentSame = old('current_address_same') !== null
                ? (bool) old('current_address_same')
                : (bool) ($profile->current_address_same ?? true);
        @endphp
        <div class="row">
            <div class="col-xl-6 d-flex">
                <div class="form-section w-100" id="permanent-address-section">
                    <h5><i class="fas fa-map-marked-alt mr-2"></i>My Permanent Address</h5>

                    <div class="row">
                        <div class="col-12 mb-3">
                            <div class="address-search-wrapper" id="permanent-search-wrapper">
                                <label class="form-label req" for="permanent_address">
                                    <i class="fas fa-search-location mr-1"></i> Search Your Permanent Address
                                </label>
                                <input type="text"
                                       id="permanent_address"
                                       name="permanent_address"
                                       class="form-control permanent-address-search"
                                       placeholder="Start typing your permanent address (e.g., 123 Main St, Toronto)"
                                       value="{{ old('permanent_address', $profile->permanent_address ?? '') }}"
                                       autocomplete="off">
                                <i class="fas fa-map-marker-alt address-search-icon"></i>
                                <div class="address-suggestions" id="permanent-suggestions"></div>
                            </div>
                            <small class="form-text text-muted">
                                <i class="fas fa-info-circle"></i> Type your address and select from Canada Post suggestions
                            </small>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label req" for="permanent_house_no">House/Apt No.</label>
                            <input type="text"
                                   id="permanent_house_no"
                                   name="permanent_house_no"
                                   class="form-control"
                                   placeholder="123"
                                   value="{{ old('permanent_house_no', $profile->permanent_house_no ?? '') }}"
                                   data-mirror="living_house_no"
                                   required>
                        </div>

                        <div class="col-md-8 mb-3">
                            <label class="form-label req" for="permanent_street">Street Name</label>
                            <input type="text"
                                   id="permanent_street"
                                   name="permanent_street"
                                   class="form-control"
                                   placeholder="Main St"
                                   value="{{ old('permanent_street', $profile->permanent_street ?? '') }}"
                                   data-mirror="living_street"
                                   required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label req" for="permanent_country">Country</label>
                            <input type="text"
                                   id="permanent_country"
                                   name="permanent_country"
                                   class="form-control"
                                   placeholder="Canada"
                                   value="{{ old('permanent_country', $profile->permanent_country ?? 'Canada') }}"
                                   data-mirror="living_country_id"
                                   required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label req" for="permanent_province">Province</label>
                            <input type="text"
                                   id="permanent_province"
                                   name="permanent_province"
                                   class="form-control"
                                   placeholder="Ontario"
                                   value="{{ old('permanent_province', $profile->permanent_province ?? '') }}"
                                   data-mirror="living_province_id"
                                   required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label req" for="permanent_city">City</label>
                            <input type="text"
                                   id="permanent_city"
                                   name="permanent_city"
                                   class="form-control"
                                   placeholder="Toronto"
                                   value="{{ old('permanent_city', $profile->permanent_city ?? '') }}"
                                   data-mirror="living_city_id"
                                   required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label req" for="permanent_postal_code">Postal Code</label>
                            <input type="text"
                                   id="permanent_postal_code"
                                   name="permanent_postal_code"
                                   class="form-control postal-format"
                                   placeholder="L1N 0J5"
                                   value="{{ old('permanent_postal_code', $profile->permanent_postal_code ?? '') }}"
                                   data-mirror="living_postal_code"
                                   required
                                   pattern="^[A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d$"
                                   title="Enter a valid Canadian postal code (e.g., L1N 0J5)">
                        </div>


                    </div>
                </div>
            </div>

            <div class="col-xl-6 d-flex">
                <div class="form-section w-100" id="current-address-section">
                    <h5><i class="fas fa-home mr-2"></i>My Current Address</h5>

                    <div class="row" id="current-address-fields">
                        {{-- The hidden "0" posts when unticked; the checkbox (same name, after it) overrides it with "1". --}}
                        <div class="col-12">
                            <div class="custom-control custom-checkbox">
                                <input type="hidden" name="current_address_same" value="0">
                                <input type="checkbox"
                                       class="custom-control-input"
                                       id="current_address_same"
                                       name="current_address_same"
                                       value="1"
                                       aria-controls="current-address-section"
                                       aria-describedby="current-same-note"
                                       @checked($currentSame)>
                                <label class="custom-control-label" for="current_address_same">
                                    My current address is the same as my permanent address
                                </label>
                            </div>
                            {{-- <small class="form-text text-muted" id="current-same-note">
                                <i class="fas fa-info-circle"></i> Uncheck this if you currently live somewhere else, then enter that address under Your Current Address.
                            </small> --}}
                        </div>

                        <div class="col-12 mb-3">
                            <div class="address-search-wrapper" id="tenant-search-wrapper">
                                <label class="form-label req" for="tenant_address">
                                    <i class="fas fa-search-location mr-1"></i> Search Your Current Address
                                </label>
                                <input type="text"
                                       id="tenant_address"
                                       name="tenant_address"
                                       class="form-control tenant-address-search"
                                       placeholder="Start typing your current address (e.g., 123 Main St, Toronto)"
                                       value="{{ old('tenant_address', $profile->tenant_address ?? '') }}"
                                       data-mirror-of="permanent_address"
                                       autocomplete="off">
                                <i class="fas fa-map-marker-alt address-search-icon"></i>
                                <div class="address-suggestions" id="tenant-suggestions"></div>
                            </div>
                            <small class="form-text text-muted" id="current-address-hint">
                                <i class="fas fa-info-circle"></i> Type your address and select from Canada Post suggestions
                            </small>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label req" for="living_house_no">House/Apt No.</label>
                            <input type="text"
                                   id="living_house_no"
                                   name="living_house_no"
                                   class="form-control"
                                   placeholder="123"
                                   value="{{ old('living_house_no', $profile->living_house_no ?? '') }}"
                                   data-current-input
                                   required>
                        </div>

                        <div class="col-md-8 mb-3">
                            <label class="form-label req" for="living_street">Street Name</label>
                            <input type="text"
                                   id="living_street"
                                   name="living_street"
                                   class="form-control"
                                   placeholder="Main St"
                                   value="{{ old('living_street', $profile->living_street ?? '') }}"
                                   data-current-input
                                   required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label req" for="living_country_id">Country</label>
                            <input type="text"
                                   id="living_country_id"
                                   name="living_country_id"
                                   class="form-control"
                                   placeholder="Canada"
                                   value="{{ old('living_country_id', $profile->living_country_id ?? 'Canada') }}"
                                   data-current-input
                                   required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label req" for="living_province_id">Province</label>
                            <input type="text"
                                   id="living_province_id"
                                   name="living_province_id"
                                   class="form-control"
                                   placeholder="Ontario"
                                   value="{{ old('living_province_id', $profile->living_province_id ?? '') }}"
                                   data-current-input
                                   required>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label req" for="living_city_id">City</label>
                            <input type="text"
                                   id="living_city_id"
                                   name="living_city_id"
                                   class="form-control"
                                   placeholder="Toronto"
                                   value="{{ old('living_city_id', $profile->living_city_id ?? '') }}"
                                   data-current-input
                                   required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label req" for="living_postal_code">Postal Code</label>
                            <input type="text"
                                   id="living_postal_code"
                                   name="living_postal_code"
                                   class="form-control postal-format"
                                   placeholder="L1N 0J5"
                                   value="{{ old('living_postal_code', $profile->living_postal_code ?? '') }}"
                                   data-current-input
                                   required
                                   pattern="^[A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d$"
                                   title="Enter a valid Canadian postal code (e.g., L1N 0J5)">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label req" for="living_from">Living From Date</label>
                            <input type="date"
                                   id="living_from"
                                   name="living_from"
                                   class="form-control"
                                   max="{{ now()->subDay()->format('Y-m-d') }}"
                                   value="{{ old('living_from', isset($profile->living_from) ? \Carbon\Carbon::parse($profile->living_from)->format('Y-m-d') : '') }}"
                                   aria-describedby="living-from-hint"
                                   required>
                            <small class="form-text text-muted" id="living-from-hint">Since when you have lived at your current address</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- add/update by tanmay das 15-09-26: Rental Status - "Do you currently live in a rented property?"
             Yes reveals Landlord Information; No reveals how long in Canada + remark. Both stay hidden until
             answered. Profiles saved before this question existed open on Yes if they hold landlord details. --}}
        @php $livesInRented = (string) old('lives_in_rented_property', $profile?->rentedPropertyAnswer()); @endphp
        <div class="form-section" id="rental-status-section">
            <h5><i class="fas fa-key mr-2"></i>Rental Status</h5>

            <fieldset class="mb-0">
                <legend class="form-label req col-form-label font-weight-bold pt-0">
                   Did you ever or currently live in a rented property?</legend>
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio"
                           class="custom-control-input"
                           id="lives_in_rented_property_yes"
                           name="lives_in_rented_property"
                           value="1"
                           aria-controls="landlord-information-section"
                           required
                           @checked($livesInRented === '1')>
                    <label class="custom-control-label" for="lives_in_rented_property_yes">Yes</label>
                </div>
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio"
                           class="custom-control-input"
                           id="lives_in_rented_property_no"
                           name="lives_in_rented_property"
                           value="0"
                           aria-controls="not-renting-fields"
                           @checked($livesInRented === '0')>
                    <label class="custom-control-label" for="lives_in_rented_property_no">No</label>
                </div>
            </fieldset>

            <div class="row mt-3" id="not-renting-fields" @unless($livesInRented === '0') hidden @endunless>
                <div class="col-md-4 mb-3">
                    <label class="form-label req" for="canada_residency_duration">How long have you been living in Canada?</label>
                    <select id="canada_residency_duration"
                            name="canada_residency_duration"
                            class="form-control"
                            data-not-renting-required
                            @if($livesInRented === '0') required @endif>
                        <option value="">Select duration</option>
                        @foreach(\App\Models\TenantProfile::CANADA_RESIDENCY_DURATIONS as $durationKey => $durationLabel)
                            <option value="{{ $durationKey }}" @selected(old('canada_residency_duration', $profile->canada_residency_duration ?? '') === $durationKey)>{{ $durationLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-8 mb-3">
                    <label class="form-label" for="canada_residency_remark">Remark</label>
                    <input type="text"
                           id="canada_residency_remark"
                           name="canada_residency_remark"
                           class="form-control"
                           maxlength="100"
                           placeholder="Anything you'd like the landlord to know (optional)"
                           value="{{ old('canada_residency_remark', $profile->canada_residency_remark ?? '') }}"
                           aria-describedby="canada_residency_remark_help">
                    <small id="canada_residency_remark_help" class="form-text text-muted">
                        Optional, up to 100 characters (<span id="canada_residency_remark_count">0</span>/100)
                    </small>
                </div>
            </div>
        </div>

        {{-- Current Landlord Section - add/update by tanmay das 15-09-26: shown, and required, only when renting --}}
        <div class="form-section" id="landlord-information-section" @unless($livesInRented === '1') hidden @endunless>
            <h5><i class="fas fa-user-tie mr-2"></i>Landlord Information</h5>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label req" for="current_landlord_name">Landlord Name</label>
                    <input type="text"
                           id="current_landlord_name"
                           name="current_landlord_name"
                           class="form-control"
                           placeholder="Full name of landlord/property manager"
                           value="{{ old('current_landlord_name', $profile->current_landlord_name ?? '') }}"
                           data-landlord-required
                           @if($livesInRented === '1') required @endif>
                </div>

                {{-- add/update by tanmay das 15-09-26: landlord mobile number, digits only, exactly 10 --}}
                <div class="col-md-3 mb-3">
                    <label class="form-label req" for="current_landlord_mobile">Landlord Mobile No.</label>
                    <input type="tel"
                           id="current_landlord_mobile"
                           name="current_landlord_mobile"
                           class="form-control @error('current_landlord_mobile') is-invalid @enderror"
                           placeholder="9999999999"
                           inputmode="numeric"
                           minlength="10"
                           maxlength="10"
                           autocomplete="off"
                           pattern="\d{10}"
                           title="Enter exactly 10 digits (numbers only)"
                           value="{{ old('current_landlord_mobile', $profile->current_landlord_mobile ?? '') }}"
                           data-landlord-required
                           @if($livesInRented === '1') required @endif>
                    @error('current_landlord_mobile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- add/update by tanmay das 16-09-26: landlord email; the address search moved to its own row --}}
                <div class="col-md-5 mb-3">
                    <label class="form-label req" for="current_landlord_email">Landlord Email</label>
                    <input type="email"
                           id="current_landlord_email"
                           name="current_landlord_email"
                           class="form-control @error('current_landlord_email') is-invalid @enderror"
                           placeholder="landlord@example.com"
                           inputmode="email"
                           maxlength="191"
                           autocomplete="off"
                           spellcheck="false"
                           pattern="[^@\s]+@[^@\s]+\.[A-Za-z]{2,}"
                           title="Enter a valid email address, e.g. name@example.com"
                           value="{{ old('current_landlord_email', $profile->current_landlord_email ?? '') }}"
                           data-landlord-required
                           @if($livesInRented === '1') required @endif>
                    @error('current_landlord_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Address Search Field for Landlord --}}
                <div class="col-12 mb-3">
                    <div class="address-search-wrapper" id="landlord-search-wrapper">
                        <label class="form-label req" for="landlord_address">
                            <i class="fas fa-search-location mr-1"></i> Search Landlord's Address
                        </label>
                        <input type="text"
                               id="landlord_address"
                               name="landlord_address"
                               class="form-control landlord-address-search"
                               placeholder="Start typing landlord's address"
                               value="{{ old('landlord_address', $profile->landlord_address ?? '') }}"
                               autocomplete="off">
                        <i class="fas fa-map-marker-alt address-search-icon"></i>
                        <div class="address-suggestions" id="landlord-suggestions"></div>
                    </div>
                    <small class="form-text text-muted">
                        <i class="fas fa-info-circle"></i> Type the landlord's address and select from suggestions
                    </small>
                </div>

                {{-- Landlord Address Fields (Auto-filled) --}}
                <div class="col-md-2 mb-3">
                    <label class="form-label req" for="current_landlord_house_no">House/Apt No.</label>
                    <input type="text"
                           id="current_landlord_house_no"
                           name="current_landlord_house_no"
                           class="form-control"
                           placeholder="123"
                           value="{{ old('current_landlord_house_no', $profile->current_landlord_house_no ?? '') }}"
                           data-landlord-required
                           @if($livesInRented === '1') required @endif>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label req" for="current_landlord_street">Street Name</label>
                    <input type="text"
                           id="current_landlord_street"
                           name="current_landlord_street"
                           class="form-control"
                           placeholder="Main St"
                           value="{{ old('current_landlord_street', $profile->current_landlord_street ?? '') }}"
                           data-landlord-required
                           @if($livesInRented === '1') required @endif>
                </div>

                <div class="col-md-2 mb-3">
                    <label class="form-label req" for="current_landlord_country_id">Country</label>
                    <input type="text"
                           id="current_landlord_country_id"
                           name="current_landlord_country_id"
                           class="form-control"
                           placeholder="Canada"
                           value="{{ old('current_landlord_country_id', $profile->current_landlord_country_id ?? 'Canada') }}"
                           data-landlord-required
                           @if($livesInRented === '1') required @endif>
                </div>

                <div class="col-md-2 mb-3">
                    <label class="form-label req" for="current_landlord_province_id">Province</label>
                    <input type="text"
                           id="current_landlord_province_id"
                           name="current_landlord_province_id"
                           class="form-control"
                           placeholder="Ontario"
                           value="{{ old('current_landlord_province_id', $profile->current_landlord_province_id ?? '') }}"
                           data-landlord-required
                           @if($livesInRented === '1') required @endif>
                </div>

                <div class="col-md-2 mb-3">
                    <label class="form-label req" for="current_landlord_city_id">City</label>
                    <input type="text"
                           id="current_landlord_city_id"
                           name="current_landlord_city_id"
                           class="form-control"
                           placeholder="Toronto"
                           value="{{ old('current_landlord_city_id', $profile->current_landlord_city_id ?? '') }}"
                           data-landlord-required
                           @if($livesInRented === '1') required @endif>
                </div>



                <div class="col-md-2 mb-3">
                    <label class="form-label req" for="current_landlord_postal_code">Postal Code</label>
                    <input type="text"
                           id="current_landlord_postal_code"
                           name="current_landlord_postal_code"
                           class="form-control postal-format"
                           placeholder="L1N 0J5"
                           value="{{ old('current_landlord_postal_code', $profile->current_landlord_postal_code ?? '') }}"
                           data-landlord-required
                           @if($livesInRented === '1') required @endif
                           pattern="^[A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d$"
                           title="Enter a valid Canadian postal code (e.g., L1N 0J5)">
                </div>


            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const baseUrl = '{{ url("/") }}';

    // Address Autocomplete Class
    class AddressFinder {
        constructor(inputId, suggestionsId, fields) {
            this.input = document.getElementById(inputId);
            this.suggestionsDiv = document.getElementById(suggestionsId);
            this.fields = fields; // { houseNo, street, city, province, postalCode, country }
            this.baseUrl = '{{ url("/") }}';

            this.suggestions = [];
            this.selectedIndex = -1;
            this.isLoading = false;
            this.debounceTimer = null;

            if (!this.input || !this.suggestionsDiv) return;

            this.groupLabel = ''; // set while a "- N Addresses" group's address list is shown
            this.init();
        }

        init() {
            this.disableBrowserSuggestions();
            this.bindEvents();
        }

        // add/update by tanmay das 27-10-26: switch off the browser's own suggestions on the search box.
        // Edge/Chrome ignore autocomplete="off" on address-like fields; an unrecognised token stops their saved-address
        // Autofill, and their typed-entry history is keyed by the field name, so the visible box gets a random name.
        // The server still receives the original name through a hidden copy, synced on input/change and - in the
        // window capture phase, ahead of every other submit handler - on submit (covers values set by code too).
        disableBrowserSuggestions() {
            const realName = this.input.name;
            if (!realName) return;
            this.input.setAttribute('autocomplete', 'address-search-no-autofill');
            this.input.setAttribute('spellcheck', 'false');
            this.input.setAttribute('data-lpignore', 'true');
            this.input.setAttribute('data-1p-ignore', '');
            this.input.setAttribute('data-form-type', 'other');

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = realName;
            hidden.value = this.input.value;
            this.input.insertAdjacentElement('afterend', hidden);
            this.input.name = 'address_search_' + Math.random().toString(36).slice(2, 10);

            const sync = () => { hidden.value = this.input.value; };
            this.input.addEventListener('input', sync);
            this.input.addEventListener('change', sync);
            this.input.addEventListener('address:filled', sync);
            window.addEventListener('submit', (e) => { if (e.target === this.input.form) sync(); }, true);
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

            // add/update by tanmay das 27-10-26: pressing a suggestion must not blur the search box - the blur's
            // 200ms hide timer could close a group's address list right after it opened
            this.suggestionsDiv.addEventListener('mousedown', (e) => e.preventDefault());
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
            // add/update by tanmay das 27-10-26: a group's address list stays open on blur (e.g. clicking into
            // DevTools); clicking outside it on the page or Escape still closes it
            if (this.groupLabel) return;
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
            this.groupLabel = ''; // a new search is no longer inside a group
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
            // add/update by tanmay das 27-10-26: heading over a group's address list (see openGroup())
            if (this.groupLabel) {
                const head = document.createElement('div');
                head.className = 'suggestion-group-head';
                head.textContent = `Select your exact address at ${this.groupLabel} (${this.suggestions.length})`;
                this.suggestionsDiv.prepend(head);
            }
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

            console.log('Selected suggestion:', suggestion);

            this.input.value = suggestion.Text || '';
            this.hideSuggestions();

            // Try to get full address details
            if (suggestion.Id && (suggestion.Id.includes('|A|') || suggestion.Next === 'Retrieve')) {
                this.groupLabel = ''; // an exact address was picked - leave group mode
                // Clear existing fields first
                this.clearAddressFields();
                await this.retrieveAddress(suggestion.Id);
            } else {
                // add/update by tanmay das 27-10-26: a "Next: Find" row is a street or building group
                // ("Saskatoon SK S7M 4B7 - 2 Addresses"), not an address. parseSuggestion() guessed from it
                // (city "Saskatoon SK S7M 4B7 - 2 Addresses", no postal code); prefill what the row really says
                // and open the addresses inside it instead.
                this.prefillFromGroup(suggestion);
                this.input.dispatchEvent(new CustomEvent('address:filled', { bubbles: true }));
                await this.openGroup(suggestion);
                return;
            }

            // add/update by tanmay das 16-09-26: fields are set programmatically, which fires no input events
            this.input.dispatchEvent(new CustomEvent('address:filled', { bubbles: true }));
        }

        // add/update by tanmay das 27-10-26: fill what a group row already tells us. A building group carries a
        // full postal code ("567 Appleby Dr" / "Saskatoon SK S7M 4B7 - 2 Addresses") and its text starts with the
        // house number; a street group has only the 3-character area ("36 St NE" / "Calgary AB T2A - 177
        // Addresses") and its leading number is part of the street name, so only street / city / province then.
        prefillFromGroup(suggestion) {
            const provinces = { AB: 'Alberta', BC: 'British Columbia', MB: 'Manitoba', NB: 'New Brunswick',
                NL: 'Newfoundland and Labrador', NS: 'Nova Scotia', NT: 'Northwest Territories', NU: 'Nunavut',
                ON: 'Ontario', PE: 'Prince Edward Island', QC: 'Quebec', SK: 'Saskatchewan', YT: 'Yukon' };
            const desc = (suggestion.Description || '').replace(/\s*-\s*\d+\s+Addresses?\s*$/i, '').trim();
            const m = desc.match(/^(.*?)\s+([A-Z]{2})(?:\s+([A-Z]\d[A-Z])(?:\s?(\d[A-Z]\d))?)?$/);
            if (!m) return;

            const text = (suggestion.Text || '').trim().replace(/\s+/g, ' ');
            const isBuilding = !!m[4];
            const set = (key, value) => {
                const el = this.fields[key] ? document.getElementById(this.fields[key]) : null;
                if (el) el.value = value;
            };

            this.clearAddressFields();
            set('city', m[1]);
            set('province', provinces[m[2]] || m[2]);
            set('country', 'Canada');
            if (isBuilding) {
                set('postalCode', `${m[3]} ${m[4]}`);
                const hs = text.match(/^(\S+)\s+(.+)$/);
                if (hs) { set('houseNo', hs[1]); set('street', hs[2]); } else { set('street', text); }
            } else {
                set('street', text);
            }
        }

        // add/update by tanmay das 27-10-26: list the addresses inside a "Next: Find" group (Canada Post LastId)
        async openGroup(suggestion) {
            this.groupLabel = suggestion.Text || ''; // set before the fetch so a blur meanwhile can't close the list
            this.isLoading = true;
            this.showLoading();
            try {
                const url = `${this.baseUrl}/api/address/find?search=${encodeURIComponent(suggestion.Text || '')}`
                          + `&last_id=${encodeURIComponent(suggestion.Id || '')}&max=50`;
                const response = await fetch(url);
                const data = await response.json();
                const items = (data.success && Array.isArray(data.data)) ? data.data : [];
                const addresses = items.filter(s => s.Next === 'Retrieve' || (s.Id && s.Id.includes('|A|')));

                if (addresses.length === 1 && items.length === 1) {
                    // Only one address in the group - nothing to choose, fill it straight away
                    await this.selectSuggestion(addresses[0]);
                } else if (items.length > 0) {
                    this.suggestions = items;
                    this.selectedIndex = -1;
                    this.renderSuggestions();
                    this.input.focus();
                } else {
                    this.suggestions = [];
                    this.showNoResults();
                }
            } catch (error) {
                console.error('Error opening address group:', error);
                this.suggestions = [];
                this.showError();
            } finally {
                this.isLoading = false;
            }
        }

        clearAddressFields() {
            if (this.fields.houseNo) {
                const houseNoInput = document.getElementById(this.fields.houseNo);
                if (houseNoInput) houseNoInput.value = '';
            }
            if (this.fields.street) {
                const streetInput = document.getElementById(this.fields.street);
                if (streetInput) streetInput.value = '';
            }
            if (this.fields.city) {
                const cityInput = document.getElementById(this.fields.city);
                if (cityInput) cityInput.value = '';
            }
            if (this.fields.province) {
                const provinceInput = document.getElementById(this.fields.province);
                if (provinceInput) provinceInput.value = '';
            }
            if (this.fields.postalCode) {
                const postalInput = document.getElementById(this.fields.postalCode);
                if (postalInput) postalInput.value = '';
            }
            if (this.fields.country) {
                const countryInput = document.getElementById(this.fields.country);
                if (countryInput) countryInput.value = 'Canada';
            }
        }

        async retrieveAddress(id) {
            try {
                console.log('Retrieving address with ID:', id);
                const response = await fetch(`${this.baseUrl}/api/address/retrieve?id=${encodeURIComponent(id)}`);
                const data = await response.json();

                console.log('Retrieve response:', data);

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

        // FIXED: fillFormFields with correct street address parsing
        fillFormFields(address) {
            console.log('Filling form fields with address:', address);

            const houseNoInput = this.fields.houseNo ? document.getElementById(this.fields.houseNo) : null;
            const streetInput = this.fields.street ? document.getElementById(this.fields.street) : null;
            const cityInput = this.fields.city ? document.getElementById(this.fields.city) : null;
            const provinceInput = this.fields.province ? document.getElementById(this.fields.province) : null;
            const postalInput = this.fields.postalCode ? document.getElementById(this.fields.postalCode) : null;
            const countryInput = this.fields.country ? document.getElementById(this.fields.country) : null;

            // ============================================
            // FIXED: STREET ADDRESS PARSING
            // Priority: line1 -> Line1 -> street
            // ============================================
            let streetAddress = '';

            if (address.line1) {
                streetAddress = address.line1;
                console.log('Using line1:', streetAddress);
            } else if (address.Line1) {
                streetAddress = address.Line1;
                console.log('Using Line1:', streetAddress);
            } else if (address.street) {
                streetAddress = address.street;
                console.log('Using street (fallback):', streetAddress);
            } else if (address.Line) {
                streetAddress = address.Line;
                console.log('Using Line:', streetAddress);
            }

            if (streetAddress && houseNoInput && streetInput) {
                console.log('Parsing street address:', streetAddress);

                // Clean the address
                streetAddress = streetAddress.trim().replace(/\s+/g, ' ');

                // Split at the first space
                const firstSpaceIndex = streetAddress.indexOf(' ');

                if (firstSpaceIndex > 0) {
                    // Everything before first space = house number
                    const houseNo = streetAddress.substring(0, firstSpaceIndex).trim();

                    // Everything after first space = street name
                    const streetName = streetAddress.substring(firstSpaceIndex + 1).trim();

                    console.log('Parsed - House:', houseNo, 'Street:', streetName);

                    // Set the values
                    houseNoInput.value = houseNo;
                    streetInput.value = streetName;
                } else {
                    console.log('No space found, using full address as street name');
                    streetInput.value = streetAddress;
                }
            }

            // Use explicit fields as fallback
            if (address.BuildingNumber && houseNoInput && !houseNoInput.value) {
                houseNoInput.value = address.BuildingNumber;
            }

            if (address.StreetName && streetInput && !streetInput.value) {
                streetInput.value = address.StreetName;
            }

            // Fill city
            if (cityInput) {
                if (address.city) cityInput.value = address.city;
                else if (address.City) cityInput.value = address.City;
                else if (address.Municipality) cityInput.value = address.Municipality;
            }

            // Fill province
            if (provinceInput) {
                if (address.province) provinceInput.value = address.province;
                else if (address.Province) provinceInput.value = address.Province;
                else if (address.province_code) provinceInput.value = address.province_code;
                else if (address.state) provinceInput.value = address.state;
                else if (address.State) provinceInput.value = address.State;
            }

            // Fill postal code
            if (postalInput && address.postal_code) {
                let pc = address.postal_code.toUpperCase();
                if (!pc.includes(' ') && pc.length === 6) {
                    pc = pc.substr(0, 3) + ' ' + pc.substr(3, 3);
                }
                postalInput.value = pc;
            }

            // Fill country
            if (countryInput) {
                if (address.country) countryInput.value = address.country;
                else if (address.Country) countryInput.value = address.Country;
                else countryInput.value = 'Canada';
            }

            console.log('Final values - House:', houseNoInput?.value, 'Street:', streetInput?.value);
        }

        parseSuggestion(suggestion) {
            console.log('Parsing suggestion:', suggestion);

            const houseNoInput = this.fields.houseNo ? document.getElementById(this.fields.houseNo) : null;
            const streetInput = this.fields.street ? document.getElementById(this.fields.street) : null;
            const cityInput = this.fields.city ? document.getElementById(this.fields.city) : null;
            const provinceInput = this.fields.province ? document.getElementById(this.fields.province) : null;
            const countryInput = this.fields.country ? document.getElementById(this.fields.country) : null;

            // Parse from suggestion text
            if (suggestion.Text && houseNoInput && streetInput) {
                const addressText = suggestion.Text.trim().replace(/\s+/g, ' ');
                const firstSpaceIndex = addressText.indexOf(' ');

                if (firstSpaceIndex > 0) {
                    const houseNo = addressText.substring(0, firstSpaceIndex).trim();
                    const streetName = addressText.substring(firstSpaceIndex + 1).trim();

                    houseNoInput.value = houseNo;
                    streetInput.value = streetName;
                } else {
                    streetInput.value = addressText;
                }
            }

            // Parse from description
            if (suggestion.Description) {
                const parts = suggestion.Description.split(',').map(part => part.trim());

                if (cityInput && parts.length >= 1) {
                    cityInput.value = parts[0];
                }

                if (provinceInput && parts.length >= 2) {
                    let province = parts[1];
                    // Extract just the province code (usually 2 letters)
                    const provinceMatch = province.match(/([A-Z]{2})/);
                    if (provinceMatch) {
                        provinceInput.value = provinceMatch[1];
                    } else {
                        provinceInput.value = province;
                    }
                }
            }

            if (countryInput) {
                countryInput.value = 'Canada';
            }
        }

        parseFromId(id) {
            try {
                console.log('Parsing from ID:', id);

                const houseNoInput = this.fields.houseNo ? document.getElementById(this.fields.houseNo) : null;
                const streetInput = this.fields.street ? document.getElementById(this.fields.street) : null;
                const cityInput = this.fields.city ? document.getElementById(this.fields.city) : null;
                const provinceInput = this.fields.province ? document.getElementById(this.fields.province) : null;
                const postalInput = this.fields.postalCode ? document.getElementById(this.fields.postalCode) : null;
                const countryInput = this.fields.country ? document.getElementById(this.fields.country) : null;

                const parts = id.split('|');

                if (parts.length >= 4) {
                    // Parse street address (usually in parts[3])
                    const streetAddress = parts[3]?.replace(/[-_]/g, ' ') || '';

                    if (streetAddress && houseNoInput && streetInput) {
                        const firstSpaceIndex = streetAddress.indexOf(' ');

                        if (firstSpaceIndex > 0) {
                            const houseNo = streetAddress.substring(0, firstSpaceIndex).trim();
                            const streetName = streetAddress.substring(firstSpaceIndex + 1).trim();

                            houseNoInput.value = houseNo;
                            streetInput.value = streetName;
                        } else {
                            streetInput.value = streetAddress;
                        }
                    }

                    // Parse city (usually in parts[2])
                    if (cityInput && parts[2]) {
                        cityInput.value = parts[2].replace(/[-_]/g, ' ');
                    }

                    // Parse province (usually in parts[1])
                    if (provinceInput && parts[1]) {
                        provinceInput.value = parts[1];
                    }

                    // Look for postal code in later parts
                    if (postalInput) {
                        for (let i = 4; i < parts.length; i++) {
                            if (parts[i] && parts[i].match(/[A-Z0-9]{3}\s?[A-Z0-9]{3}/)) {
                                let pc = parts[i].toUpperCase();
                                if (!pc.includes(' ') && pc.length === 6) {
                                    pc = pc.substr(0, 3) + ' ' + pc.substr(3, 3);
                                }
                                postalInput.value = pc;
                                break;
                            }
                        }
                    }
                }

                if (countryInput) {
                    countryInput.value = 'Canada';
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

    // Initialize Tenant Address Finder
    new AddressFinder('tenant_address', 'tenant-suggestions', {
        houseNo: 'living_house_no',
        street: 'living_street',
        city: 'living_city_id',
        province: 'living_province_id',
        postalCode: 'living_postal_code',
        country: 'living_country_id'
    });

    // Initialize Landlord Address Finder
    new AddressFinder('landlord_address', 'landlord-suggestions', {
        houseNo: 'current_landlord_house_no',
        street: 'current_landlord_street',
        city: 'current_landlord_city_id',
        province: 'current_landlord_province_id',
        postalCode: 'current_landlord_postal_code',
        country: 'current_landlord_country_id'
    });

    // add/update by tanmay das 15-09-26: Canada Post search for the permanent address
    new AddressFinder('permanent_address', 'permanent-suggestions', {
        houseNo: 'permanent_house_no',
        street: 'permanent_street',
        city: 'permanent_city',
        province: 'permanent_province',
        postalCode: 'permanent_postal_code',
        country: 'permanent_country'
    });

    // add/update by tanmay das 16-09-26: "My current address is the same as my permanent address".
    // Ticked -> the Current Address inputs stay visible but read-only, and mirror the permanent ones as they
    // change (typed, or filled by the Canada Post lookup, which announces itself with "address:filled").
    // Read-only inputs are skipped by the browser's required check; the server copies the permanent address
    // across on save anyway. Unticked -> the current inputs are editable and required.
    const sameToggle    = document.getElementById('current_address_same');
    const currentFields = document.getElementById('current-address-fields');
    const permSection   = document.getElementById('permanent-address-section');
    if (sameToggle && currentFields && permSection) {
        const currentSearch = document.getElementById('tenant_address');
        const permSearch    = document.getElementById('permanent_address');
        const currentHint   = document.getElementById('current-address-hint');
        const hintHtml      = currentHint ? currentHint.innerHTML : '';

        const mirror = () => {
            if (!sameToggle.checked) return;
            permSection.querySelectorAll('[data-mirror]').forEach(source => {
                const target = document.getElementById(source.dataset.mirror);
                if (target) target.value = source.value;
            });
            if (currentSearch && permSearch) currentSearch.value = permSearch.value;
        };

        const syncCurrentAddress = () => {
            const isSame = sameToggle.checked;
            currentFields.querySelectorAll('[data-current-input]').forEach(input => {
                input.readOnly = isSame;
                input.required = !isSame;
            });
            if (currentSearch) currentSearch.readOnly = isSame;
            if (currentHint) {
                currentHint.innerHTML = isSame
                    ? '<i class="fas fa-link"></i> Copied from your permanent address.'
                    : hintHtml;
            }
            mirror();
        };

        permSection.addEventListener('input', mirror);
        permSection.addEventListener('change', mirror);
        permSection.addEventListener('address:filled', mirror);
        sameToggle.addEventListener('change', () => {
            syncCurrentAddress();
            if (!sameToggle.checked && currentSearch) {
                currentSearch.focus();
                currentSearch.select();
            }
        });
        syncCurrentAddress();
    }

    // add/update by tanmay das 15-09-26: Rental Status. Yes shows Landlord Information, No shows the
    // Canada-residency fields; each branch's inputs are required only while that branch is shown
    // (a hidden required input would silently block the browser's submit).
    const rentedAnswers    = document.querySelectorAll('input[name="lives_in_rented_property"]');
    const landlordSection  = document.getElementById('landlord-information-section');
    const notRentingFields = document.getElementById('not-renting-fields');
    if (rentedAnswers.length && landlordSection && notRentingFields) {
        const syncRentalStatus = () => {
            const selected     = document.querySelector('input[name="lives_in_rented_property"]:checked');
            const isRenting    = selected !== null && selected.value === '1';
            const isNotRenting = selected !== null && selected.value === '0';
            landlordSection.hidden  = !isRenting;
            notRentingFields.hidden = !isNotRenting;
            landlordSection.querySelectorAll('[data-landlord-required]').forEach(input => { input.required = isRenting; });
            notRentingFields.querySelectorAll('[data-not-renting-required]').forEach(input => { input.required = isNotRenting; });
        };
        rentedAnswers.forEach(radio => radio.addEventListener('change', syncRentalStatus));
        syncRentalStatus();
    }

    // add/update by tanmay das 15-09-26: live character count for the 100-character remark
    const residencyRemark      = document.getElementById('canada_residency_remark');
    const residencyRemarkCount = document.getElementById('canada_residency_remark_count');
    if (residencyRemark && residencyRemarkCount) {
        const updateRemarkCount = () => { residencyRemarkCount.textContent = residencyRemark.value.length; };
        residencyRemark.addEventListener('input', updateRemarkCount);
        updateRemarkCount();
    }

    // Postal code formatting
    document.querySelectorAll('.postal-format').forEach(input => {
        input.addEventListener('input', function(e) {
            let v = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
            if (v.length > 3) {
                v = v.slice(0, 3) + ' ' + v.slice(3, 6);
            }
            e.target.value = v.slice(0, 7);
        });
    });

    // add/update by tanmay das 15-09-26: landlord mobile - numbers only, max 10 digits. Anything else typed or
    // pasted is stripped, so "(416) 555-0134" becomes 4165550134. The pattern attribute enforces min 10 on submit.
    const landlordMobile = document.getElementById('current_landlord_mobile');
    if (landlordMobile) {
        landlordMobile.addEventListener('input', function (e) {
            const digits = e.target.value.replace(/\D/g, '').slice(0, 10);
            if (e.target.value !== digits) {
                e.target.value = digits;
            }
            e.target.setCustomValidity('');
        });
        landlordMobile.addEventListener('invalid', function (e) {
            e.target.setCustomValidity(e.target.validity.valueMissing
                ? "Please enter your landlord's mobile number."
                : "Your landlord's mobile number must be exactly 10 digits (numbers only).");
        });
    }

    // add/update by tanmay das 16-09-26: landlord email - trimmed on blur, same wording as the server messages
    const landlordEmail = document.getElementById('current_landlord_email');
    if (landlordEmail) {
        landlordEmail.addEventListener('input', function (e) {
            e.target.setCustomValidity('');
            e.target.classList.remove('is-invalid');
        });
        landlordEmail.addEventListener('blur', function (e) {
            const cleaned = e.target.value.trim();
            if (e.target.value !== cleaned) e.target.value = cleaned;
        });
        landlordEmail.addEventListener('invalid', function (e) {
            e.target.setCustomValidity(e.target.validity.valueMissing
                ? "Please enter your landlord's email address."
                : "Please enter a valid email address for your landlord (e.g. name@example.com).");
        });
    }
});
</script>
@endpush
