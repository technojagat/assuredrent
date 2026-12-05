@extends('layouts.admin')
@section('title','Background Check – Failed (Simulated)')
@section('content')
<div class="container">
  <div class="alert alert-danger">
    <strong>Payment Failed (Simulated).</strong> You can try again or return to the application.
  </div>
  <a href="{{ route('landlord.applications.background.index', $application) }}" class="btn btn-sm btn-primary">
    Try Again
  </a>
  <a href="{{ route('landlord.applications.show', $application) }}" class="btn btn-sm btn-outline-secondary">
    Back to Application
  </a>
</div>
@endsection
