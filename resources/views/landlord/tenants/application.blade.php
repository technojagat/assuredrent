@extends('layouts.admin')
@section('title', 'View Application')

@section('content')
<div class="container py-4">
<h3 class="mb-4">Tenant Application for {{ $tenant->name }}</h3>

<a href="{{ route('landlord.tenants.index') }}" class="btn btn-secondary btn-sm mb-3">
  <i class="fas fa-arrow-left"></i> Back to Tenants
</a>
@if (!$application)
  <div class="alert alert-warning">
    <i class="fas fa-info-circle"></i> The tenant has not submitted an application yet.
  </div>
@else
  {{-- Show the application details --}}
<div class="row">
  <div class="col-md-6">
    <div class="card mb-4">
    <div class="card-header card-header-dark"><strong>Submitted Documents</strong></div>
    <div class="card-body">
      {{-- add/update by tanmay das 17-08-26: label comes from the province form labels captured
           on the application instead of the Ontario-only "OREA 400". The column is
           orea_400_form (orea_400 doesn't exist, so this always read "Not uploaded"), and the
           uploads live under public/upload/..., not public/storage/. --}}
      @php($__labels = $application->formLabels())
      @if ($__labels['form_2_enabled'])
      <p><strong>{{ $__labels['form_2'] }}:</strong>
        @if (\App\Support\StoredFile::exists($application->orea_400_form))
          <a href="{{ asset('public/' . $application->orea_400_form) }}" target="_blank" class="btn btn-sm btn-outline-primary">Download</a>
        @else
          <span class="text-muted">Not uploaded</span>
        @endif
      </p>
      @endif

      <p><strong>Paystubs:</strong>
        @if (!empty($application->paystubs))
          @foreach ($application->paystubs as $path)
            <a href="{{ asset('public/storage/' . $path) }}" target="_blank" class="btn btn-sm btn-outline-primary mb-1">Paystub</a>
          @endforeach
        @else
          <span class="text-muted">Not uploaded</span>
        @endif
      </p>

      <p><strong>Credit Report:</strong>
        @if (\App\Support\StoredFile::exists($application->credit_report))
          <a href="{{ asset('public/storage/' . $application->credit_report) }}" target="_blank" class="btn btn-sm btn-outline-primary">Download</a>
        @else
          <span class="text-muted">Not uploaded</span>
        @endif
      </p>

      <p><strong>Bank Statements:</strong>
        @if (!empty($application->bank_statements))
          @foreach ($application->bank_statements as $path)
            <a href="{{ asset('public/storage/' . $path) }}" target="_blank" class="btn btn-sm btn-outline-primary mb-1">Statement</a>
          @endforeach
        @else
          <span class="text-muted">Not uploaded</span>
        @endif
      </p>
    </div>
  </div>
  <div class="card mb-4">
    <div class="card-header card-header-dark"><strong>Current Residence</strong></div>
    <div class="card-body">
      <p><strong>Address:</strong> {{ $application->current_address }}</p>
      <p><strong>Current Landlord:</strong> {{ $application->current_landlord_name }}</p>
    </div>
  </div>
  </div>

  <div class="col-md-6">
    <div class="card mb-4">
    <div class="card-header card-header-dark"><strong>References</strong></div>
    <div class="card-body">
      @foreach ($application->references as $ref)
        <div class="mb-3">
          <p><strong>Name:</strong> {{ $ref->name }}</p>
          <p><strong>Address:</strong> {{ $ref->address }}</p>
          <p><strong>Phone:</strong> {{ $ref->phone }}</p>
          <p><strong>Email:</strong> {{ $ref->email }}</p>
          <p><strong>Years Known:</strong> {{ $ref->years_known }}</p>
          <p><strong>Relation:</strong> {{ $ref->relation_name ?? '—' }}</p>
          @if (\App\Support\StoredFile::exists($ref->reference_file))
            <p><strong>Reference File:</strong>
              <a href="{{ asset('public/storage/' . $ref->reference_file) }}" target="_blank" class="btn btn-sm btn-outline-primary">Download</a>
            </p>
          @endif
          <hr>
        </div>
      @endforeach
    </div>
  </div>
  </div>
</div>

  @endif
</div>
@endsection
