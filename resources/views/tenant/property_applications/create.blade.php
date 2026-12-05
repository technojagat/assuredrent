@extends('layouts.admin')

@section('title','Apply for Property')
@section('content')
<div class="container">

  <div class="d-flex align-items-center justify-content-between mb-3">
    {{-- add/update by tanmay das 14-10-26: property name at 16px --}}
    <h3 class="mb-0">Apply for: <span class="property-name" style="font-size: 23px;">{{ $property->property_title }}</span>

      @if($property->property_identifier)
        <a href="{{ route('tenant.properties.show', $property->id) }}"
           target="_blank"
           rel="noopener"
           class="badge badge-dark align-middle text-white"
           style="font-size: 0.8rem;"
           title="View details for {{ $property->property_title }} (opens in a new tab)">
          <i class="fas fa-hashtag"></i>{{ $property->property_identifier }}
          <i class="fas fa-external-link-alt ml-1"></i>
        </a>
      @endif
    </h3>
    <div class="d-flex align-items-center">
      {{-- <span class="badge badge-light mr-2">Freshness window: <strong>{{ $freshnessDays }}</strong> days</span> --}}
      {{-- add/update by tanmay das 23-07-26 --}}
      <button type="button"
              class="info-pulse-btn"
              data-toggle="modal"
              data-target="#requiredDocsModal"
              title="Required Documents"
              aria-label="View required documents">
        <i class="fas fa-info"></i>
      </button>
    </div>
  </div>

  @php
    $availableFrom = $property->available_from ? \Carbon\Carbon::parse($property->available_from) : now();
    $minDate = $availableFrom->copy()->format('Y-m-d');
    $maxDate = $availableFrom->copy()->addMonths(3)->format('Y-m-d');
  @endphp

  {{-- add/update by tanmay das 18-07-26 --}}
  @if($property->available_from)
    <div class="alert alert-info mb-3">
      <i class="fas fa-info-circle mr-1"></i>
      This property is available from <strong>{{ $property->available_from_display }}</strong>.
    </div>
  @endif



  <form method="POST" action="{{ route('tenant.properties.apply.store', $property) }}" enctype="multipart/form-data" id="propertyApplyForm" novalidate>
    @csrf
    {{-- add/update by tanmay das 18-07-26 --}}
    <input type="hidden" id="submission_tz" name="submission_tz">

    {{-- ======== OCCUPANTS & PETS SECTION ======== --}}
    <div class="card form-card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-users mr-2"></i> Occupants & Pets Information</h5>
      </div>
      <div class="card-body">
        <div class="row">
          {{-- Total Occupants --}}
          <div class="col-md-4 mb-3">
            <label class="form-label">
              Total Number of Occupants <span class="text-danger">*</span>
            </label>
            <input type="number"
                   name="total_occupants"
                   id="total_occupants"
                   class="form-control"
                   min="1"
                   max="20"
                   value="{{ old('total_occupants') }}"
                   placeholder="Enter total occupants">
            @error('total_occupants')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </div>

          {{-- Adults --}}
          <div class="col-md-4 mb-3">
            <label class="form-label">
              Number of Adults <span class="text-danger">*</span>
            </label>
            <input type="number"
                   name="adults"
                   id="adults"
                   class="form-control"
                   min="1"
                   value="{{ old('adults') }}"
                   placeholder="Number of adults">
            <small class="text-muted d-block">(Age 18 and above)</small>
            @error('adults')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </div>

          {{-- Minors (auto-calculated) --}}
          <div class="col-md-4 mb-3">
            <label class="form-label">
              Number of Minors
            </label>
            <input type="number"
                   name="minors"
                   id="minors"
                   class="form-control"
                   readonly
                   value="{{ old('minors') }}"
                   placeholder="Auto-calculated">
            <small class="text-muted d-block">(Below 18 years - Auto calculated)</small>
            @error('minors')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </div>
        </div>

        <div class="row">
          {{-- Has Pets --}}
          <div class="col-md-6 mb-3">
            <label class="form-label">Do you have pets? <span class="text-danger">*</span></label>
            <div>
              <div class="form-check form-check-inline">
                <input type="radio"
                       name="has_pets"
                       id="has_pets_yes"
                       class="form-check-input"
                       value="1"
                       {{ old('has_pets') == '1' ? 'checked' : '' }}
                       {{ !$property->pet_friendly ? 'disabled' : '' }}>
                <label class="form-check-label" for="has_pets_yes" {{ !$property->pet_friendly ? 'style="color: #6c757d;"' : '' }}>Yes</label>
              </div>
              <div class="form-check form-check-inline">
                <input type="radio"
                       name="has_pets"
                       id="has_pets_no"
                       class="form-check-input"
                       value="0"
                       {{ old('has_pets') == '0' ? 'checked' : '' }}>
                <label class="form-check-label" for="has_pets_no">No</label>
              </div>
            </div>
            @if(!$property->pet_friendly)
              <small class="text-danger d-block mt-1">
                <i class="fas fa-exclamation-circle"></i> This property is not pet friendly. Please select "No" to proceed.
              </small>
            @endif
            @error('has_pets')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </div>

          {{-- Pet Types (conditional) --}}
          <div class="col-md-6 mb-3" id="pet_types_container" style="display: none;">
            <label class="form-label">
              Type of Pets <span class="text-danger">*</span>
              <small class="text-muted d-block">(e.g., 2 Dogs, 1 Cat)</small>
            </label>
            <input type="text"
                   name="pet_types"
                   id="pet_types"
                   class="form-control"
                   maxlength="100"
                   value="{{ old('pet_types') }}"
                   placeholder="Describe your pets (max 100 characters)">
            @error('pet_types')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </div>
        </div>
      </div>
    </div>

    {{-- ======== DOCUMENTS ======== --}}
    <div class="card form-card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i> Documents</h5>
      </div>
      <div class="card-body">
        @php
          $docFields = [
            'id_proof_1' => 'ID Proof 1',
            'id_proof_2' => 'ID Proof 2',
            'pay_slip_1' => 'Upload Latest Pay Stub',
            'pay_slip_2' => 'Upload Second Most Recent Pay Stub',
            'pay_slip_3' => 'Upload Third Most Recent Pay Stub',
            'credit_report' => 'Credit Report',
            'bank_statement_1' => "Upload Current Month's Bank Statement",
            'bank_statement_2' => "Upload Previous Month's Bank Statement",
            'bank_statement_3' => 'Upload Two Months Ago Bank Statement',
          ];
        @endphp

        <div class="row">
          @foreach ($docFields as $name => $label)
            @php
              $must    = $docState['must_upload'][$name] ?? true;
              $prefill = $docState['prefill_paths'][$name] ?? null;
              // add/update by tanmay das 29-08-26: the two ID proofs also take a photo of the
              // document (JPG/PNG), capped at 1MB. Every other document stays PDF-only at 2MB.
              $allowsImage = in_array($name, ['id_proof_1', 'id_proof_2'], true);
            @endphp

            <div class="col-md-6 mb-3">
              <div class="upload-tile h-100">
                <div class="upload-tile-head">
                  <span class="title">{{ $label }}</span>
                  @if(!$must && $prefill)
                    <span class="badge badge-success ml-2">Current & Valid</span>
                  @else
                    <span class="badge badge-warning ml-2">Missing / Expired</span>
                  @endif
                </div>

                @if(!$must && $prefill)
                  <div class="small text-muted mb-1">Using your existing document.</div>
                  <a class="btn btn-sm btn-light" href="{{ asset('public/'.$prefill) }}" target="_blank">
                    <i class="fas fa-external-link-alt mr-1"></i> View file
                  </a>
                @else
                  <label class="upload-drop">
                    <i class="fas fa-cloud-upload-alt upload-icon" aria-hidden="true"></i>
                    <div class="upload-help">
                      <strong>Click to upload</strong> or drag & drop
                      <div class="text-muted">
                        @if($allowsImage)
                          PDF (max 2MB) or JPG/PNG (max 1MB)
                        @else
                          PDF (max 2MB)
                        @endif
                      </div>
                    </div>
                    <input
                      type="file"
                      name="{{ $name }}"
                      class="upload-input"
                      accept="{{ $allowsImage ? '.pdf,.jpg,.jpeg,.png' : '.pdf' }}"
                      @if($allowsImage) data-image-max-bytes="1048576" @endif
                      data-required="{{ $must ? 'true' : 'false' }}">
                  </label>
                  @error($name)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                @endif
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </div>

    {{-- ======== PROVINCE TENANCY FORMS ======== --}}
    {{-- add/update by tanmay das 15-08-26: labels come from the property's province
         (provinces.lease_form_card_label / _1_ / _2_, renamed from orea_form_* on 17-08-26)
         instead of being hardcoded to Ontario --
         see Province::formLabelsFor(). The two `name` attributes stay orea_410_form /
         orea_400_form: those are the existing tenant_applications columns and every
         application already stored maps slot 1 -> orea_410_form, so the column names are
         kept as-is to avoid splitting old and new rows across different columns.
         17-08-26: the second upload only renders where the province has a lease_form_2_label
         (Ontario today). Elsewhere the tile, its hidden label input and its `required` rule are
         all dropped together -- see $collectsForm2 in PropertyApplyController::store(). --}}
    <div class="card form-card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        {{-- add/update by tanmay das 17-08-26: the property's province beside the card label, so
             it's obvious which province's forms these are. Display only -- the hidden
             lease_form_card_label below still snapshots the bare label, so the stored wording
             stays consistent with what formLabels() renders on the detail pages. --}}
        <h5 class="mb-0">
          <i class="fas fa-file-signature mr-2"></i> {{ $leaseForms['card'] }}
          @if($property->property_state)
            <span class="text-muted font-weight-normal">({{ $property->property_state }})</span>
          @endif
        </h5>
        <small class="text-muted">New uploads are required</small>
      </div>
      {{-- add/update by tanmay das 15-08-26: the labels the tenant actually saw are submitted
           with the application and snapshotted onto tenant_applications, so a later edit to the
           province's labels doesn't rewrite the wording on applications already filed --}}
      <input type="hidden" name="lease_form_card_label" value="{{ $leaseForms['card'] }}">
      <input type="hidden" name="lease_form_1_label" value="{{ $leaseForms['form_1'] }}">
      @if($leaseForms['form_2_enabled'])
        <input type="hidden" name="lease_form_2_label" value="{{ $leaseForms['form_2'] }}">
      @endif

      <div class="card-body row">
        <div class="{{ $leaseForms['form_2_enabled'] ? 'col-md-6' : 'col-12' }} mb-3">
          <div class="upload-tile">
            <div class="upload-tile-head">
              <span class="title">{{ $leaseForms['form_1'] }}</span>
              {{-- add/update by tanmay das 17-08-26: red * marker, matching the required fields
                   elsewhere on this page. Kept OUTSIDE .title because the submit validation
                   reads .title's text for its "Please upload ..." message. mr-auto stops the
                   space-between flex on .upload-tile-head pushing it to the far right. --}}
              <span class="text-danger ml-1 mr-auto">*</span>
              {{-- add/update by tanmay das 17-08-26: the blank form for this province, when the
                   admin has uploaded one (Acknowledgement Details › Leasing Forms). Sits after the
                   mr-auto marker so the flex head pushes it to the right, and OUTSIDE .title,
                   whose text the submit validation reads for its "Please upload ..." message. --}}
              @if($leaseForms['form_1_url'])
                <a href="{{ $leaseForms['form_1_url'] }}" target="_blank" rel="noopener"
                   class="btn btn-outline-primary btn-sm text-nowrap"
                   title="Download the blank {{ $leaseForms['form_1'] }} ({{ $leaseForms['form_1_filename'] }})">
                  <i class="fas fa-download mr-1"></i> Download Blank Form
                </a>
              @endif
            </div>
            <label class="upload-drop">
              <i class="fas fa-cloud-upload-alt upload-icon"></i>
              <div class="upload-help">
                <strong>Click to upload</strong> or drag & drop
                <div class="text-muted">PDF (max 2MB)</div>
              </div>
              <input type="file" name="orea_410_form" class="upload-input" accept=".pdf" data-required="true">
            </label>
            @error('orea_410_form')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            {{-- add/update by tanmay das 01-08-26 --}}
            <div class="font-weight-bold small mt-2">For Landlord Agreement to Lease</div>
          </div>
        </div>

        @if($leaseForms['form_2_enabled'])
        <div class="col-md-6 mb-3">
          <div class="upload-tile">
            <div class="upload-tile-head">
              <span class="title">{{ $leaseForms['form_2'] }}</span>
              {{-- add/update by tanmay das 17-08-26: see the notes on the form 1 tile above --}}
              <span class="text-danger ml-1 mr-auto">*</span>
              @if($leaseForms['form_2_url'])
                <a href="{{ $leaseForms['form_2_url'] }}" target="_blank" rel="noopener"
                   class="btn btn-outline-primary btn-sm text-nowrap"
                   title="Download the blank {{ $leaseForms['form_2'] }} ({{ $leaseForms['form_2_filename'] }})">
                  <i class="fas fa-download mr-1"></i> Download Blank Form
                </a>
              @endif
            </div>
            <label class="upload-drop">
              <i class="fas fa-cloud-upload-alt upload-icon"></i>
              <div class="upload-help">
                <strong>Click to upload</strong> or drag & drop
                <div class="text-muted">PDF (max 2MB)</div>
              </div>
              <input type="file" name="orea_400_form" class="upload-input" accept=".pdf" data-required="true">
            </label>
            @error('orea_400_form')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            {{-- add/update by tanmay das 15-08-26: was "OREA Form 410 - Rental Application ...";
                 the form number now comes from the province label above, so this line describes
                 the slot only and reads correctly outside Ontario --}}
            <div class="font-weight-bold small mt-2">Rental Application from Tenants to Landlord</div>
          </div>
        </div>
        @endif
      </div>
    </div>

    {{-- ======== CONSENT ======== --}}
    {{-- add/update by tanmay das 01-08-26: admin-editable via Required Documents ›
         Tenant — Application Consent (RequiredDocument context=tenant_application_consent).
         Each item must be checked to submit; acknowledgment is persisted per application. --}}
    @if($consentItems->isNotEmpty())
    <div class="card form-card mb-4">
      <div class="card-body">
        @foreach($consentItems as $item)
          <div class="form-group d-flex align-items-start mb-3">
            <input type="checkbox"
                   class="mr-3 mt-1 js-consent-check"
                   style="width:18px;height:18px;flex-shrink:0;"
                   id="consent_item_{{ $item->id }}"
                   name="consent_item_ids[]"
                   value="{{ $item->id }}">
            <label for="consent_item_{{ $item->id }}" class="mb-0">
              <strong>{{ $item->label }}</strong>
              @if($item->description)
                <span class="text-muted">&nbsp;{{ $item->description }}</span>
              @endif
            </label>
          </div>
        @endforeach
        @error('consent_item_ids')<div class="text-danger small">{{ $message }}</div>@enderror
      </div>
    </div>
    @endif

    {{-- ======== APPLICATION DETAILS ======== --}}
    <div class="card form-card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="far fa-calendar-alt mr-2"></i> Application Details</h5>
      </div>
      <div class="card-body row">
        <div class="col-md-6 mb-3">
          <label class="form-label">
            Requested Move-in Date <span class="text-danger">*</span>
            <i class="fas fa-info-circle text-info"
               data-toggle="tooltip"
               data-placement="top"
               title="Property available from {{ $availableFrom->format('d M Y') }}">
            </i>
          </label>
          <input type="date"
                 name="requested_move_in"
                 id="requested_move_in"
                 class="form-control"
                 min="{{ $minDate }}"
                 value="{{ old('requested_move_in') }}">
          @error('requested_move_in')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Remarks (max 100 chars)</label>
          <input type="text" name="remarks" maxlength="100" class="form-control" placeholder="Anything the landlord should know?" value="{{ old('remarks') }}">
          @error('remarks')<div class="text-danger small">{{ $message }}</div>@enderror
        </div>
        {{-- add/update by tanmay das 11-07-26 --}}
        <div class="col-md-6 mb-3">
          <label class="form-label">
            Bi-Weekly income <span class="text-danger">*</span>
          </label>
          <div class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text">$</span>
            </div>
            <input type="number"
                   name="bi_weekly"
                   id="bi_weekly"
                   class="form-control"
                   min="0"
                   step="0.01"
                   value="{{ old('bi_weekly') }}"
                   placeholder="Enter bi-weekly income">
          </div>
          @error('bi_weekly')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>
      </div>
    </div>

    @if($property->agreement_file_path)
    <div class="alert alert-warning mb-4">
        <div class="d-flex align-items-start">
            <i class="fas fa-file-pdf fa-2x mr-3 mt-1"></i>
            <div>
                <p class="mb-2">Please review the lease agreement document before submitting your application.</p>
                @if($property->agreement_file_exists)
                <a href="{{ $property->agreement_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary doc-view-btn"><i class="fas fa-file-pdf mr-1"></i> View Agreement</a>
                @else
                    <span class="text-muted">File not available</span>
                @endif
                <div class="form-check mt-3">
                    <input type="checkbox"
                           class="form-check-input"
                           id="agreement_consent_form"
                           name="agreement_consent"
                           value="1">
                    <label class="form-check-label" for="agreement_consent_form">
                        I confirm that I have read, understood, and agree to the terms and conditions of the Lease Agreement.
                    </label>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="d-flex justify-content-end mb-4">
      <button type="button" class="btn btn-primary" id="propertyApplyBtn">
        <i class="fas fa-paper-plane mr-1"></i> Submit Application
      </button>
    </div>
  </form>
