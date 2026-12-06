@extends('layouts.admin')
@section('title','Income Verification Report')
@section('content')
@php
use App\Support\Settings;
// add/update by tanmay das 21-08-26: the fee now comes from the dedicated
// "Income verification fee" setting (Admin > Settings > Payments), falling back to the
// old background-check + KYC total when that setting is still unset.
$amountCents = \App\Models\IncomeVerificationPayment::feeCents();
$currency = strtoupper((string) Settings::get('STRIPE_CURRENCY', config('assured.stripe.currency', 'cad')));
$hstRate = (float) Settings::get('HST_RATE', config('assured.tax.hst_rate', 0.13));
$inclusive = filter_var(Settings::get('HST_TAX_INCLUSIVE', config('assured.tax.hst_inclusive', true)), FILTER_VALIDATE_BOOL);
$gross = round($amountCents / 100, 2);
$subtotal= $inclusive ? round($gross / (1 + $hstRate), 2) : $gross;
$hstAmt = $inclusive ? round($gross - $subtotal, 2) : round($subtotal * $hstRate, 2);
$activeTab = $activeTab ?? request()->input('tab', 'search');

// add/update by tanmay das 01-09-26: the pay button spells out which tax applies and at what
// rate, resolved from the PROPERTY's province through the same CanadaTaxService the invoice and
// the Stripe charge use, so the three can't disagree. Mirrors the background-check page.
$tax = \App\Services\CanadaTaxService::calculate(
    optional($application->property)->property_state,
    $gross
);
$taxParts = \App\Services\CanadaTaxService::labelParts($tax);
@endphp

