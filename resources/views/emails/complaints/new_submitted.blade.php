<!doctype html>
<html>
  <body style="font-family:Arial, sans-serif; color:#222;">
    <h2>New Complaint Submitted — {{ $typeLabel }}</h2>

    @php
      $isLandlordCase = $complaint instanceof \App\Models\LandlordComplaint;
    @endphp

    <p>
      A new complaint has been submitted:
    </p>

    <ul>
      <li><strong>ID:</strong> {{ $complaint->complaint_id }}</li>
      <li><strong>Date:</strong> {{ optional($complaint->complaint_date)->format('d M Y') }}</li>
      <li><strong>Status:</strong> {{ ucfirst($complaint->status ?? 'pending') }}</li>
      <li><strong>Remark:</strong> {{ $complaint->remark ?? '—' }}</li>
      <li><strong>Document:</strong>
        @if(!empty($complaint->document_path))
          <a href="{{ url($complaint->document_path) }}" target="_blank">View</a>
        @else
          —
        @endif
      </li>
    </ul>

    @if($isLandlordCase)
      <h4>Parties</h4>
      <ul>
        <li><strong>Tenant (Complainant):</strong> {{ $complaint->tenant->name ?? '-' }} ({{ $complaint->tenant->email ?? '-' }})</li>
        <li><strong>Landlord:</strong> {{ $complaint->landlord->name ?? '-' }} ({{ $complaint->landlord->email ?? '-' }})</li>
        <li><strong>Property:</strong> {{ $complaint->property->title ?? '-' }}</li>
      </ul>
    @else
      <h4>Parties</h4>
      <ul>
        <li><strong>Tenant:</strong> {{ $complaint->tenant->name ?? '-' }} ({{ $complaint->tenant->email ?? '-' }})</li>
        <li><strong>Landlord (Complainant):</strong> {{ $complaint->landlord->name ?? '-' }} ({{ $complaint->landlord->email ?? '-' }})</li>
        <li><strong>Property:</strong> {{ $complaint->property->title ?? '-' }}</li>
      </ul>
    @endif

    <p>
      <a href="{{ $adminUrl }}" style="display:inline-block;padding:10px 14px;background:#2d6cdf;color:#fff;text-decoration:none;border-radius:6px;">
        Open in Admin
      </a>
    </p>

    <p style="color:#666;">This is an automated notification.</p>
  </body>
</html>
