@extends('layouts.admin')
@section('title','Complaints against Tenants')

@section('content')
@php
  use Carbon\Carbon;
@endphp

<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-exclamation-triangle mr-2"></i> Complaints against Tenants</h4>
  </div>

  <div class="card-body">
    {{-- add/update by tanmay das 19-10-26: status tabs (replaced the dropdown), like the other admin lists --}}
    @php
      $complaintTabs = [
        'pending'  => ['Pending',  'fas fa-hourglass-half', 'warning'],
        'approved' => ['Approved', 'fas fa-check-circle',   'success'],
        'rejected' => ['Rejected', 'fas fa-times-circle',   'danger'],
      ];
    @endphp
    <ul class="nav nav-tabs mb-3">
      @foreach($complaintTabs as $key => [$label, $icon, $color])
        <li class="nav-item">
          <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
             href="{{ route('admin.complaints.tenant.index', $key === 'pending' ? [] : ['status' => $key]) }}"
             @if($tab === $key) aria-current="page" @endif>
            <i class="{{ $icon }} mr-1"></i> {{ $label }}
            <span class="badge badge-pill badge-{{ $color }} ml-1">{{ $counts[$key] }}</span>
          </a>
        </li>
      @endforeach
    </ul>

    {{-- Table --}}
    <div class="table-responsive">
      <table class="table table-sm table-hover">
        <thead>
          <tr>
            <th>Complaint ID</th>
            <th>Complaint Date</th>
            <th>Tenant</th>
            <th>Landlord</th>
            <th>Property</th>
            <th>Status</th>
            <th class="text-right">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($complaints as $c)
            @php
              // Determine formatted date safely
              $rawDate = $c->complaint_date ?? $c->created_at;
              $dateStr = $rawDate ? Carbon::parse($rawDate)->format('d M Y') : '—';
            @endphp
            <tr>
              <td>{{ $c->complaint_id ?? '—' }}</td>
              <td>{{ $dateStr }}</td>
              <td>{{ $c->tenant->name ?? '—' }}</td>
              <td>{{ $c->landlord->name ?? '—' }}</td>
              <td><span class="property-name">{{ $c->property->property_title ?? $c->property->title ?? '—' }}</span></td>
              <td>
                @php
                  $s = strtolower($c->status ?? 'pending');
                  $badge = $s === 'approved' ? 'success' : ($s === 'rejected' ? 'danger' : 'warning');
                @endphp
                <span class="badge badge-{{ $badge }}" style="text-transform: capitalize;">
                  {{ $s }}
                </span>
              </td>
              <td class="text-right">
                <button type="button" class="btn btn-outline-primary btn-sm" data-toggle="modal" data-target="#complaintModal{{ $c->id }}">
                  View details
                </button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted py-4">No {{ $tab }} complaints.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- add/update by tanmay das 19-10-26: one details popup per row (+ the ?open= one when it is on another page) --}}
    @foreach($complaints as $c)
      @include('admin.complaints.partials.detail-modal', ['complaint' => $c, 'type' => 'tenant', 'returnTab' => $tab])
    @endforeach
    @if($openComplaint)
      @include('admin.complaints.partials.detail-modal', ['complaint' => $openComplaint, 'type' => 'tenant', 'returnTab' => $tab])
    @endif

    {{-- Pagination --}}
    <div class="mt-3 d-flex justify-content-center">
      {{ $complaints->withQueryString()->links('pagination::bootstrap-4') }}
    </div>
  </div>
</div>
@endsection
