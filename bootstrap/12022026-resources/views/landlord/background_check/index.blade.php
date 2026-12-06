@extends('layouts.admin')
@section('title','Background Check')
@section('content')
<div class="container">
  <h4>Background Check (Legal Database)</h4>
  <p class="small text-muted mb-3">
    Optional tool. We do not store external search results; data is transient.
  </p>

  @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

  <div class="card">
    <div class="card-body">
      <form method="GET" action="{{ route('landlord.applications.background.search', $application) }}" class="row g-2">
        <div class="col-md-6">
          <label class="form-label">Name to search (exact phrase)</label>
          <input type="text" name="q" value="{{ old('q', $defaultName) }}" class="form-control" required>
          <small class="text-muted">We’ll search CANLII with an exact-phrase query.</small>
        </div>
        <div class="col-md-6 d-flex align-items-end">
          <button class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
        </div>
      </form>
    </div>
  </div>

  <div class="mt-3">
    <h6>In-house Rating</h6>
    <p class="text-muted mb-0">Coming soon.</p>
  </div>

  <a href="{{ route('landlord.applications.show', $application) }}" class="btn btn-sm btn-outline-secondary mt-3">
    <i class="fas fa-arrow-left"></i> Back to Application
  </a>
</div>
@endsection
