@extends('layouts.admin')
@section('title','All Transactions')

@section('content')
<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-file-invoice-dollar mr-2"></i> All Transactions</h4>
  </div>

  {{-- Filters --}}
  <div class="card form-card mb-3">
    <div class="card-body">
      <form method="GET" action="{{ route('admin.payments.index') }}">
        <div class="form-row">
          <div class="form-group col-md-2">
            <label class="small font-weight-bold mb-1">From date</label>
            <input type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}" class="form-control">
          </div>
          <div class="form-group col-md-2">
            <label class="small font-weight-bold mb-1">To date</label>
            <input type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}" class="form-control">
          </div>

          <div class="form-group col-md-3">
            <label class="small font-weight-bold mb-1">Landlord</label>
            <select name="landlord_id" class="form-control">
              <option value="">All</option>
              @foreach($landlords as $l)
                <option value="{{ $l->id }}" {{ (string)($filters['landlord_id'] ?? '') === (string)$l->id ? 'selected' : '' }}>
                  {{ $l->name }} ({{ $l->email }}) @if($l->landlord_id) — ID: {{ $l->landlord_id }} @endif
                </option>
              @endforeach
            </select>
          </div>

          <div class="form-group col-md-2">
            <label class="small font-weight-bold mb-1">Year</label>
            <select name="year" class="form-control">
              <option value="">All</option>
              @foreach($years as $y)
                <option value="{{ $y }}" {{ (string)($filters['year'] ?? '') === (string)$y ? 'selected' : '' }}>
                  {{ $y }}
                </option>
              @endforeach
            </select>
          </div>

          <div class="form-group col-md-3">
            <label class="small font-weight-bold mb-1">Status</label>
            <select name="status" class="form-control">
              <option value="">All</option>
              @foreach(['succeeded'=>'Paid','failed'=>'Failed','processing'=>'Processing','created'=>'Created','pending'=>'Pending'] as $key=>$label)
                <option value="{{ $key }}" {{ ($filters['status'] ?? '')===$key ? 'selected' : '' }}>{{ $label }}</option>
              @endforeach
            </select>
          </div>

          {{-- add/update by tanmay das 19-10-26: the Type dropdown became the tabs above the table;
               the open tab is kept when the filters are applied --}}
          @if(!empty($filters['type']))
            <input type="hidden" name="type" value="{{ $filters['type'] }}">
          @endif
        </div>

        <div class="form-row">
          <div class="form-group col-md-4">
            <label class="small font-weight-bold mb-1">Search Invoice / Txn #</label>
            <input type="text" name="invoice_search" value="{{ $filters['invoice_search'] ?? '' }}" class="form-control" placeholder="e.g. BC-2025-000123 or BC202509...">
          </div>
          <div class="form-group col-md-2 d-flex align-items-end">
            <button class="btn btn-primary btn-block"><i class="fas fa-filter mr-1"></i> Filter</button>
          </div>
          <div class="form-group col-md-2 d-flex align-items-end">
            <a href="{{ route('admin.payments.index', array_filter(['type' => $filters['type'] ?? null])) }}" class="btn btn-light btn-block">Reset</a>
          </div>
        </div>
      </form>
    </div>
  </div>

  {{-- Table --}}
  <div class="card form-card">
    {{-- add/update by tanmay das 19-10-26: tabs by transaction type; links keep every other filter --}}
    @php
      $activeType = $filters['type'] ?? '';
      $otherFilters = array_filter(\Illuminate\Support\Arr::except($filters, ['type']), fn ($v) => $v !== null && $v !== '');
      $typeTabs = [
        ''                    => ['All',                 'fas fa-list',               'secondary', 'all'],
        'background_check'    => ['Background Check',    'fas fa-user-shield',        'info',      'background_check'],
        'income_verification' => ['Income Verification', 'fas fa-money-check-alt',    'dark',      'income_verification'],
        'criminal_record_check' => ['Criminal Record Check', 'fas fa-fingerprint',     'danger',    'criminal_record_check'], // add/update by tanmay das 11-12-26
      ];
    @endphp
    <div class="card-body pb-0">
      <ul class="nav nav-tabs">
        @foreach($typeTabs as $key => [$label, $icon, $color, $countKey])
          <li class="nav-item">
            <a class="nav-link {{ $activeType === $key ? 'active' : '' }}"
               href="{{ route('admin.payments.index', $key === '' ? $otherFilters : $otherFilters + ['type' => $key]) }}"
               @if($activeType === $key) aria-current="page" @endif>
              <i class="{{ $icon }} mr-1"></i> {{ $label }}
              <span class="badge badge-pill badge-{{ $color }} ml-1">{{ $typeCounts[$countKey] }}</span>
            </a>
          </li>
        @endforeach
      </ul>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Date</th>
              <th>Type</th>
              {{-- add/update by tanmay das 29-08-26 --}}
              <th>Property</th>
              <th>Invoice</th>
              <th>Amount</th>
              <th>Landlord</th>
              <th>Status</th>
              <th>Client IP</th>
              <th class="text-right pr-3">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($payments as $p)
              {{-- add/update by tanmay das 31-07-26: $p is now a plain row from the
                   union of background_check_payments + income_verification_payments,
                   not an Eloquent model — see AdminPaymentController::index(). --}}
              @php
                $isIncomeVerification = $p->payment_type === 'income_verification';
                $isCriminalCheck = $p->payment_type === 'criminal_record_check'; // add/update by tanmay das 11-12-26

                // add/update by tanmay das 29-08-26: "29 Aug 2026, 4:34 P.M." instead of Carbon's
                // toDayDateTimeString() ("Sat, Aug 29, 2026 6:04 AM"). Same wording the landlord
                // dashboard's Applied-on column uses. Presentation only -- the underlying
                // timestamp and timezone are unchanged.
                $txnAt = \Illuminate\Support\Carbon::parse($p->txn_date);
                $txnAtLabel = $txnAt->format('d M Y').', '
                    .str_replace(['am', 'pm'], ['A.M.', 'P.M.'], $txnAt->format('g:i a'));
              @endphp
              <tr>
                <td class="text-nowrap">{{ $txnAtLabel }}</td>
                <td>
                  @if($isCriminalCheck)
                    <span class="badge badge-danger">Criminal Record Check</span>
                  @elseif($isIncomeVerification)
                    <span class="badge badge-dark">Income Verification</span>
                  @else
                    <span class="badge badge-info">Background Check</span>
                  @endif
                </td>
                {{-- add/update by tanmay das 29-08-26: property name over its identifier badge,
                     same convention as admin/properties and the background-check list. Guarded on
                     property_id rather than optional() because the fallback has to skip the
                     route() call too. --}}
                <td>
                  @if($p->property_id)
                    <a href="{{ route('admin.properties.show', $p->property_id) }}"><span class="property-name">{{ $p->property_title }}</span></a>
                    @if($p->property_identifier)
                      <br>
                      <span class="badge badge-dark" style="font-size: 0.7rem;">{{ $p->property_identifier }}</span>
                    @endif
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
                <td>{{ $p->invoice_no }}</td>
                {{-- add/update by tanmay das 01-08-26: shows the same tax-inclusive total as
                     the invoice page (CanadaTaxService), not the raw pre-tax amount_cents --}}
                <td>${{ number_format($p->invoice_total,2) }} {{ strtoupper($p->currency) }}</td>
                <td>
                  {{ $p->landlord?->name ?? '—' }}<br>
                  <small class="text-muted">{{ $p->landlord?->landlord_id }}</small>
                </td>
                <td>
                  @if($p->status === 'succeeded')
                    <span class="badge badge-success">Paid</span>
                  @elseif($p->status === 'failed')
                    <span class="badge badge-danger">Failed</span>
                  @else
                    <span class="badge badge-secondary">{{ ucfirst($p->status) }}</span>
                  @endif
                </td>
                <td>{{ $p->client_ip }}</td>
                <td class="text-right pr-3">
                  {{-- add/update by tanmay das 31-07-26: icon-only View Details --}}
                  @if($isCriminalCheck)
                    <a href="{{ route('admin.payments.criminal.show', $p->id) }}" class="btn btn-sm btn-outline-secondary btn-compact"
                       data-toggle="tooltip" data-placement="top" title="View Details">
                      <i class="far fa-eye"></i>
                    </a>
                  @elseif($isIncomeVerification)
                    <a href="{{ route('admin.payments.income.show', $p->id) }}" class="btn btn-sm btn-outline-secondary btn-compact"
                       data-toggle="tooltip" data-placement="top" title="View Details">
                      <i class="far fa-eye"></i>
                    </a>
                  @else
                    <a href="{{ route('admin.payments.show', $p->id) }}" class="btn btn-sm btn-outline-secondary btn-compact"
                       data-toggle="tooltip" data-placement="top" title="View Details">
                      <i class="far fa-eye"></i>
                    </a>
                  @endif

                  {{-- add/update by tanmay das 31-07-26: invoice icon, shown only for succeeded transactions --}}
                  @if($p->status === 'succeeded' && !$isCriminalCheck)
                    @if($isIncomeVerification)
                      <a href="{{ route('admin.income_verifications.invoice', $p->income_verification_id) }}" class="btn btn-sm btn-secondary btn-compact"
                         data-toggle="tooltip" data-placement="top" title="View Invoice">
                        <i class="fas fa-file-invoice-dollar"></i>
                      </a>
                    @else
                      <a href="{{ route('admin.payments.invoice.show', $p->id) }}" class="btn btn-sm btn-secondary btn-compact"
                         data-toggle="tooltip" data-placement="top" title="View Invoice">
                        <i class="fas fa-file-invoice-dollar"></i>
                      </a>
                    @endif
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="9" class="text-center text-muted p-4">No transactions found.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="px-3 py-2 d-flex justify-content-center">
        {{-- add/update by tanmay das 31-07-26: was the unstyled default (Tailwind) pagination
             view rendering inside a Bootstrap 4/AdminLTE page — switched to the bootstrap-4 view --}}
        {{ $payments->links('pagination::bootstrap-4') }}
      </div>
    </div>
  </div>
</div>
@endsection

{{-- add/update by tanmay das 31-07-26: activates the icon tooltips added to the Action column --}}
@push('scripts')
<script>
$(function () {
    $('[data-toggle="tooltip"]').tooltip();
});
</script>
@endpush
