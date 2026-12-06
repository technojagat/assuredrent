@extends('layouts.admin')
@section('title','Step 2: References')

@section('content')
@include('tenant.partials.wizard-progress', ['currentStep' => 2])

@php
  $refs = auth()->user()->tenantReferences ?? collect();
  $count = $refs->count();
  $remaining = max(0, 2 - $count);
  $canAdd = $count < 2;
@endphp

<div class="card form-card">
  <div class="card-header spc-cheader d-flex justify-content-between align-items-center">
    <h4 class="mb-0">Step 2: References</h4>
    <small class="text-muted">
      Add Minimum <strong>1 Reference</strong>, Maximum <strong>2 References</strong>. Remaining: <strong>{{ $remaining }}</strong>
    </small>
  </div>

  <div class="card-body">
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error'))   <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if($errors->any())     <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    {{-- ADD FORM (hidden/locked when at limit) --}}
    @if($canAdd)
      <form method="POST" action="{{ route('tenant.app.step2.store') }}" class="mb-4 js-lock-on-submit" id="addRefForm" enctype="multipart/form-data">
        @csrf

        {{-- Reference form with address fields --}}
        @include('tenant.partials.reference-form')

        <div class="mt-2">
          <button class="btn btn-primary js-primary-submit" style="float: right;">
            <i class="fas fa-plus mr-1"></i> Add Reference
          </button>
          <br/>
        </div>

      </form>
    @else
      <div class="alert alert-info mb-4">
        You've reached the maximum of <strong>2</strong> references. Delete one if you need to add another.
      </div>
    @endif

    <h5 class="mb-2">My References</h5>
    {{-- add/update by tanmay das 01-11-26: table-responsive so the 8-column table scrolls sideways on phones instead of widening the page --}}
    <div id="refsTable" class="table-responsive">
      <table class="table table-bordered table-striped">
        <thead>
          <tr>
            <th style="width: 18%;">Name</th>
            <th style="width: 15%;">Email</th>
            <th style="width: 12%;">Phone</th>
            <th style="width: 12%;">Relation</th>
            <th style="width: 10%;">Years Known</th>
            <th style="width: 18%;">Address</th>
            <th style="width: 10%;">Ref File</th>
            <th style="width: 5%;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($refs as $ref)
            <tr class="js-ref-row">
              <td>{{ $ref->name }}</td>
              <td>{{ $ref->email ?? '—' }}</td>
              <td>{{ $ref->phone ?? '—' }}</td>
              <td>{{ $ref->relation_name ?? '—' }}</td>
              <td>{{ $ref->years_known ?? '—' }}</td>
              <td>
                @php
                  // Build full address from components
                  $addressParts = [];
                  
                  // Add house number and street
                  if ($ref->house_no || $ref->street) {
                      $addressParts[] = trim($ref->house_no . ' ' . $ref->street);
                  }
                  
                  // Add city
                  if ($ref->city) {
                      $addressParts[] = $ref->city;
                  }
                  
                  // Add province
                  if ($ref->province) {
                      $addressParts[] = $ref->province;
                  }
                  
                  // Add postal code
                  if ($ref->postal_code) {
                      $addressParts[] = $ref->postal_code;
                  }
                  
                  // Add country (if not Canada or if specified)
                  if ($ref->country) {
                      $addressParts[] = $ref->country;
                  }
                  
                  $fullAddress = implode(', ', array_filter($addressParts));
                @endphp
                
                @if($fullAddress)
                  <span title="{{ $fullAddress }}">{{ Str::limit($fullAddress, 30) }}</span>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td>
                @if (\App\Support\StoredFile::exists($ref->reference_file))
                  <a href="{{ asset('public/'.$ref->reference_file) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-file"></i> View
                  </a>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td>
                <form action="{{ route('tenant.references.destroy', $ref) }}"
                      method="POST"
                      onsubmit="return confirm('Delete this reference?')">
                  @csrf
                  @method('DELETE')
                  <button class="btn btn-sm btn-danger" title="Delete">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center text-muted">No references yet.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="d-flex justify-content-between mt-3">
      <a href="{{ route('tenant.app.step1') }}" class="btn btn-sm btn-light">
        <i class="fas fa-arrow-left mr-1"></i> Back
      </a>

      {{-- Next is enabled when ≥ 1 reference exists --}}
      <a href="{{ route('tenant.app.step3') }}" 
         class="btn btn-primary {{ $count >= 1 ? '' : 'disabled' }}" 
         id="step2NextBtn" 
         aria-disabled="{{ $count >= 1 ? 'false' : 'true' }}">
        Next <i class="fas fa-arrow-right ml-1"></i>
      </a>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function () {
  // Phone mask for the add form
  const phone = document.querySelector('input[name="phone"]');
  if (phone) {
    phone.addEventListener('input', function (e) {
      let v = e.target.value.replace(/[^\d]/g, '').slice(0, 10);
      if (v.length > 6) {
        e.target.value = `${v.slice(0,3)}-${v.slice(3,6)}-${v.slice(6)}`;
      } else if (v.length > 3) {
        e.target.value = `${v.slice(0,3)}-${v.slice(3)}`;
      } else {
        e.target.value = v;
      }
    });
  }

  // Update next button state based on number of references
  const nextBtn = document.querySelector('#step2NextBtn');
  
  function updateNextState() {
    const rows = document.querySelectorAll('#refsTable .js-ref-row').length;
    if (rows >= 1) {
      nextBtn.classList.remove('disabled');
      nextBtn.setAttribute('aria-disabled', 'false');
      nextBtn.style.pointerEvents = 'auto';
      nextBtn.style.opacity = '1';
    } else {
      nextBtn.classList.add('disabled');
      nextBtn.setAttribute('aria-disabled', 'true');
      nextBtn.style.pointerEvents = 'none';
      nextBtn.style.opacity = '0.65';
    }
  }

  updateNextState();

  // If you have the TenantStep2Guard function
  if (typeof TenantStep2Guard === 'function') {
    TenantStep2Guard({ 
      formSel: '#addRefForm', 
      tableSel: '#refsTable', 
      nextSel: '#step2NextBtn', 
      min: 1, 
      max: 2 
    });
  }

  // Add tooltips for truncated addresses
  const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
  tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
  });
});
</script>

{{-- Add Bootstrap Tooltip initialization if not already present --}}
@if(!config('app.tooltips_initialized'))
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Initialize Bootstrap tooltips if Bootstrap is available
  if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"], [title]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
      return new bootstrap.Tooltip(tooltipTriggerEl);
    });
  }
});
</script>
@php config(['app.tooltips_initialized' => true]) @endphp
@endif
@endpush