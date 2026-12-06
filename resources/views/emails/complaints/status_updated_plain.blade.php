{{ $heading }}

Your complaint has been {{ $status }}.

Complaint ID: {{ $complaint->complaint_id ?? '-' }}
Date: {{ $dateStr ?? '-' }}
Status: {{ ucfirst($complaint->status ?? 'pending') }}
Type: {{ $isLandlordCase ? 'Against Landlord/Property' : 'Against Tenant' }}
Remark: {{ $complaint->remark ?? '-' }}
Document: @if(!empty($complaint->document_path)) {{ asset('public/'.$complaint->document_path) }} @else — @endif

Parties:
@if($isLandlordCase)
- Tenant: {{ $complaint->tenant->name ?? '—' }} ({{ $complaint->tenant->email ?? '' }})
- Landlord: {{ $complaint->landlord->name ?? '—' }} ({{ $complaint->landlord->email ?? '' }})
@else
- Tenant: {{ $complaint->tenant->name ?? '—' }} ({{ $complaint->tenant->email ?? '' }})
- Landlord (Complainant): {{ $complaint->landlord->name ?? '—' }} ({{ $complaint->landlord->email ?? '' }})
@endif
- Property: {{ $complaint->property->property_title ?? $complaint->property->title ?? '—' }}

@if($status === 'Rejected' && !empty($rejectReason))
Reason for Rejection:
{{ $rejectReason }}
@endif

@if(!empty($actionUrl))
Open: {{ $actionUrl }}
@endif
