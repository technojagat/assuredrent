@extends('layouts.admin')
@section('title','Step 1: Present Information')

@section('content')
@include('tenant.partials.wizard-progress', ['currentStep' => 1])

<div class="card">
  <div class="card-header spc-cheader">
    <h4 class="text-dark">Step 1: Present Information</h4>
  </div>
  <div class="card-body">
    @if(session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
      <div class="alert alert-danger">
        <ul class="mb-0">
          @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    {{-- add/update by tanmay das 15-09-26: deliberately NOT id="step1Form" - layouts/partials/custom-script.blade.php
         has a legacy script keyed on that id which re-validates the whole form on every change and disables Next.
         With tabs, that yanked tenants off the Screening tab whenever they clicked an answer. --}}
    <form method="POST" action="{{ route('tenant.app.step1.store') }}" class="js-lock-on-submit" id="tenantStep1Form">
      @csrf

      {{-- add/update by tanmay das 15-09-26: step 1 is two tabs of ONE form - both tabs are saved together by
           Next. "Continue to Screening" checks the first tab before moving on. --}}
      <ul class="nav nav-tabs mb-3" id="step1Tabs" role="tablist">
        <li class="nav-item">
          <a class="nav-link active" id="address-tab" data-toggle="tab" href="#address-pane" role="tab" aria-controls="address-pane" aria-selected="true">
            <i class="fas fa-home mr-1"></i> Address &amp; Tenancy
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" id="screening-tab" data-toggle="tab" href="#screening-pane" role="tab" aria-controls="screening-pane" aria-selected="false">
            <i class="fas fa-clipboard-check mr-1"></i> Screening
          </a>
        </li>
      </ul>

      <div class="tab-content">
        <div class="tab-pane fade show active" id="address-pane" role="tabpanel" aria-labelledby="address-tab">
          @include('tenant.partials.present-info-fields', ['profile' => $profile ?? null])
        </div>
        <div class="tab-pane fade" id="screening-pane" role="tabpanel" aria-labelledby="screening-tab">
          @include('tenant.partials.screening-fields', ['profile' => $profile ?? null, 'vehicleRows' => $vehicleRows ?? []])
        </div>
      </div>

      <div class="d-flex justify-content-end mt-3">
        <button type="button" class="btn btn-outline-secondary mr-auto" id="step1BackBtn" hidden>
          <i class="fas fa-arrow-left mr-1"></i> Back to Address
        </button>
        <button type="button" class="btn btn-primary" id="step1ContinueBtn">
          Continue to Screening <i class="fas fa-arrow-right ml-1"></i>
        </button>
        <button type="submit" class="btn btn-primary js-primary-submit" id="step1NextBtn" hidden>
          Next <i class="fas fa-arrow-right ml-1"></i>
        </button>
      </div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
// add/update by tanmay das 15-09-26: step 1 tabs.
document.addEventListener('DOMContentLoaded', function () {
    const form        = document.getElementById('tenantStep1Form');
    const continueBtn = document.getElementById('step1ContinueBtn');
    const backBtn     = document.getElementById('step1BackBtn');
    const nextBtn     = document.getElementById('step1NextBtn');
    if (!form || !continueBtn || !window.jQuery) return;

    const tabLink = paneId => $('#step1Tabs a[href="#' + paneId + '"]');

    // Continue on the first tab; Back + Next (the real submit) on the Screening tab.
    tabLink('address-pane').add(tabLink('screening-pane')).on('shown.bs.tab', function (e) {
        const onScreening = e.target.getAttribute('href') === '#screening-pane';
        continueBtn.hidden = onScreening;
        backBtn.hidden     = !onScreening;
        nextBtn.hidden     = !onScreening;
    });

    continueBtn.addEventListener('click', function () {
        const invalid = Array.from(document.getElementById('address-pane').querySelectorAll('input, select, textarea'))
            .find(field => !field.checkValidity());
        if (invalid) {
            invalid.reportValidity();
            return;
        }
        tabLink('screening-pane').tab('show');
        document.getElementById('step1Tabs').scrollIntoView({ behavior: 'smooth', block: 'start' });
    });

    backBtn.addEventListener('click', function () {
        tabLink('address-pane').tab('show');
    });

    // A required field on the tab that isn't showing can't display the browser's message, so Next would
    // silently do nothing. When Next is clicked (pressing Enter in a field clicks it too) and the first
    // invalid field is on the hidden tab, bring that tab forward and let the browser point at the field.
    // This deliberately does NOT listen for "invalid" events: any script calling checkValidity() fires those,
    // and reacting to them switched tabs while the tenant was just clicking an answer.
    nextBtn.addEventListener('click', function (e) {
        const firstInvalid = form.querySelector('input:invalid, select:invalid, textarea:invalid');
        const pane = firstInvalid ? firstInvalid.closest('.tab-pane') : null;
        if (pane && !pane.classList.contains('active')) {
            e.preventDefault();
            tabLink(pane.id).one('shown.bs.tab', () => firstInvalid.reportValidity()).tab('show');
        }
    });

    // After a failed server-side validation, open the tab holding the first field with an error.
    const errorFields = @json($errors->keys());
    if (errorFields.length) {
        const parts = errorFields[0].split('.');
        const name  = parts[0] + parts.slice(1).map(part => '[' + part + ']').join('');
        const field = form.querySelector('[name="' + name + '"]') || form.querySelector('[name^="' + parts[0] + '"]');
        const pane  = field ? field.closest('.tab-pane') : null;
        if (pane) {
            tabLink(pane.id).tab('show');
        }
    }
});
</script>
@endpush
