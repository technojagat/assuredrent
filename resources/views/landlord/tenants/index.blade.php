@extends('layouts.admin')
@section('title', 'Tenants')

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4><i class="fas fa-users"></i> Tenants</h4>
        </div>

        <div class="card-body">
            <form method="GET" class="mb-3">
                <div class="form-row">
                    <div class="col">
                        <input type="text" name="name" class="form-control" placeholder="Search by name" value="{{ request('name') }}">
                    </div>
                    <div class="col">
                        <input type="text" name="email" class="form-control" placeholder="Search by email" value="{{ request('email') }}">
                    </div>
                    <div class="col">
                        <button class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
                        <a href="{{ route('landlord.tenants.index') }}" class="btn btn-secondary">Reset</a>
                    </div>
                </div>
            </form>

            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tenants as $tenant)
                    <tr>
                        <td>{{ $tenant->name }}</td>
                        <td>{{ $tenant->email }}</td>
                        <td>{{ $tenant->mobile ?? '-' }}</td>
                        <td>
                            @php
                                $tenantData = [
                                    'id' => $tenant->id,
                                    'name' => $tenant->name,
                                    'email' => $tenant->email,
                                    'mobile' => $tenant->mobile,
                                    'house_no' => $tenant->house_no,
                                    'street_name' => $tenant->street_name,
                                    'country' => optional($tenant->countryRelation)->name,
                                    'province' => optional($tenant->provinceRelation)->name,
                                    'city' => optional($tenant->cityRelation)->name,
                                    'is_verified' => $tenant->is_verified,
                                    'created_at' => $tenant->created_at,
                                    'updated_at' => $tenant->updated_at
                                ];
                            @endphp
                            
                            <button class="btn btn-sm btn-info view-tenant" 
                                data-tenant='@json($tenantData)'>
                                <i class="fas fa-eye"></i> View Profile
                            </button>

                            <a href="{{ route('landlord.tenants.application', $tenant->id) }}" 
                               class="btn btn-sm btn-primary">
                                <i class="fas fa-file-alt"></i> View Application
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4">No tenants found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            <div class="d-flex justify-content-center">   
                {{ $tenants->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Tenant Details Modal -->
<div class="modal fade" id="tenantDetailsModal" tabindex="-1" role="dialog" aria-labelledby="tenantDetailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-lg" role="document">
    <div class="modal-content" style="border-radius: 10px; overflow: hidden;">
      <div class="modal-header text-white" style="background: var(--theme-bg);">
        <h5 class="modal-title text-white" id="tenantDetailsModalLabel">Tenant Details</h5>
        <button type="button" class="btn btn-sm btn-light" data-dismiss="modal" aria-label="Close">
          <i class="fas fa-times"></i>
        </button>
      </div>
      <div class="modal-body p-4">
        <table class="table table-bordered table-striped mb-0">
          <tbody id="tenantDetailsTable"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
$(document).on('click', '.view-tenant', function () {
    const btn = $(this);
    const tenant = btn.data('tenant');

    // Store original button HTML
    const originalHtml = btn.html();

    // Show loading spinner in button
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Loading...');

    // Simulate loading delay (Optional - if your data is already there, you can remove setTimeout)
    setTimeout(function() {
        let tableRows = `
            <tr><th>Name</th><td>${tenant.name}</td></tr>
            <tr><th>Email</th><td>${tenant.email}</td></tr>
            <tr><th>Mobile</th><td>${tenant.mobile ?? '-'}</td></tr>
            <tr><th>House No</th><td>${tenant.house_no ?? '-'}</td></tr>
            <tr><th>Street</th><td>${tenant.street_name ?? '-'}</td></tr>
            <tr><th>Country</th><td>${tenant.country ?? '-'}</td></tr>
            <tr><th>Province</th><td>${tenant.province ?? '-'}</td></tr>
            <tr><th>City</th><td>${tenant.city ?? '-'}</td></tr>
            <tr><th>Verified</th><td>${tenant.is_verified ? 'Yes' : 'No'}</td></tr>
            <tr><th>Created At</th><td>${tenant.created_at}</td></tr>
            <tr><th>Updated At</th><td>${tenant.updated_at}</td></tr>
        `;

        $('#tenantDetailsTable').html(tableRows);
        $('#tenantDetailsModal').modal('show');

        // Restore original button state
        btn.prop('disabled', false).html(originalHtml);

    }, 300); // 300ms delay for effect
});
</script>
@endpush

