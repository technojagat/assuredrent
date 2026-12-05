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
    {{-- Filter --}}
    <form method="get" class="form-inline mb-3">
      <div class="form-group mr-2">
        <select name="status" class="form-control">
          <option value="">All Status</option>
          @foreach(['pending','approved','rejected'] as $s)
            <option value="{{ $s }}" {{ request('status')===$s?'selected':'' }}>{{ ucfirst($s) }}</option>
          @endforeach
        </select>
      </div>
      <button class="btn btn-primary btn-sm">Filter</button>
    </form>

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
              <td>{{ $c->property->property_title ?? $c->property->title ?? '—' }}</td>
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
                <a href="{{ route('admin.complaints.tenant.show', $c) }}"
                   class="btn btn-outline-primary btn-sm">
                  View details
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted">No complaints found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- Pagination --}}
    <div class="mt-3 d-flex justify-content-center">
      {{ $complaints->withQueryString()->links('pagination::bootstrap-4') }}
    </div>
  </div>
</div>
@endsection
