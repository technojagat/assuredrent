@extends('layouts.admin')
@section('title','Background Check – Review & Proceed')
@php
use Illuminate\Support\Str;
@endphp
@section('content')
<div class="container">

@if(isset($results['error']))
  <div class="alert alert-danger">
    CanLII error (HTTP {{ $results['status'] ?? '—' }})<br>
    <pre class="small mb-0">{{ $results['body'] ?? 'No body' }}</pre>
    @if(!empty($results['url']))
      <div class="small text-muted">URL: {{ $results['url'] }}</div>
    @endif
  </div>
@endif


  <h4>Background Check (Legal Database)</h4>
  <p class="mb-2">Query: <em>{{ $query }}</em></p>

  <div class="card mb-3">
    <div class="card-body">
      <div class="mb-2">
        <strong>Results in this response:</strong> {{ number_format($count) }}
      </div>
      <div class="mb-2">
        <strong>Price:</strong> ${{ number_format($unitPrice, 2) }} + HST (13%) = ${{ number_format($total, 2) }}
      <!--   <small class="text-muted d-block">This price covers <u>the entire API response</u> (not per row).</small> -->
      </div>

      <div class="alert alert-warning">
        <strong>Disclaimer:</strong> Data comes from external sources (CANLII / Connects) and may not be accurate or correspond to the tenant you are evaluating.
        If you cannot find the correct person, we are not responsible and payment will not be reimbursed.
      </div>

      <form method="POST" action="{{ route('landlord.applications.background.simulate', $application) }}">
        @csrf
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" name="accept" id="acc" required>
          <label class="form-check-label" for="acc">I accept the disclaimer (non-refundable).</label>
        </div>

        <div class="btn-group" role="group">
          <button class="btn btn-primary" name="result" value="success">Simulate Payment Success</button>
          <button class="btn btn-outline-danger" name="result" value="failed">Simulate Payment Failed</button>
        </div>
      </form>
    </div>
  </div>

  <a href="{{ route('landlord.applications.background.index', $application) }}" class="btn btn-sm btn-outline-secondary">
    <i class="fas fa-arrow-left"></i> Back
  </a>
</div>
@endsection
