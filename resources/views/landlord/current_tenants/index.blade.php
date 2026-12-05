{{-- add/update by tanmay das 06-11-26: the landlord's current tenants (an Approved application with an agreement number),
     reached from the dashboard's Total Tenants box and the sidebar. Laid out like admin/tenant-applications. --}}
@extends('layouts.admin')
@section('title', 'Current Tenants')

@section('content')
<div class="container-fluid">
<div class="card">
  <div class="card-header d-flex align-items-center flex-wrap">
    <h3 class="card-title mb-0"><i class="fas fa-user-friends mr-2" aria-hidden="true"></i>Current Tenants</h3>
    <span class="badge badge-info ml-2">{{ $tenants->total() }}</span>
    <a href="{{ route('landlord.dashboard') }}" class="btn btn-sm btn-light ml-auto my-1">
      <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back to Dashboard
    </a>
  </div>

  <div class="card-body p-0">
   <div class="table-responsive">
    <table class="table table-striped mb-0">
      <thead class="thead-dark">
        <tr>
          <th>#</th>
          <th>Photo</th>
          <th>Name(ID)</th>
          <th>Property</th>
          <th>Status</th>
          <th>Email</th>
          <th>Phone No.</th>
          <th>Move-in</th>
          <th><span class="sr-only">View</span></th>
        </tr>
      </thead>
      <tbody>
      @forelse($tenants as $idx => $t)
        <tr>
          <td>{{ $tenants->firstItem() + $idx }}</td>
          <td>
            <img src="{{ $t->avatar_url ?: \App\Support\DefaultAvatar::url() }}"
                 alt="{{ $t->avatar_url ? 'Profile picture of ' . $t->tenant_name : 'No profile picture for ' . $t->tenant_name }}"
                 class="rounded-circle tenant-list-avatar" width="48" height="48" loading="lazy"
                 onerror="this.onerror=null;this.src='{{ \App\Support\DefaultAvatar::url() }}';">
          </td>
          <td>{{ $t->tenant_name }}<br/>
            @if($t->tenant_code)
            <span class="badge badge-dark mr-2" style="font-size: 0.7rem;">{{ $t->tenant_code }}</span>
            @endif
          </td>
          <td>
            <a href="{{ route('landlord.properties.show', $t->property_id) }}"><span class="property-name">{{ $t->property_title }}</span></a>
            @if($t->property_identifier)
            <br/><span class="badge badge-dark" style="font-size: 0.7rem;"><i class="fas fa-hashtag"></i> {{ $t->property_identifier }}</span>
            @endif
          </td>
          <td>
            <span class="badge badge-success">Rented</span>
            <br/><small class="text-muted">{{ $t->agreement_id }}</small>
          </td>
          {{-- Contact details follow the same rule as the tenant profile: shown once contact info was requested --}}
          @if($t->contact_info_requested_at)
          <td>{{ $t->email }}</td>
          <td class="text-nowrap">{{ $t->mobile ?: '—' }}</td>
          @else
          <td colspan="2"><span class="text-muted" data-toggle="tooltip" data-placement="top"
              title="Use Request for Contact info on the applicants page to see the email and phone number.">Not shared</span></td>
          @endif
          <td class="text-nowrap">{{ $t->final_move_on_date ? \Carbon\Carbon::parse($t->final_move_on_date)->format('d M Y') : '—' }}</td>
          <td>
            <a href="{{ route('landlord.applications.show', ['application' => $t->application_id, 'tab' => 'tenant-profile']) }}"
               class="btn btn-sm btn-primary" data-toggle="tooltip" data-placement="top" title="View Tenant Profile"
               aria-label="View the profile of {{ $t->tenant_name }}">
              <i class="fas fa-eye" aria-hidden="true"></i>
            </a>
          </td>
        </tr>
      @empty
        <tr><td colspan="9" class="text-center py-4">You have no current tenants yet.</td></tr>
      @endforelse
      </tbody>
    </table>
   </div>
  </div>
  @if($tenants->hasPages())
    <div class="card-footer d-flex justify-content-center">{{ $tenants->onEachSide(1)->links('pagination::bootstrap-4') }}</div>
  @endif
</div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function () { $('[data-toggle="tooltip"]').tooltip(); });
</script>
@endsection
