{{-- add/update by tanmay das 24-10-26: "Complaints" sub-tab of the tenant profile -- every complaint against the tenant,
     from any landlord and in any status. Shared by landlord/applications/show and admin/applications (Tenant Profile).
     Each "View" opens #tenantComplaintModal{id} from partials/tenant-profile/complaint-modals, which the page includes
     outside its tab panes. Expects $tenantComplaints (TenantComplaint with landlord / property / application loaded). --}}
<div class="card form-card">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-exclamation-triangle mr-2"></i>Complaints Against This Tenant</h5>
    </div>
    <div class="card-body">
        <p class="text-muted small mb-3">Every complaint filed against this tenant by any landlord, with its admin review status.</p>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 80px;">Sl. No.</th>
                        <th>Complaint ID</th>
                        <th>Filed On</th>
                        <th>Filed By</th>
                        <th>Property</th>
                        <th>Status</th>
                        <th class="text-center" style="width: 110px;">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tenantComplaints as $tc)
                        @php
                            $tcStatus = strtolower((string) ($tc->status ?: 'pending'));
                            $tcDate = $tc->complaint_date ?: $tc->created_at;
                            $tcMine = (int) $tc->landlord_id === (int) auth()->id();
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="application-no">{{ $tc->complaint_id ?: '#' . $tc->id }}</span></td>
                            <td>{{ $tcDate ? \Illuminate\Support\Carbon::parse($tcDate)->format('d M Y') : '—' }}</td>
                            <td>
                                {{ optional($tc->landlord)->name ?? '—' }}
                                @if ($tcMine)<span class="text-success small">(you)</span>@endif
                            </td>
                            <td>
                                @if ($tc->property)
                                    <span class="property-name">{{ $tc->property->property_title }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td><span class="badge badge-{{ $tcStatus === 'approved' ? 'success' : ($tcStatus === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($tcStatus) }}</span></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-info" data-toggle="modal"
                                    data-target="#tenantComplaintModal{{ $tc->id }}"
                                    aria-label="View details of complaint {{ $tc->complaint_id }}">
                                    <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
