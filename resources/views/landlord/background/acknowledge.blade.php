{{-- add/update by tanmay das 03-08-26: acknowledgement gate shown before a landlord can open the
     tenant background-check flow for an application. Reuses the same admin-managed checklist
     modal (partials.required-documents-modal) used on Create Property / Apply to Property --
     Accept stays disabled until every item is checked, and the server re-validates on submit
     (BackgroundCheckController::acknowledge). Dismissible (close button) since closing it just
     leaves the landlord on this page -- no protected content is rendered behind it. --}}
@extends('layouts.admin')
@section('title','Background Check — Acknowledgement Required')

@section('content')
<div class="card shadow-sm mx-auto" style="max-width:640px;">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-shield-alt mr-2 text-primary"></i>Acknowledgement Required</h4>
  </div>
  <div class="card-body text-center py-5">
    <p class="mb-1">
      Before you can run a tenant background check for
      <strong>Application #{{ $application->application_id }}</strong>,
      please review and accept the terms below.
    </p>
    <p class="text-muted small mb-3">The popup will appear automatically.</p>
    <a href="{{ route('landlord.dashboard') }}" class="btn btn-outline-secondary btn-sm">
      <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
    </a>
  </div>
</div>

<form id="bgCheckAckForm" method="POST" action="{{ route('landlord.applications.background.acknowledge', $application) }}">
  @csrf
</form>

@include('partials.required-documents-modal', [
    'requiredDocuments' => $items,
    'formId' => 'bgCheckAckForm',
    'modalId' => 'bgCheckAckModal',
    'title' => 'Accept Terms & Conditions',
    'introText' => 'Please read and accept the following before you can proceed with the tenant background check for this application.',
    'dismissible' => true,
    'googleStyle' => true,
])

<script>
  $(function () {
    $('#bgCheckAckModal').modal('show');
  });

  document.getElementById('bgCheckAckModalAcceptBtn').addEventListener('click', function () {
    document.getElementById('bgCheckAckForm').submit();
  });
</script>
@endsection
