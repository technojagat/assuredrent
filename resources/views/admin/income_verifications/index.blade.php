{{-- add/update by tanmay das 07-07-26 --}}
@extends('layouts.admin')

@section('title', 'Income Verification')

@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
    <h4 class="mb-0">
      <i class="fas fa-file-invoice-dollar mr-2"></i>
      Income Verification
    </h4>

    <form method="GET" action="{{ route('admin.income_verifications.index') }}" class="form-inline ml-auto">
      <input type="hidden" name="tab" value="{{ $tab }}"> {{-- add/update by tanmay das 19-10-26: search stays in the open tab --}}
      <input type="text" name="q" class="form-control mr-2" placeholder="Search tenant, landlord, application # or reference" value="{{ request('q') }}">
      <button class="btn btn-primary btn-sm mr-2">Filter</button>
      <a href="{{ route('admin.income_verifications.index', ['tab' => $tab]) }}" class="btn btn-sm btn-outline-secondary">Clear</a>
    </form>
  </div>

  {{-- add/update by tanmay das 19-10-26: tabs by verification status; Pending is the default --}}
  @php
    $ivTabs = [
      'pending'  => ['Pending',             'fas fa-hourglass-half',  'warning'],
      'verified' => ['Verified',            'fas fa-check-circle',    'success'],
      'failed'   => ['Failed',              'fas fa-times-circle',    'danger'],
      'expired'  => ['Expired / Cancelled', 'fas fa-calendar-times',  'secondary'],
    ];
  @endphp
  <div class="card-body pb-0">
    <ul class="nav nav-tabs">
      @foreach($ivTabs as $key => [$label, $icon, $color])
        <li class="nav-item">
          <a class="nav-link {{ $tab === $key ? 'active' : '' }}"
             href="{{ route('admin.income_verifications.index', array_filter(['tab' => $key === 'pending' ? null : $key, 'q' => request('q')])) }}"
             @if($tab === $key) aria-current="page" @endif>
            <i class="{{ $icon }} mr-1"></i> {{ $label }}
            <span class="badge badge-pill badge-{{ $color }} ml-1">{{ $counts[$key] }}</span>
          </a>
        </li>
      @endforeach
    </ul>
  </div>

  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-striped table-hover mb-0">
        <thead class="thead-dark">
          <tr>
            <th>#</th>
            <th>Application #</th>
            <th>Tenant</th>
            <th>Landlord</th>
            <th>Property</th>
            <th>Reference ID</th>
            <th>Request GUID</th>
            <th>Verification</th> {{-- add/update by tanmay das 19-10-26: the status the tabs filter on --}}
            <th>Payment</th>
            <th style="width: 80px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($verifications as $i => $iv)
            @php
              $paymentStatusColors = [
                'succeeded'  => 'success',
                'processing' => 'warning',
                'created'    => 'secondary',
                'pending'    => 'secondary',
                'failed'     => 'danger',
                'cancelled'  => 'secondary',
              ];
              $paidPayment   = $iv->payments->firstWhere('status', \App\Models\IncomeVerificationPayment::STATUS_SUCCEEDED);
              $latestPayment = $iv->payments->first();
              $displayPayment = $paidPayment ?? $latestPayment;

              // add/update by tanmay das 31-07-26: show the raw status value exactly as stored
              // in income_verification_payments.status, no ucfirst/relabeling.
              $statusLabel = $displayPayment ? $displayPayment->status : 'No Payment';
              $statusColor = $displayPayment ? ($paymentStatusColors[$displayPayment->status] ?? 'secondary') : 'secondary';
            @endphp
            <tr>
              <td>{{ $verifications->firstItem() + $i }}</td>
              <td><span class="application-no">{{ optional($iv->application)->application_id ?? '—' }}</span></td>
              <td>{{ optional($iv->tenant)->name ?? '—' }}</td>
              <td>{{ $iv->isSelfRequested() ? 'Tenant (self)' : (optional($iv->landlord)->name ?? '—') }}</td> {{-- add/update by tanmay das 04-12-26 --}}
              <td><span class="property-name">{{ optional($iv->property)->property_title ?? '—' }}</span></td>
              <td>{{ $iv->reference_id ?? '—' }}</td>
              <td>{{ $iv->request_guid ?? '—' }}</td>
              {{-- add/update by tanmay das 19-10-26 --}}
              @php
                $ivStatusMap = [
                  'pending' => ['Pending', 'warning'], 'email_sent' => ['Email Sent', 'warning'], 'in_progress' => ['In Progress', 'info'],
                  'verified' => ['Verified', 'success'], 'failed' => ['Failed', 'danger'],
                  'expired' => ['Expired', 'secondary'], 'cancelled' => ['Cancelled', 'secondary'],
                ];
                [$ivLabel, $ivColor] = $ivStatusMap[$iv->status] ?? [ucfirst(str_replace('_', ' ', (string) $iv->status)), 'secondary'];
              @endphp
              <td><span class="badge badge-{{ $ivColor }}">{{ $ivLabel }}</span></td>
              <td>
                <span class="badge badge-{{ $statusColor }}">{{ $statusLabel }}</span>
              </td>
              <td class="table-actions">

                @if($iv->application)
                  <a href="{{ route('admin.financial.index', $iv->application) }}" class="btn btn-sm btn-info btn-compact"
                     data-toggle="tooltip" data-placement="top" title="View Financial Report">
                    <i class="fas fa-eye"></i>
                  </a>
                @else
                  <span class="btn btn-sm btn-info btn-compact disabled" aria-disabled="true"
                        data-toggle="tooltip" data-placement="top" title="No application linked to this verification">
                    <i class="fas fa-eye"></i>
                  </span>
                @endif

                {{-- add/update by tanmay das 31-07-26: invoice icon, shown only once the linked payment has succeeded --}}
                @if($paidPayment)
                  <a href="{{ route('admin.income_verifications.invoice', $iv) }}" class="btn btn-sm btn-secondary btn-compact"
                     data-toggle="tooltip" data-placement="top" title="View Invoice">
                    <i class="fas fa-file-invoice-dollar"></i>
                  </a>
                @else
                  <span class="btn btn-sm btn-secondary btn-compact disabled" aria-disabled="true"
                        data-toggle="tooltip" data-placement="top" title="No paid invoice yet for this verification">
                    <i class="fas fa-file-invoice-dollar"></i>
                  </span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="10" class="text-center py-4">No {{ strtolower($ivTabs[$tab][0]) }} income verifications found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card-footer d-flex justify-content-center">
    {{ $verifications->links('pagination::bootstrap-4') }}
  </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $('[data-toggle="tooltip"]').tooltip();
});
</script>
@endpush