</div>

{{-- add/update by tanmay das 01-08-26: admin-managed checklist, was a hardcoded <ol> --}}
@include('partials.required-documents-modal', [
    'requiredDocuments' => $requiredDocuments,
    'formId' => 'propertyApplyForm',
    'title' => "Required documents for Tenant to apply for a property successfully",
    // add/update by tanmay das 29-08-26: closing the checklist leaves for the dashboard
    'closeUrl' => route('tenant.dashboard'),
    'closeLabel' => 'Close and return to dashboard',
])
@endsection

@push('scripts')
<script>
(function () {
  // add/update by tanmay das 18-07-26
  var tzInput = document.getElementById('submission_tz');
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

  var form = tzInput.closest('form');
  if (form) {
    form.addEventListener('submit', stampTimezone);
  }
})();
</script>

{{-- add/update by tanmay das 23-07-26 - auto-open Required Documents modal on page load; still reopenable via the info button --}}
<script>
$(function () {
    $('#requiredDocsModal').modal('show');
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  // Initialize tooltips
  if (typeof $ !== 'undefined' && $.fn.tooltip) {
    $('[data-toggle="tooltip"]').tooltip();
  }

  const form = document.getElementById('propertyApplyForm');
  const btn  = document.getElementById('propertyApplyBtn');
  const dateInput = document.getElementById('requested_move_in');
  const agreementConsent = document.getElementById('agreement_consent_form');

  // New fields
  const totalOccupants = document.getElementById('total_occupants');
  const adultsInput = document.getElementById('adults');
  const minorsInput = document.getElementById('minors');
  const hasPetsYes = document.getElementById('has_pets_yes');
  const hasPetsNo = document.getElementById('has_pets_no');
  const petTypesContainer = document.getElementById('pet_types_container');
  const petTypesInput = document.getElementById('pet_types');

  // Property pet friendly status
  const isPetFriendly = {{ $property->pet_friendly ? 'true' : 'false' }};

  if (!form || !btn) return;

  // add/update by tanmay das 28-07-26
  // Keep Submit Application disabled until the lease agreement consent checkbox is checked
  // add/update by tanmay das 01-08-26: also require every Required Documents checklist
  // item (see partials.required-documents-modal) and every inline consent checkbox
  // (Consent for credit/background checks, Consent for income verification checks) to
  // be checked -- combined here rather than fought over, since all conditions
  // independently toggle the same button
  var consentCheckboxes = Array.prototype.slice.call(document.querySelectorAll('.js-consent-check'));

  function toggleApplyBtnState() {
    var agreementOk = !agreementConsent || agreementConsent.checked;
    var docsOk = !window.requiredDocsAllChecked || window.requiredDocsAllChecked('requiredDocsModal');
    var consentOk = consentCheckboxes.every(function (cb) { return cb.checked; });
    btn.disabled = !(agreementOk && docsOk && consentOk);
  }
  toggleApplyBtnState();
  if (agreementConsent) {
    agreementConsent.addEventListener('change', toggleApplyBtnState);
  }
  consentCheckboxes.forEach(function (cb) {
    cb.addEventListener('change', toggleApplyBtnState);
  });
  document.addEventListener('requiredDocsChanged', toggleApplyBtnState);

  // Calculate minors when adults or total occupants change
  function calculateMinors() {
    const total = parseInt(totalOccupants?.value) || 0;
    const adults = parseInt(adultsInput?.value) || 0;

    if (total > 0 && adults >= 0) {
      const minors = Math.max(0, total - adults);
      if (minorsInput) minorsInput.value = minors;
    } else if (total > 0 && adultsInput?.value === '') {
      if (minorsInput) minorsInput.value = total;
    }
  }

  // Validate adults vs total occupants
  function validateAdults() {
    const total = parseInt(totalOccupants?.value) || 0;
    const adults = parseInt(adultsInput?.value) || 0;

    if (total > 0 && adults > total) {
      Swal.fire({
        icon: 'warning',
        title: 'Invalid Input',
        text: 'Number of adults cannot exceed total occupants.',
        confirmButtonColor: '#3085d6',
        confirmButtonText: 'OK'
      });
      adultsInput.value = total;
      calculateMinors();
      return false;
    }
    return true;
  }

  // Show/hide pet types field
  function togglePetTypes() {
    if (hasPetsYes?.checked) {
      // If property is not pet friendly, prevent selecting "Yes"
      if (!isPetFriendly) {
        Swal.fire({
          icon: 'error',
          title: 'Cannot Apply',
          text: 'This property is NOT pet friendly. You cannot apply with pets.',
          confirmButtonColor: '#3085d6',
          confirmButtonText: 'OK'
        });
        hasPetsYes.checked = false;
        hasPetsNo.checked = true;
        return;
      }

      petTypesContainer.style.display = 'block';
      if (petTypesInput) petTypesInput.setAttribute('data-required', 'true');
    } else {
      petTypesContainer.style.display = 'none';
      if (petTypesInput) {
        petTypesInput.removeAttribute('data-required');
        petTypesInput.value = '';
      }
    }
  }

  // Event listeners for occupants calculation
  if (totalOccupants) {
    totalOccupants.addEventListener('input', function() {
      const value = parseInt(this.value) || 0;
      if (value < 1) this.value = 1;
      calculateMinors();
    });
  }

  if (adultsInput) {
    adultsInput.addEventListener('input', function() {
      validateAdults();
      calculateMinors();
    });
  }

  // Event listeners for pets
  if (hasPetsYes) hasPetsYes.addEventListener('change', togglePetTypes);
  if (hasPetsNo) hasPetsNo.addEventListener('change', togglePetTypes);

  // Initialize pet types visibility
  togglePetTypes();
  calculateMinors();

  // Function to validate all required fields
  function validateForm() {
    let errors = [];

    // Validate total occupants
    if (!totalOccupants || !totalOccupants.value) {
      errors.push('Please enter total number of occupants.');
    } else if (parseInt(totalOccupants.value) < 1) {
      errors.push('Total occupants must be at least 1.');
    }

    // Validate adults
    if (!adultsInput || !adultsInput.value) {
      errors.push('Please enter number of adults.');
    } else if (parseInt(adultsInput.value) < 1) {
      errors.push('Number of adults must be at least 1.');
    }

    // Validate pets
    const hasPets = hasPetsYes?.checked ? '1' : (hasPetsNo?.checked ? '0' : null);
    if (!hasPets) {
      errors.push('Please indicate if you have pets.');
    } else if (hasPets === '1') {
      // Check if property is pet friendly
      if (!isPetFriendly) {
        errors.push('This property is NOT pet friendly. You cannot apply with pets.');
      } else if (!petTypesInput?.value || petTypesInput.value.trim() === '') {
        errors.push('Please describe your pets (type and count).');
      } else if (petTypesInput?.value && petTypesInput.value.length > 100) {
        errors.push('Pet description cannot exceed 100 characters.');
      }
    }

    // add/update by tanmay das 11-07-26
    // Validate bi-weekly income
    const biWeeklyInput = document.getElementById('bi_weekly');
    if (!biWeeklyInput || biWeeklyInput.value === '') {
      errors.push('Please enter your bi-weekly income.');
    } else if (parseFloat(biWeeklyInput.value) < 0) {
      errors.push('Bi-weekly income cannot be negative.');
    }

    // Validate date
    if (!dateInput || !dateInput.value) {
      errors.push('Please select a move-in date.');
    } else {
      const selectedDate = new Date(dateInput.value);
      const minDate = new Date(dateInput.min);
      const maxDate = new Date(dateInput.max);

      if (selectedDate < minDate) {
        errors.push('Please select a date after the property becomes available.');
      } else if (selectedDate > maxDate) {
        errors.push('Please select a date within 3 months of the available date.');
      }
    }

    // Validate agreement consent
    @if($property->agreement_file_path)
      if (!agreementConsent || !agreementConsent.checked) {
        errors.push('Please read and agree to the lease agreement.');
      }
    @endif

    // Validate the province tenancy forms and other required file uploads
    const requiredFiles = document.querySelectorAll('.upload-input[data-required="true"]');
    requiredFiles.forEach(fileInput => {
      if (!fileInput.files || fileInput.files.length === 0) {
        const label = fileInput.closest('.upload-tile');
        const title = label?.querySelector('.title')?.innerText || 'File';
        errors.push(`Please upload ${title}.`);
      }
    });

    // add/update by tanmay das 29-08-26: the ID proof tiles accept an image as well as a PDF,
    // but an image is capped at 1MB server-side. Catch it here first -- a failed submit clears
    // every file input on the page, so the tenant would have to re-pick all of them.
    document.querySelectorAll('.upload-input[data-image-max-bytes]').forEach(fileInput => {
      const file = fileInput.files && fileInput.files[0];
      if (!file) return;
      const maxBytes = parseInt(fileInput.dataset.imageMaxBytes, 10);
      if (file.type.startsWith('image/') && file.size > maxBytes) {
        const title = fileInput.closest('.upload-tile')?.querySelector('.title')?.innerText || 'Image';
        const mb = (file.size / (1024 * 1024)).toFixed(1);
        errors.push(`${title}: the image is ${mb}MB. Please upload an image of 1MB or less.`);
      }
    });

    return errors;
  }

  // Function to display errors using SweetAlert
  function showValidationErrors(errors) {
    if (errors.length === 0) return true;

    let errorHtml = '<ul style="text-align: left; margin-bottom: 0;">';
    errors.forEach(error => {
      errorHtml += `<li>${error}</li>`;
    });
    errorHtml += '</ul>';

    Swal.fire({
      icon: 'error',
      title: 'Validation Error',
      html: errorHtml,
      confirmButtonColor: '#3085d6',
      confirmButtonText: 'OK'
    });

    return false;
  }

  // Date validation on change (optional, just provide feedback)
  if (dateInput) {
    dateInput.addEventListener('change', function() {
      const selectedDate = new Date(this.value);
      const minDate = new Date(this.min);
      const maxDate = new Date(this.max);

      if (selectedDate < minDate) {
        Swal.fire({
          icon: 'warning',
          title: 'Invalid Date',
          text: 'Please select a date after the property becomes available.',
          confirmButtonColor: '#3085d6',
          confirmButtonText: 'OK'
        });
        this.value = '';
      } else if (selectedDate > maxDate) {
        Swal.fire({
          icon: 'warning',
          title: 'Invalid Date',
          text: 'Please select a date within 3 months of the available date.',
          confirmButtonColor: '#3085d6',
          confirmButtonText: 'OK'
        });
        this.value = '';
      }
    });
  }

  const originalHTML = btn.innerHTML;
  let isSubmitting = false;

  function lockBtn() {
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>Submitting...';
  }

  function unlockBtn() {
    btn.disabled = false;
    btn.innerHTML = originalHTML;
  }

  async function submitForm() {
    if (isSubmitting) return;

    // Validate form first
    const errors = validateForm();
    if (!showValidationErrors(errors)) {
      return;
    }

    isSubmitting = true;

    Swal.fire({
      title: 'Submit Application?',
      html: 'You won\'t be able to edit these documents after submission.<br><strong>Please review all documents carefully before proceeding.</strong>',
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#28a745',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Yes, Submit Application',
      cancelButtonText: 'Review Again',
      reverseButtons: true,
      allowOutsideClick: false,
      allowEscapeKey: true
    }).then((result) => {
      if (result.isConfirmed) {
        lockBtn();

        // Show loading indicator
        Swal.fire({
          title: 'Submitting Application...',
          text: 'Please wait while we process your application.',
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false,
          didOpen: () => {
            Swal.showLoading();
          }
        });

        // Submit the form
        form.submit();
      } else {
        isSubmitting = false;
      }
    });
  }

  // Handle button click
  btn.addEventListener('click', function(e) {
    e.preventDefault();
    submitForm();
  });

  // Handle form submit (as a backup)
  form.addEventListener('submit', function(e) {
    e.preventDefault();
    if (!isSubmitting) {
      submitForm();
    }
  });
});
</script>
@endpush
