@extends('layouts.admin')
@section('title','Add Checklist Item')

{{-- add/update by tanmay das 01-08-26 --}}
@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-plus-circle mr-2"></i> Add Checklist Item</h4>
    <a href="{{ route('admin.required-documents.index') }}" class="btn btn-light btn-sm ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back
    </a>
  </div>

  <form method="post" action="{{ route('admin.required-documents.store') }}">
    @csrf
    <div class="card-body">
      <div class="form-group">
        <label>Checklist <span class="text-danger">*</span></label>
        <select name="context" class="form-control" required>
          <option value="landlord_property" {{ old('context', request('context')) === 'landlord_property' ? 'selected' : '' }}>
            Landlord &mdash; Property Checklist
          </option>
          <option value="tenant_application" {{ old('context', request('context')) === 'tenant_application' ? 'selected' : '' }}>
            Tenant &mdash; Application Checklist
          </option>
          <option value="tenant_application_consent" {{ old('context', request('context')) === 'tenant_application_consent' ? 'selected' : '' }}>
            Tenant &mdash; Application Consent
          </option>
          <option value="landlord_background_check" {{ old('context', request('context')) === 'landlord_background_check' ? 'selected' : '' }}>
            Landlord &mdash; Background Check Acknowledgement
          </option>
          <option value="landlord_income_verification" {{ old('context', request('context')) === 'landlord_income_verification' ? 'selected' : '' }}>
            Landlord &mdash; Income Verification Acknowledgement
          </option>
          <option value="tenant_kyc_verification" {{ old('context', request('context')) === 'tenant_kyc_verification' ? 'selected' : '' }}>
            Tenant &mdash; KYC Verification Acknowledgement
          </option>
          {{-- add/update by tanmay das 30-11-26 --}}
          <option value="landlord_kyc_verification" {{ old('context', request('context')) === 'landlord_kyc_verification' ? 'selected' : '' }}>
            Landlord &mdash; KYC Verification Acknowledgement
          </option>
          {{-- add/update by tanmay das 11-12-26 --}}
          <option value="landlord_criminal_record_check" {{ old('context', request('context')) === 'landlord_criminal_record_check' ? 'selected' : '' }}>
            Landlord &mdash; Criminal Record Check Acknowledgement
          </option>
          {{-- add/update by tanmay das 29-09-26 --}}
          <option value="landlord_contact_request" {{ old('context', request('context')) === 'landlord_contact_request' ? 'selected' : '' }}>
            Landlord &mdash; Contact Info Request Consent
          </option>
          {{-- add/update by tanmay das 06-10-26 --}}
          <option value="tenant_inspection_report" {{ old('context', request('context')) === 'tenant_inspection_report' ? 'selected' : '' }}>
            Tenant &mdash; Inspection Report Consent
          </option>
        </select>
        @error('context')<div class="text-danger small">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label>Item Label <span class="text-danger">*</span></label>
        <input type="text" name="label" value="{{ old('label') }}" class="form-control" maxlength="500" required
               placeholder="e.g. Two pieces of Govt. issued ID">
        @error('label')<div class="text-danger small">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label>Description <span class="text-muted">(optional)</span></label>
        <textarea name="description" class="form-control" rows="2" maxlength="1000"
                  placeholder="e.g. By submitting this application, you acknowledge that the landlord may conduct employment verification...">{{ old('description') }}</textarea>
        <small class="text-muted">Shown as smaller explanatory text below the label, wherever this checklist appears.</small>
        @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
      </div>

      <div class="form-check">
        <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input" {{ old('is_active', true) ? 'checked' : '' }}>
        <label class="form-check-label" for="is_active">Active (shown on the checklist)</label>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end">
      <button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
    </div>
  </form>
</div>
@endsection
