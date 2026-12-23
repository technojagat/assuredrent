{{-- add/update by tanmay das 22-12-26: Rent Payment Reports (FrontLobby) --}}
@extends('layouts.admin')
@section('title', 'Rent Payment Reports')

@section('content')
@php $graceDays = \App\Services\RentPaymentScheduleService::graceDays(); /* add/update by tanmay das 22-12-26 */ @endphp
<div class="container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <h4 class="mb-0"><i class="fas fa-file-invoice-dollar mr-2"></i> Rent Payment Reports</h4>
    <form method="GET" action="{{ route('admin.rent_payment_reports.index') }}" class="form-inline mt-2 mt-md-0">
      <select name="filter" class="form-control form-control-sm mr-2" aria-label="Filter">
        @foreach(['all' => 'All', 'payment_pending' => 'Payment Pending', 'awaiting_admin' => 'Awaiting Admin Update', 'overdue' => 'Overdue (past 72h)', 'reported' => 'Reported', 'rejected' => 'Rejected'] as $k => $label)
          <option value="{{ $k }}" {{ $filter === $k ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
      </select>
      <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm mr-2" placeholder="Invoice, agreement, landlord, tenant" aria-label="Search">
      <button class="btn btn-sm btn-primary mr-1" type="submit">Search</button>
      <a href="{{ route('admin.rent_payment_reports.index') }}" class="btn btn-sm btn-light">Reset</a>
    </form>
  </div>

  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Submitted</th>
              <th>Agreement / Property</th>
              <th>Landlord</th>
              <th>Tenant</th>
              <th>Rent Terms</th>
              <th>Unpaid Month(s)</th>
              <th class="text-right">Amount</th>
              <th>Payment</th>
              <th>Status</th>
              <th class="text-right pr-3">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($reports as $r)
              @php [$bClass, $bText] = \App\Models\RentPaymentReport::badgeFor($r); @endphp
              <tr class="{{ $r->isOverdue() ? 'table-danger' : '' }}" style="cursor:pointer;" onclick="if (!event.target.closest('a,button')) window.location='{{ route('admin.rent_payment_reports.show', $r) }}';">
                <td class="text-nowrap">{{ $r->created_at->format('d M Y, g:i A') }}<br><small class="text-muted">{{ $r->invoice_no }}</small></td>
                <td>
                  <span class="application-no">{{ $r->agreement_id ?: '—' }}</span>
                  @if($r->property)<br><small class="text-muted">{{ $r->property->property_title }}</small>@endif
                </td>
                <td>{{ $r->landlord?->name ?? '—' }}<br><small class="text-muted">{{ $r->landlord?->landlord_id }}</small></td>
                <td>{{ $r->tenant?->name ?? '—' }}<br><small class="text-muted">{{ $r->tenant?->tenant_id }}</small></td>
                <td class="text-nowrap">
                  @if($r->monthly_rent_amount !== null)
                    ${{ number_format((float) $r->monthly_rent_amount, 2) }}<br><small class="text-muted">due day {{ $r->rent_due_day }} &middot; {{ $graceDays }}-day grace</small>
                  @else — @endif
                </td>
                <td>{{ $r->unpaid_months_text }}</td>
                <td class="text-right text-nowrap">${{ number_format($r->amount_cents / 100, 2) }}<br><small class="text-muted">${{ number_format($r->charged_cents / 100, 2) }} incl. tax</small></td>
                <td>
                  @if($r->isPaid())<span class="badge badge-success">Paid</span>
                  @else<span class="badge badge-secondary">Pending</span>@endif
                </td>
                <td>
                  <span class="badge badge-{{ $bClass }}">{{ $bText }}</span>
                  @if($r->report_status === 'awaiting_admin' && $r->admin_due_at)
                    <br><small class="{{ $r->isOverdue() ? 'text-danger font-weight-bold' : 'text-muted' }}">due {{ $r->admin_due_at->format('d M Y, g:i A') }}</small>
                  @endif
                </td>
                <td class="text-right pr-3">
                  <a href="{{ route('admin.rent_payment_reports.show', $r) }}" class="btn btn-sm btn-outline-secondary" title="View Details" aria-label="View details">
                    <i class="far fa-eye"></i>
                  </a>
                </td>
              </tr>
            @empty
              <tr><td colspan="10" class="text-center text-muted p-4">No rent payment reports yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="px-3 py-2 d-flex justify-content-center">
        {{ $reports->links('pagination::bootstrap-4') }}
      </div>
    </div>
  </div>
</div>
@endsection
