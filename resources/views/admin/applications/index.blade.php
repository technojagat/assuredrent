@extends('layouts.admin')

@section('title', 'Applications — ' . $property->property_title)

@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0">
      <i class="fas fa-users mr-2"></i>
      Applications for: <span class="property-name">{{ $property->property_title }}</span>
      <small class="text-muted ml-2">by {{ $property->user->name ?? '—' }}</small>
    </h4>

    <a href="{{ route('admin.properties.index') }}" class="btn btn-sm btn-light ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back to All Properties
    </a>
  </div>

  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped table-hover mb-0">
        <thead class="thead-dark">
          <tr>
            <th>#</th>
            <th>Tenant</th>
            <th>Requested Move-in</th>
            <th>Status</th>
            <th>Submitted</th>
            <th style="width: 180px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($apps as $i => $app)
            <tr>
              <td>{{ $apps->firstItem() + $i }}</td>
              <td>{{ optional($app->tenant)->name ?? '—' }}</td>
              <td>{{ optional($app->requested_move_in)->format('d M Y') }}</td>
              @php
                $badge = [
                  'Approved' => 'success',
                  'Pending'  => 'warning',
                  'Rejected' => 'danger',
                ][$app->status] ?? 'secondary';
              @endphp
              <td><span class="badge badge-{{ $badge }}">{{ $app->status }}</span></td>
              <td>{{ optional($app->submitted_at)->format('d M Y') }}</td>
              <td class="table-actions">
                <a href="{{ route('admin.applications.show', $app) }}" class="btn btn-sm btn-info btn-compact">
                  <i class="fas fa-eye"></i>
                </a>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center">No applications yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card-footer d-flex justify-content-center">
    {{ $apps->links('pagination::bootstrap-4') }}
  </div>
</div>
@endsection
