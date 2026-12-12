@extends('layouts.admin')
@section('title','Edit Checklist Item')

{{-- add/update by tanmay das 01-08-26 --}}
@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-edit mr-2"></i> Edit Checklist Item</h4>
    <a href="{{ route('admin.required-documents.index') }}" class="btn btn-light btn-sm ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back
    </a>
  </div>

  <form method="post" action="{{ route('admin.required-documents.update', $requiredDocument) }}">
    @csrf
    @method('PUT')
    <div class="card-body">
      @php
        $contextLabels = [
          'landlord_property' => 'Landlord — Property Checklist',
          'tenant_application' => 'Tenant — Application Checklist',
          'tenant_application_consent' => 'Tenant — Application Consent',
          'landlord_background_check' => 'Landlord — Background Check Acknowledgement',
          'landlord_income_verification' => 'Landlord — Income Verification Acknowledgement',
          'tenant_kyc_verification' => 'Tenant — KYC Verification Acknowledgement',
          'landlord_contact_request' => 'Landlord — Contact Info Request Consent', // add/update by tanmay das 29-09-26
          'landlord_kyc_verification' => 'Landlord — KYC Verification Acknowledgement', // add/update by tanmay das 11-12-26: was missing
          'landlord_criminal_record_check' => 'Landlord — Criminal Record Check Acknowledgement', // add/update by tanmay das 11-12-26
          'tenant_inspection_report' => 'Tenant — Inspection Report Consent', // add/update by tanmay das 06-10-26
        ];
      @endphp
      <div class="form-group">
        <label>Checklist</label>
        <input type="text" class="form-control" disabled
               value="{{ $contextLabels[$requiredDocument->context] ?? $requiredDocument->context }}">
        <small class="text-muted">The checklist an item belongs to can't be changed — delete and re-add under the other tab instead.</small>
      </div>

      <div class="form-group">
        <label>Item Label <span class="text-danger">*</span></label>
        <input type="text" name="label" value="{{ old('label', $requiredDocument->label) }}" class="form-control" maxlength="500" required>
        @error('label')<div class="text-danger small">{{ $message }}</div>@enderror
      </div>

      <div class="form-group">
        <label>Description <span class="text-muted">(optional)</span></label>
        <textarea name="description" class="form-control" rows="2" maxlength="1000">{{ old('description', $requiredDocument->description) }}</textarea>
        <small class="text-muted">Shown as smaller explanatory text below the label, wherever this checklist appears.</small>
        @error('description')<div class="text-danger small">{{ $message }}</div>@enderror
      </div>

      <div class="form-check">
        <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input"
               {{ old('is_active', $requiredDocument->is_active) ? 'checked' : '' }}>
        <label class="form-check-label" for="is_active">Active (shown on the checklist)</label>
      </div>
    </div>

    <div class="card-footer d-flex justify-content-end">
      <button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
    </div>
  </form>
</div>
@endsection
