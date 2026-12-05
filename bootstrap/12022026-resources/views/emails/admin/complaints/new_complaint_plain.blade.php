{{ $heading }}

Type: {{ $typeLabel }}
Complaint ID: {{ $complaint->complaint_id ?? '-' }}
Date: {{ $dateStr ?? '-' }}
Status: {{ ucfirst($complaint->status ?? 'pending') }}
Remark: {{ $complaint->remark ?? '-' }}
Document: @if(!empty($complaint->document_path)) {{ asset('public/'.$complaint->document_path) }} @else — @endif

Parties:
@if($isLandlordCase)
- Tenant (Complainant): {{ $complaint->tenant->name ?? '—' }} ({{ $complaint->tenant->email ?? '' }})
- Landlord: {{ $complaint->landlord->name ?? '—' }} ({{ $complaint->landlord->email ?? '' }})
@else
- Tenant: {{ $complaint->tenant->name ?? '—' }} ({{ $complaint->tenant->email ?? '' }})
- Landlord (Complainant): {{ $complaint->landlord->name ?? '—' }} ({{ $complaint->landlord->email ?? '' }})
@endif
- Property: {{ $complaint->property->property_title ?? $complaint->property->title ?? '—' }}

Open in Admin: {{ $actionUrl }}
