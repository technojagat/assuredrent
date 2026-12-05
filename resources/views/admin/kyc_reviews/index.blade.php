@extends('layouts.admin')
@section('title', 'KYC Reviews')

@section('content')
<div class="card">
    <div class="card-header">
        <h4>KYC Verifications</h4>
    </div>
    
    <div class="card-body">
        <!-- Status Filter Tabs -->
        @php $roleParam = !empty($role) ? ['role' => $role] : []; @endphp
        <ul class="nav nav-tabs mb-3">
            <li class="nav-item">
                <a class="nav-link {{ !request('status') ? 'active' : '' }}" 
                   href="{{ route('admin.kyc_reviews.index', $roleParam) }}">
                    All <span class="badge badge-secondary ml-1">{{ $statusCounts['pending_review'] + $statusCounts['pending'] + $statusCounts['approved'] + $statusCounts['rejected'] }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request('status') == 'pending_review' ? 'active' : '' }}" 
                   href="{{ route('admin.kyc_reviews.index', array_merge($roleParam, ['status' => 'pending_review'])) }}">
                    Pending Review <span class="badge badge-warning ml-1">{{ $statusCounts['pending_review'] }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request('status') == 'approved' ? 'active' : '' }}" 
                   href="{{ route('admin.kyc_reviews.index', array_merge($roleParam, ['status' => 'approved'])) }}">
                    Approved <span class="badge badge-success ml-1">{{ $statusCounts['approved'] }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request('status') == 'rejected' ? 'active' : '' }}" 
                   href="{{ route('admin.kyc_reviews.index', array_merge($roleParam, ['status' => 'rejected'])) }}">
                    Rejected <span class="badge badge-danger ml-1">{{ $statusCounts['rejected'] }}</span>
                </a>
            </li>
        </ul>
        
        <!-- Search & Role Filter Form -->
        <form method="GET" class="mb-3">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <div class="form-row">
                <div class="col-md-3 mb-2 mb-md-0">
                    <select name="role" class="form-control" onchange="this.form.submit()" aria-label="Filter by role">
                        <option value="">All Roles (Tenants &amp; Landlords)</option>
                        <option value="tenant" {{ ($role ?? '') === 'tenant' ? 'selected' : '' }}>Tenants Only</option>
                        <option value="landlord" {{ ($role ?? '') === 'landlord' ? 'selected' : '' }}>Landlords Only</option>
                    </select>
                </div>
                <div class="col-md-9">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" 
                               placeholder="Search by name, email, Tenant ID or Landlord ID..." 
                               value="{{ request('search') }}">
                        <div class="input-group-append">
                            <button class="btn btn-primary" type="submit">
                                <i class="fas fa-search"></i> Search
                            </button>
                            @if(request('search') || request('status') || !empty($role))
                                <a href="{{ route('admin.kyc_reviews.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Clear
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
    
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Role &amp; Account ID</th>
                        <th>Name</th>
                        <th>DOB (ID)</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kycRecords as $kyc)
                    @php
                        $isLandlord = ($kyc->user->role ?? '') === 'landlord';
                        $accountCode = $isLandlord ? ($kyc->user->landlord_id ?? 'N/A') : ($kyc->user->tenant_id ?? 'N/A');
                    @endphp
                    <tr>
                        <td>{{ $kyc->id }}</td>
                        <td>
                            <span class="badge {{ $isLandlord ? 'badge-primary' : 'badge-info' }}">{{ $isLandlord ? 'Landlord' : 'Tenant' }}</span>
                            <div class="small text-muted mt-1">{{ $accountCode }}</div>
                        </td>
                        <td>{{ $kyc->user->display_name ?? '—' }}</td>
                        <td>{{ $kyc->id_date_of_birth ? $kyc->id_date_of_birth->format('d M Y') : '—' }}</td>
                        <td>{{ $kyc->user->email ?? '—' }}</td>
                        <td>
                            @if($kyc->status == 'pending_review')
                                <span class="badge badge-warning">Pending Review</span>
                            @elseif($kyc->status == 'pending')
                                <span class="badge badge-info">In Progress</span>
                            @elseif($kyc->status == 'approved')
                                <span class="badge badge-success">Approved</span>
                            @elseif($kyc->status == 'rejected')
                                <span class="badge badge-danger">Rejected</span>
                            @endif
                        </td>
                        <td>{{ $kyc->created_at->format('d M Y H:i') }}</td>
                        <td>{{ $kyc->updated_at->format('d M Y H:i') }}</td>
                        <td>
                            <a href="{{ route('admin.kyc_reviews.show', $kyc) }}" 
                               class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            No KYC records found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    @if($kycRecords->hasPages())
        <div class="card-footer d-flex justify-content-center">
            {{ $kycRecords->withQueryString()->links() }}
        </div>
    @endif
</div>
@endsection