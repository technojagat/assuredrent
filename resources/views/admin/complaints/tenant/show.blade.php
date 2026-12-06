@extends('layouts.admin')
@section('title','Complaint Details')

@section('content')
@php
  use Carbon\Carbon;
  $rawDate = $complaint->complaint_date ?? $complaint->created_at;
  $dateStr = $rawDate ? Carbon::parse($rawDate)->format('d M Y') : '—';
@endphp

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0">
      <i class="fas fa-file-alt mr-2"></i> Complaint Details 
      <span class="badge badge-dark mr-2" style="font-size: 0.9rem;">
        <i class="fas fa-hashtag"></i>{{ $complaint->complaint_id }}
      </span>
    </h4>
    <a href="{{ route('admin.complaints.tenant.index') }}" class="btn btn-light btn-sm ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back
    </a>
  </div>

  <div class="card-body">
    <div class="row">
      {{-- Complaint Info --}}
      <div class="col-md-6">
        <h5 class="mb-2">Complaint</h5>
        <ul class="list-unstyled">
          <li>
            <strong>Date:</strong> {{ $dateStr }}
          </li>
          <li>
            <strong>Status:</strong>
            @php
              $s = strtolower($complaint->status ?? 'pending');
              $badge = $s === 'approved' ? 'success' : ($s === 'rejected' ? 'danger' : 'warning');
            @endphp
            <span class="badge badge-{{ $badge }}" style="text-transform: capitalize;">
              {{ $s }}
            </span>
          </li>

          @if($complaint->reject_reason)
            <li><strong>Reject Reason:</strong> {{ $complaint->reject_reason }}</li>
          @endif

          <li><strong>Remark:</strong> {{ $complaint->remark ?? '—' }}</li>

          @if (\App\Support\StoredFile::exists($complaint->document_path))
            <li>
              <strong>Document:</strong>
              <a href="{{ asset('public/'.$complaint->document_path) }}" target="_blank">View</a>
            </li>
          @endif
        </ul>
      </div>

      {{-- Tenant/Landlord Info --}}
      <div class="col-md-6">
        <h5 class="mb-2">Tenant Details</h5>
        <ul class="list-unstyled">
          <li>
            <strong>Tenant:</strong> {{ $complaint->tenant->name ?? '—' }}
            @if(!empty($complaint->tenant->tenant_id))
              ({{ $complaint->tenant->tenant_id }})
            @endif
          </li>
          <li>
            <strong>Landlord:</strong> {{ $complaint->landlord->name ?? '—' }}
            @if(!empty($complaint->landlord->landlord_id))
              ({{ $complaint->landlord->landlord_id }})
            @endif
          </li>
          @if($complaint->application)
            <li><strong>Application ID:</strong> <span class="application-no">{{ $complaint->application->application_id }}</span></li>
          @endif
          @if($complaint->property)
            <li><strong>Property:</strong> <span class="property-name">{{ $complaint->property->property_title ?? $complaint->property->title ?? '—' }}</span></li>
          @endif
        </ul>
      </div>
    </div>

    <hr>

    {{-- Action Buttons --}}
    <div class="d-flex">
      @if(($complaint->status ?? 'pending') === 'pending')
        <button class="btn btn-success mr-2" data-toggle="modal" data-target="#modalApprove">
          <i class="fas fa-check mr-1"></i> Approve
        </button>
        <button class="btn btn-danger" data-toggle="modal" data-target="#modalReject">
          <i class="fas fa-times mr-1"></i> Reject
        </button>
      @else
        <span class="text-muted">This complaint has been {{ strtolower($complaint->status) }}.</span>
      @endif
    </div>
  </div>
</div>

{{-- Approve Modal --}}
<div class="modal fade" id="modalApprove" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" action="{{ route('admin.complaints.tenant.approve', $complaint) }}">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Confirm Approval</h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          Are you sure you want to approve this complaint?
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success">Approve</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- Reject Modal --}}
<div class="modal fade" id="modalReject" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form method="post" action="{{ route('admin.complaints.tenant.reject', $complaint) }}">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Reject Complaint</h5>
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Reject Reason (optional)</label>
            <textarea class="form-control" name="reject_reason" rows="4" placeholder="Add a reason (visible in email)"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger">Reject</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
