@extends('layouts.admin')
@section('title','Tenant Complaint — '.$tenant->name)

@section('content')
@php
  use Carbon\Carbon;
  $rawDate = $complaint->complaint_date ?? $complaint->created_at;
  $dateStr = $rawDate ? Carbon::parse($rawDate)->format('d M Y') : '—';

  $rawMoveIn = $app->final_move_on_date ?? null;
  $moveInStr = $rawMoveIn ? Carbon::parse($rawMoveIn)->format('d M Y') : '—';
@endphp

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0">
      <i class="fas fa-file-alt mr-2"></i> Complaint Details
      @if(!empty($complaint->complaint_id))
        <span class="badge badge-dark ml-2" style="font-size: 0.9rem;">
          <i class="fas fa-hashtag"></i> {{ $complaint->complaint_id }}
        </span>
      @endif
    </h4>
    <a href="{{ url()->previous() }}" class="btn btn-light btn-sm ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back
    </a>
  </div>

  <div class="card-body">
    <div class="row">

      {{-- Tenant Details (left) --}}
      <div class="col-md-6 mb-4">
        <h5 class="mb-2"><i class="fas fa-user mr-1"></i> Tenant Details</h5>
        <div class="table-responsive">
          <table class="table table-kv mb-0">
            <tbody>
              <tr><th>Name</th>
                <td>
                  {{ $tenant->name ?? '—' }}
                  @if((int)$complaint->tenant_id === (int)auth()->id())
                    <span class="text-success">(you)</span>
                  @endif
                </td>
              </tr>
              <tr><th>Email</th><td>{{ $tenant->email ?? '—' }}</td></tr>
              <tr><th>Phone</th><td>{{ $tenant->mobile ?? '—' }}</td></tr>
              <tr><th>Property</th><td><span class="property-name">{{ $property->property_title ?? '—' }}</span></td></tr>
              <tr><th>Application #</th><td><span class="application-no">{{ $app->application_id ?? '—' }}</span></td></tr>
              <tr><th>Final Move-in</th><td>{{ $moveInStr }}</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      {{-- Complaint Details (right) --}}
      <div class="col-md-6 mb-4">
        <h5 class="mb-2"><i class="fas fa-file mr-1"></i> Submitted Complaint</h5>
        <div class="table-responsive">
          <table class="table table-kv mb-3">
            <tbody>
              <tr>
                <th>Complaint ID</th>
                <td>{{ $complaint->complaint_id ?? '—' }}</td>
              </tr>
              <tr>
                <th>Complaint Date</th>
                <td>{{ $dateStr }}</td>
              </tr>
              <tr>
                <th>Status</th>
                <td>
                  @php
                    $status = strtolower($complaint->status ?? 'pending');
                    $badge = $status === 'approved' ? 'success' : ($status === 'rejected' ? 'danger' : 'warning');
                  @endphp
                  <span class="badge badge-{{ $badge }}">{{ ucfirst($status) }}</span>
                </td>
              </tr>
              @if($complaint->reject_reason)
              <tr>
                <th>Reject Reason</th>
                <td>
                  {{ $complaint->reject_reason }}
                </td>
              </tr>
              @endif
              <tr>
                <th>Document</th>
                <td>
                  @if (\App\Support\StoredFile::exists($complaint->document_path))
                    <a href="{{ asset('public/'.$complaint->document_path) }}" target="_blank">View document</a>
                  @else
                    —
                  @endif
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="border rounded p-3 bg-light">
          <h6 class="mb-2"><i class="fas fa-comment mr-1"></i> Remark</h6>
          <div>{{ $complaint->remark ?: '—' }}</div>
        </div>
      </div>

    </div>
  </div>
</div>
@endsection
