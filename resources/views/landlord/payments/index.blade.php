@extends('layouts.admin')
@section('title','My Transactions')

@section('content')
<div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-file-invoice-dollar mr-2"></i> My Transactions</h4>
    <a href="{{ route('landlord.dashboard') }}" class="btn btn-sm btn-light">
      <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
    </a>
  </div>

  {{-- add/update by tanmay das 31-07-26: search box --}}
  <div class="card form-card mb-3">
    <div class="card-body">
      <form method="GET" action="{{ route('landlord.payments.index') }}" class="form-inline">
        <input type="text" name="q" class="form-control mr-2" style="min-width:280px;"
               placeholder="Search invoice or transaction #" value="{{ $search ?? '' }}">
        <button class="btn btn-primary btn-sm mr-2"><i class="fas fa-filter mr-1"></i> Filter</button>
        <a href="{{ route('landlord.payments.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
      </form>
    </div>
  </div>

  <div class="card form-card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Date</th>
              <th>Type</th>
              {{-- add/update by tanmay das 29-08-26 --}}
              <th>Property</th>
              <th>Invoice No</th>
              <th>Transaction No</th>
              <th>Amount</th>
              <th>Status</th>
              <th class="text-right pr-3">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($payments as $p)
              {{-- add/update by tanmay das 31-07-26: $p is a plain row from the union of
                   background_check_payments + income_verification_payments, not an Eloquent
                   model -- see BackgroundCheckPaymentController::index(). --}}
              @php
                $isIncomeVerification = $p->payment_type === 'income_verification';
                $isCriminalCheck = $p->payment_type === 'criminal_record_check'; // add/update by tanmay das 11-12-26
                $isRentReport = $p->payment_type === 'rent_payment_report'; // add/update by tanmay das 22-12-26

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
                  @if($isRentReport)
                    <span class="badge badge-primary">Rent Payment Reporting</span>{{-- add/update by tanmay das 22-12-26 --}}
                  @elseif($isCriminalCheck)
                    <span class="badge badge-danger">Criminal Record Check</span>
                  @elseif($isIncomeVerification)
                    <span class="badge badge-dark">Income Verification</span>
                  @else
                    <span class="badge badge-info">Background Check</span>
                  @endif
                </td>
                {{-- add/update by tanmay das 29-08-26: property name over its identifier badge,
                     same as the admin All Transactions list. Guarded on property_id rather than
                     optional() because the fallback has to skip the route() call too. --}}
                <td>
                  @if($p->property_id)
                    <a href="{{ route('landlord.properties.show', $p->property_id) }}"><span class="property-name">{{ $p->property_title }}</span></a>
                    @if($p->property_identifier)
                      <br>
                      <span class="badge badge-dark" style="font-size: 0.7rem;">{{ $p->property_identifier }}</span>
                    @endif
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
                <td>{{ $p->invoice_no }}</td>
                <td>{{ $p->txn_no }}</td>
                {{-- add/update by tanmay das 31-07-26: shows the same tax-inclusive total as
                     the invoice page (CanadaTaxService), not the raw pre-tax amount_cents --}}
                <td>${{ number_format($p->invoice_total,2) }} {{ strtoupper($p->currency) }}</td>
                <td>
                  @if($p->status === 'succeeded')
                    <span class="badge badge-success">Paid</span>
                  @elseif($p->status === 'failed')
                    <span class="badge badge-danger">Failed</span>
                  @else
                    <span class="badge badge-secondary">{{ ucfirst($p->status) }}</span>
                  @endif
                </td>
                <td class="text-right pr-3">
                  @if($p->status === 'succeeded')
                    @if($isRentReport)
                      {{-- add/update by tanmay das 22-12-26 --}}
                      <a href="{{ route('landlord.rent_reporting.payments.invoice.show', $p->id) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="far fa-file-alt mr-1"></i> View Invoice
                      </a>
                    @elseif($isCriminalCheck)
                      <a href="{{ route('landlord.criminal.payments.invoice.show', $p->id) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="far fa-file-alt mr-1"></i> View Invoice
                      </a>
                    @elseif($isIncomeVerification)
                      <a href="{{ route('landlord.financial.payments.invoice.show', $p->id) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="far fa-file-alt mr-1"></i> View Invoice
                      </a>
                    @else
                      <a href="{{ route('landlord.payments.invoice.show', $p->id) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="far fa-file-alt mr-1"></i> View Invoice
                      </a>
                    @endif
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="8" class="text-center text-muted p-4">No transactions found.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="px-3 py-2 d-flex justify-content-center">
        {{-- add/update by tanmay das 31-07-26: was the unstyled default (Tailwind) pagination
             view rendering inside a Bootstrap 4/AdminLTE page -- switched to the bootstrap-4 view --}}
        {{ $payments->links('pagination::bootstrap-4') }}
      </div>
    </div>
  </div>
</div>
@endsection