<div class="container-fluid px-2 px-md-3 px-lg-4">
  {{-- Flash Messages --}}
  @if(session('bc_payment_flash'))
  <div class="alert alert-info">{{ session('bc_payment_flash') }}</div>
  @endif

  {{-- Header --}}
  <div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center">
      <div class="mb-2 mb-md-0">
        <h4 class="mb-1 fs-6 fs-md-5 fs-lg-4">
          <i class="fas fa-money-bill-wave me-2 text-primary"></i>
          Tenant Income Verification Report — Application #{{ $application->application_id }}

        </h4>
        <div class="text-muted small">
          @if($latestPayment ?? null)
          @if(($latestPayment->status ?? '') === 'succeeded')
          <span class="badge badge-success">Paid</span>
          @elseif(($latestPayment->status ?? '') === 'failed')
          <span class="badge badge-danger">Failed</span>
          @else
          <span class="badge badge-secondary">{{ ucfirst($latestPayment->status) }}</span>
          @endif
          {{-- add/update by tanmay das 31-07-26: was route('landlord.payments.invoice.show'),
               which collided with the background-check invoice route name --}}
          @if(($latestPayment->status ?? '') === 'succeeded')
          <a href="{{ route('landlord.financial.payments.invoice.show', $latestPayment) }}" class="badge badge-danger">
            <i class="far fa-file-alt mr-1"></i> View Invoice
          </a>
          @endif
          @endif
        </div>
      </div>
      <a href="{{ route('landlord.dashboard') }}" class="btn btn-sm btn-light mt-2 mt-md-0">
        <i class="fas fa-arrow-left mr-1"></i> Back
      </a>
    </div>
  </div>

  {{-- Payment Gate (only if not paid) --}}
  @unless($hasPaid ?? false)
  <form method="POST" action="{{ route('landlord.applications.financial.pay', $application) }}" class="card mb-3">
    @csrf
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0"><i class="fas fa-lock mr-2"></i> Unlock Income Verification Report</h5>
    </div>
    <div class="card-body">
      <div class="alert alert-warning d-flex flex-column flex-md-row align-items-md-start">
        <!-- <i class="fas fa-exclamation-triangle mr-2 mt-1"></i> -->
        <div>
          <div class="form-check mb-1">
            <input class="form-check-input" type="checkbox" id="disclaimer" name="disclaimer" value="1" required>
            <label class="form-check-label" for="disclaimer">
              I accept the disclaimer (non-refundable).
              <a href="#" id="showTerms" class="termslink">terms and conditions</a>
            </label>
          </div>
        </div>
      </div>

      {{-- add/update by tanmay das 01-09-26: the fee now spells out the applicable tax and rate
           for the property's province, e.g. "$5.99 + HST(13%)" in Ontario, "$5.99 + GST(5%) +
           QST(9.975%)" in Quebec. A province with no rate on record shows the fee alone. --}}
      <button class="btn btn-primary">
        <i class="fas fa-credit-card mr-1"></i>
        Pay ${{ number_format($gross,2) }}@if(!empty($taxParts)) + {{ implode(' + ', $taxParts) }}@endif {{ $currency }} to Proceed
      </button>
      @if(!empty($taxParts))
        <div class="small text-muted mt-2">
          Tax shown for {{ $tax['province_name'] ?: $tax['province_code'] }} — total
          <strong>${{ number_format($tax['total'], 2) }} {{ $currency }}</strong>.
        </div>
      @endif
      <span class="text-info mt-2 d-block">
        Payment for Income Verification Report. This fee is non-refundable once the verification process has started.
      </span>
    </div>
  </form>
  @endunless

  {{-- Only show if paid --}}
  @if($hasPaid ?? false)
  <div class="tab-content">
    <div class="tab-pane fade {{ $activeTab === 'search' ? 'show active' : '' }}" id="search" role="tabpanel" aria-labelledby="search-tab">
      @if(isset($parsedFinancialData) && count($parsedFinancialData) > 0)
      @foreach($parsedFinancialData as $dataIndex => $data)
      @php
      $account = $data['account'];
      $payment = $data['payment'];
      $webhook = $data['webhook_data'];
      $paySchedules = $account['payschedules'] ?? [];
      $stats = $account['statistics'] ?? [];
      $quarterAll = $stats['quarter_all_time'] ?? [];
      $quarter3Months = $stats['quarter_3_months'] ?? [];
      $quarter6Months = $stats['quarter_6_months'] ?? [];
      $quarter9Months = $stats['quarter_9_months'] ?? [];
      $quarter12Months = $stats['quarter_12_months'] ?? [];
      $transactions = $account['transactions'] ?? [];
      $contacts = $webhook['contacts'] ?? [];
      $monthlyCategoryStats = $account['monthly_category_stats'] ?? [];
      $uniqueId = 'card-' . $dataIndex . '-' . uniqid();
      @endphp
      @php
      $declaredIncome = $application->bi_weekly  ?? 0;
      $verifiedIncome = 0;
      if(!empty($paySchedules)){
      foreach($paySchedules as $schedule){
      $verifiedIncome += $schedule['monthly_income'] ?? 0;
      }
      }
      if($declaredIncome > 0){
      $incomeScore = min(100, round(($verifiedIncome / $declaredIncome) * 100));
      }else{
      $incomeScore = 0;
      }
      if($incomeScore >= 95){
      $gaugeColor = '#22c55e';
      }elseif($incomeScore >= 80){
      $gaugeColor = '#f59e0b';
      }else{
      $gaugeColor = '#ef4444';
      }
      @endphp

      <!-- Payment Information -->
      <div class="mb-3">
        <div class="card border">
          <div class="card-header bg-light font-weight-bold">
            <i class="fas fa-credit-card"></i> Your Payment Information for Income Verification Report
          </div>
          <div class="card-body p-2 p-md-3">
            <div class="table-responsive">
              <table class="table table-sm table-bordered mb-0">
                <tr>
                  <th class="w-25">Transaction #</th>
                  <td>{{ $payment->txn_no }}</td>
                  <th class="w-25">Invoice #</th>
                  <td>{{ $payment->invoice_no }}</td>
                </tr>
                <tr>
                  <th>Amount</th>
                  <td><strong>${{ number_format((float)($payment->amount_cents / 100), 2) }}</strong></td>
                  <th>Paid At</th>
                  <td>{{ $payment->paid_at ? $payment->paid_at->format('Y-m-d H:i') : 'N/A' }}</td>
                </tr>
                <tr>
                  <th>Payment Method</th>
                  <td>{{ ucfirst($payment->payment_method_type ?? 'N/A') }}</td>
                  <th>Status</th>
                  <td><span class="badge badge-success">{{ $payment->status ?? 'N/A' }}</span></td>
                </tr>
                <tr>
                  <th>Currency</th>
                  <td>{{ $payment->currency ?? 'N/A' }}</td>
                  <th>Receipt</th>
                  <td>
                    @if($payment->receipt_url)
                    <a href="{{ $payment->receipt_url }}" target="_blank" class="btn btn-sm btn-link">
                      <i class="fas fa-receipt"></i> View Receipt
                    </a>
                    @else
                    N/A
                    @endif
                  </td>
                </tr>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Report Card -->
      <div class="mb-3" id="{{ $uniqueId }}">
        <div class="card">
          <div class="card-header">
            <h5 class="mb-0">
              <i class="fas fa-file-invoice-dollar mr-2 text-success"></i>
              {{$application->tenant->name ?? '' }} - Income Verification Report
            </h5>
          </div>
          <div class="card-body p-2 p-md-3">

            <!-- Pay Schedules -->
            @if(!empty($paySchedules))
            <div class="card border mb-3">
              <div class="card-header bg-light font-weight-bold">
                <i class="fas fa-calendar-check"></i> Pay Schedules
              </div>
              <div class="card-body p-2 p-md-3">
                @foreach($paySchedules as $schedule)
                <div class="card mb-3">
                  <div class="card-header bg-light">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                      <h6 class="mb-2 mb-md-0">{{ $schedule['details'] ?? 'N/A' }}</h6>
                      <span class="badge badge-primary">Score: {{ $schedule['score'] ?? 'N/A' }}</span>
                    </div>
                  </div>
                  <div class="card-body p-2 p-md-3">
                    <div class="row">
                      <!-- Account Details - Full width on mobile, 4 columns on tablet/desktop -->
                      <div class="col-12 col-md-6 col-lg-4 mb-3 mb-lg-0">
                        <div class="table-responsive">
                          <table class="table table-sm mb-0">
                            <tr>
                              <td><strong>Account:</strong></td>
                              <td>{{ $schedule['account'] ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                              <td><strong>Income Type:</strong></td>
                              <td>{{ $schedule['income_type'] ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                              <td><strong>Frequency:</strong></td>
                              <td><span class="badge bg-info">{{ $schedule['frequency'] ?? 'N/A' }}</span></td>
                            </tr>
                            <tr>
                              <td><strong>Bi-Weekly Income:</strong></td>
                              <td><strong>${{ number_format((float)($schedule['monthly_income'] ?? 0), 2) }}</strong></td>
                            </tr>
                            @if(isset($schedule['estimated_gross_income']))
                            <tr>
                              <td><strong>Est. Gross Income:</strong></td>
                              <td>${{ number_format((float)($schedule['estimated_gross_income'] ?? 0), 2) }}</td>
                            </tr>
                            @endif
                          </table>
                        </div>
                      </div>
                      <!-- Payment History - Full width on mobile, 6 columns on tablet, 4 on desktop -->
                      <div class="col-12 col-md-6 col-lg-4 mb-3 mb-lg-0">
                        <h6>Payment History</h6>
                        <div class="table-responsive" style="max-height: 150px; overflow-y: auto;">
                          <table class="table table-sm table-hover mb-0">
                            <thead class="table-light">
                              <tr>
                                <th>Date</th>
                                <th>Amount</th>
                              </tr>
                            </thead>
                            <tbody>
                              @foreach($schedule['payments'] ?? [] as $payment)
                              <tr>
                                <td>{{ $payment['date'] ?? 'N/A' }}</td>
                                <td class="text-success">${{ number_format((float)($payment['credit'] ?? 0), 2) }}</td>
                              </tr>
                              @endforeach
                              @if(isset($schedule['missed_payments']) && count($schedule['missed_payments']) > 0)
                              <tr class="table-danger">
                                <td colspan="2"><strong>Missed Payments:</strong> {{ implode(', ', $schedule['missed_payments']) }}</td>
                              </tr>
                              @endif
                            </tbody>
                          </table>
                        </div>
                      </div>
                      <!-- Future Payments - Full width on mobile, 12 columns on tablet, 4 on desktop -->
                      <div class="col-12 col-md-12 col-lg-4">
                        <h6>Future Payments</h6>
                        @if(isset($schedule['future_payments']) && count($schedule['future_payments']) > 0)
                        <div class="list-group">
                          @foreach($schedule['future_payments'] as $futureDate)
                          <div class="list-group-item list-group-item-action">
                            <i class="fas fa-calendar-day text-primary"></i>
                            {{ $futureDate }}
                          </div>
                          @endforeach
                        </div>
                        @else
                        <p class="text-muted">No future payments scheduled</p>
                        @endif
                      </div>
                    </div>
                  </div>
                </div>
                @endforeach
              </div>
            </div>
            @endif

            <!-- Income Score -->
            <div class="card border mb-3">
              <div class="card-header bg-white">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                  <div class="mb-2 mb-md-0">
                    <h5 class="mb-1 font-weight-bold">
                      <i class="fas fa-chart-line text-success mr-2"></i>
                      Income Verification Score
                    </h5>
                    <small class="text-muted">
                      Comparison between applicant declared income and verified bank income.
                    </small>
                  </div>
                  @if($incomeScore >= 95)
                  <span class="badge badge-success px-3 py-2">
                    <i class="fas fa-check-circle"></i> Excellent Match
                  </span>
                  @elseif($incomeScore >= 80)
                  <span class="badge badge-warning px-3 py-2">
                    <i class="fas fa-exclamation-circle"></i> Good Match
                  </span>
                  @else
                  <span class="badge badge-danger px-3 py-2">
                    <i class="fas fa-times-circle"></i> Low Match
                  </span>
                  @endif
                </div>
              </div>
              <div class="card-body p-2 p-md-3">
                <div class="row align-items-center">
                  <!-- Income Details - Full width on mobile, 7 columns on desktop -->
                  <div class="col-12 col-lg-7 mb-3 mb-lg-0">
                    <h4 class="font-weight-bold mb-3">
                      {{ $application->tenant->name }}
                    </h4>
                    <div class="table-responsive">
                      <table class="table table-borderless">
                        <tr>
                          <td class="text-muted">Declared Bi-Weekly Income</td>
                          <td class="text-right font-weight-bold">${{ number_format($declaredIncome,2) }}</td>
                        </tr>
                        <tr>
                          <td class="text-muted">Verified Bi-Weekly Income</td>
                          <td class="text-right text-success font-weight-bold">${{ number_format($verifiedIncome,2) }}</td>
                        </tr>
                        <tr>
                          <td class="text-muted">Difference</td>
                          <td class="text-right">${{ number_format(abs($declaredIncome-$verifiedIncome),2) }}</td>
                        </tr>
                        <tr class="border-top">
                          <td><strong>Income Match</strong></td>
                          <td class="text-right">
                            <h4 class="mb-0 text-success">{{ $incomeScore }}%</h4>
                          </td>
                        </tr>
                      </table>
                    </div>
                  </div>
                  <!-- Gauge - Full width on mobile, 5 columns on desktop, centered -->
                  <div class="col-12 col-lg-5 text-center">
                    <div class="position-relative d-inline-block" style="width: 260px; max-width: 100%;">
                      <svg viewBox="0 0 200 120" style="width: 100%;">
                        <path d="M20 100 A80 80 0 0 1 180 100" fill="none" stroke="#ececec" stroke-width="14" stroke-linecap="round" />
                        <path d="M20 100 A80 80 0 0 1 180 100" fill="none" stroke="{{ $gaugeColor }}" stroke-width="14" stroke-linecap="round" stroke-dasharray="251" stroke-dashoffset="{{ 251 - (251 * $incomeScore / 100) }}" style="transition: stroke-dashoffset .8s ease;" />
                      </svg>
                      <div class="position-absolute" style="left: 50%; top: 62%; transform: translate(-50%, -50%); text-align: center;">
                        <div class="h1 mb-0 font-weight-bold" style="color: #111827;">{{ $incomeScore }}%</div>
                      </div>
                    </div>
                  </div>
                </div>

                @if($incomeScore >= 95)
                <div class="alert alert-success mb-0 mt-3 mt-md-4 border-0 shadow-sm">
                  <i class="fas fa-check-circle mr-2"></i>
                  <strong>Excellent.</strong> Verified Bi-weekly income closely matches the applicant's declared Bi-weekly income.
                </div>
                @elseif($incomeScore >= 80)
                <div class="alert alert-warning mb-0 mt-3 mt-md-4 border-0 shadow-sm">
                  <i class="fas fa-exclamation-triangle mr-2"></i>
                  <strong>Good.</strong> Verified income is slightly below the declared Bi-weekly income but remains within an acceptable range.
                </div>
                @else
                <div class="alert alert-danger mb-0 mt-3 mt-md-4 border-0 shadow-sm">
                  <i class="fas fa-times-circle mr-2"></i>
                  <strong>Attention.</strong> A significant difference was detected between the declared and verified Bi-weekly income.
                </div>
                @endif
              </div>
            </div>

            <!-- Personal Information -->
            <div class="card border mb-3">
              <div class="card-header bg-light font-weight-bold">
                <i class="fas fa-user"></i> Personal Information
              </div>
              <div class="card-body p-2 p-md-3">
                <div class="row">
                  <!-- Full width on mobile, half width on tablet and desktop -->
                  <div class="col-12 col-md-6 mb-3 mb-md-0">
                    <div class="table-responsive">
                      <table class="table table-sm mb-0">
                        <tr>
                          <td class="w-25"><strong>Name:</strong></td>
                          <td>{{ $webhook['name'] ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                          <td><strong>Address:</strong></td>
                          <td>{{ $webhook['address'] ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                          <td><strong>Verification Date:</strong></td>
                          <td>{{ $webhook['complete_datetime'] ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                          <td><strong>Request ID:</strong></td>
                          <td>{{ $webhook['request'] ?? 'N/A' }}</td>
                        </tr>
                      </table>
                    </div>
                  </div>
                  <!-- Full width on mobile, half width on tablet and desktop -->
                  <div class="col-12 col-md-6">
                    <div class="table-responsive">
                      <table class="table table-sm mb-0">
                        <tr>
                          <td class="w-25"><strong>Status:</strong></td>
                          <td><span class="badge badge-success">{{ $webhook['status'] ?? 'N/A' }}</span></td>
                        </tr>
                        <tr>
                          <td><strong>Type:</strong></td>
                          <td>{{ $webhook['type'] ?? 'N/A' }}</td>
                        </tr>
                        <tr>
                          <td><strong>Contacts:</strong></td>
                          <td>
                            @foreach($contacts as $contact)
                            <span class="badge bg-secondary mr-1 mb-1">{{ $contact['type'] ?? '' }}: {{ $contact['contact'] ?? '' }}</span>
                            @endforeach
                          </td>
                        </tr>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Account Information -->
            <div class="card border mb-0">
              <div class="card-header bg-light font-weight-bold">
                <i class="fas fa-university"></i> Account Information
              </div>
              <div class="card-body p-2 p-md-3">
                <div class="table-responsive">
                  <table class="table table-sm table-bordered mb-0">
                    <tr>
                      <th class="w-25">Bank</th>
                      <td><strong>{{ $webhook['bank'] ?? 'N/A' }}</strong></td>
                      <th class="w-25">Account Type</th>
                      <td>{{ $account['type'] ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                      <th>Account Number</th>
                      <td>{{ $account['account'] ?? 'N/A' }}</td>
                      <th>Institution</th>
                      <td>{{ $account['institution'] ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                      <th>Transit</th>
                      <td>{{ $account['transit'] ?? 'N/A' }}</td>
                      <th>Membership #</th>
                      <td>{{ $account['membership_number'] ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                      <th>Account Description</th>
                      <td colspan="3">{{ $account['account_description'] ?? 'N/A' }}</td>
                    </tr>
                    <tr>
                      <th>Routing Code</th>
                      <td colspan="3">{{ $account['routing_code'] ?? 'N/A' }}</td>
                    </tr>
                  </table>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
      @endforeach
      @else
      <div class="alert alert-info">
        <i class="fas fa-info-circle"></i>
        No verified financial data available for this application.
        The income verification may not be completed yet or the payment is still pending.
      </div>
      @endif
    </div>
  </div>
  @endif
</div>
@endsection
@push('scripts')
<script></script>
@endpush
