@extends('layouts.admin')
@section('title','Background Check Results')
@section('content')
<div class="container">
  <h4>Results for: <em>{{ $query }}</em></h4>

  <div class="alert alert-warning">
    <strong>Disclaimer (must accept before proceeding):</strong>
    Data comes from external sources and may not be accurate or correspond to the tenant you are evaluating.
    If you cannot find the correct person, we are not responsible and payment will not be reimbursed.
  </div>

  <div class="mb-2">
    <strong>Price (display only):</strong>
    ${{ number_format($unitPrice, 2) }} + HST (13%) = ${{ number_format($unitPrice + ($unitPrice * $hstRate), 2) }}
  </div>

  @php $rows = $results['results'] ?? $results['cases'] ?? $results['result'] ?? []; @endphp

  @if(isset($results['error']))
    <div class="alert alert-danger">CanLII error (HTTP {{ $results['status'] ?? '—' }}). Try again later.</div>
  @elseif(empty($rows))
    <div class="alert alert-info">No results found.</div>
  @else
    <div class="table-responsive">
      <table class="table table-striped align-middle">
        <thead>
          <tr>
            <th>#</th>
            <th>Case</th>
            <th>Court</th>
            <th>Date</th>
            <th>Open (External)</th>
            <th>Proceed</th>
          </tr>
        </thead>
        <tbody>
        @foreach($rows as $i => $row)
          @php
            $title = $row['caseName'] ?? ($row['title'] ?? '—');
            $court = $row['court'] ?? ($row['courtName'] ?? '—');
            $date  = $row['decisionDate'] ?? ($row['date'] ?? '—');
            $url   = $row['url'] ?? ($row['documentUrl'] ?? null);
          @endphp
          <tr>
            <td>{{ $i+1 }}</td>
            <td>{{ $title }}</td>
            <td>{{ $court }}</td>
            <td>{{ $date }}</td>
            <td>@if($url)<a href="{{ $url }}" target="_blank" rel="noopener">View</a>@else — @endif</td>
            <td>
              <form method="POST" action="{{ route('landlord.applications.background.simulate', $application) }}">
                @csrf
                <input type="hidden" name="selected_index" value="{{ $i }}">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="accept" id="acc{{ $i }}" required>
                  <label class="form-check-label small" for="acc{{ $i }}">
                    I accept the disclaimer (non-refundable).
                  </label>
                </div>
                <div class="btn-group mt-1" role="group">
                  <button class="btn btn-sm btn-primary" name="result" value="success">
                    Simulate Payment Success
                  </button>
                  <button class="btn btn-sm btn-outline-danger" name="result" value="failed">
                    Simulate Payment Failed
                  </button>
                </div>
              </form>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  @endif

  <a href="{{ route('landlord.applications.background.index', $application) }}" class="btn btn-sm btn-outline-secondary mt-3">
    <i class="fas fa-arrow-left"></i> Back
  </a>
</div>
@endsection
