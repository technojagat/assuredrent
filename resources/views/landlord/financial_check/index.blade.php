@extends('layouts.admin')
@section('title', 'Background Check (Legal Database)')

@section('content')
    @php
        use App\Support\Settings;

        // add/update by tanmay das 21-08-26: the fee now comes from the dedicated
        // "Income verification fee" setting (Admin > Settings > Payments), falling back to the
        // old background-check + KYC total when that setting is still unset.
        $amountCents = \App\Models\IncomeVerificationPayment::feeCents();
        $currency = strtoupper((string) Settings::get('STRIPE_CURRENCY', config('assured.stripe.currency', 'cad')));
        $hstRate = (float) Settings::get('HST_RATE', config('assured.tax.hst_rate', 0.13));
        $inclusive = filter_var(
            Settings::get('HST_TAX_INCLUSIVE', config('assured.tax.hst_inclusive', true)),
            FILTER_VALIDATE_BOOL,
        );

        $gross = round($amountCents / 100, 2);
        $subtotal = $inclusive ? round($gross / (1 + $hstRate), 2) : $gross;
        $hstAmt = $inclusive ? round($gross - $subtotal, 2) : round($subtotal * $hstRate, 2);

        $activeTab = $activeTab ?? request()->input('tab', 'search');

        // add/update by tanmay das 01-09-26: same province-driven tax wording as
        // bank-verification-report.blade.php, so the two payment gates can't drift apart.
        $tax = \App\Services\CanadaTaxService::calculate(
            optional($application->property)->property_state,
            $gross,
        );
        $taxParts = \App\Services\CanadaTaxService::labelParts($tax);
    @endphp

    {{-- resources/views/landlord/financial_check/index.blade.php --}}

    <style>
        .sticky-top {
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .section-card {
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
            border-radius: 8px;
        }

        .section-header {
            background-color: #f8f9fa;
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
            border-radius: 8px 8px 0 0;
            font-weight: bold;
        }

        .section-body {
            padding: 15px;
        }

        .badge-verified {
            background-color: #28a745;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
        }

        .badge-overdraft {
            background-color: #dc3545;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
        }

        .badge-no-overdraft {
            background-color: #28a745;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
        }

        .quarter-stats-table td {
            padding: 4px 8px;
        }

        .nav-tabs .nav-link {
            cursor: pointer;
        }
    </style>

    <div class="container">

        {{-- Flash Messages --}}
        @if (session('bc_payment_flash'))
            <div class="alert alert-info">{{ session('bc_payment_flash') }}</div>
        @endif

        {{-- Header --}}
        <div class="card form-card shadow-sm mb-3">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <h4 class="mb-1">
                        <i class="fas fa-money-bill-wave mr-2 text-primary"></i>
                        Tenant Income Verification Report — Application #{{ $application->application_id }}
                    </h4>
                    <div class="text-muted small">
                        @if ($latestPayment ?? null)
                            @if (($latestPayment->status ?? '') === 'succeeded')
                                <span class="badge badge-success">Paid</span>
                            @elseif(($latestPayment->status ?? '') === 'failed')
                                <span class="badge badge-danger">Failed</span>
                            @else
                                <span class="badge badge-secondary">{{ ucfirst($latestPayment->status) }}</span>
                            @endif
                            {{-- add/update by tanmay das 07-07-26 --}}
                            {{--
          @if (($latestPayment->status ?? '') === 'succeeded')
          <a href="{{ route('landlord.financial.payments.invoice.show', $latestPayment) }}" class="badge badge-danger">
            <i class="far fa-file-alt mr-1"></i> View Invoice
          </a>
          @endif
          --}}
                        @endif
                    </div>
                </div>

                {{-- add/update by tanmay das 07-07-26 --}}
                {{--
      <a href="{{ route('landlord.applications.show', $application) }}" class="btn btn-sm btn-light ml-auto">
        <i class="fas fa-arrow-left mr-1"></i> Back to Application
      </a>
      --}}
            </div>
        </div>

        {{-- Payment Gate (only if not paid; never on the admin view - add/update by tanmay das 22-08-26) --}}
        @unless (($hasPaid ?? false) || ($isAdminView ?? false))
            <form method="POST" action="{{ route('landlord.applications.financial.pay', $application) }}"
                class="card form-card mb-3">
                @csrf
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-lock mr-2"></i> Unlock Bank Fiancial Statement</h5>
                </div>

                <div class="card-body">
                    <div class="alert alert-warning d-flex align-items-start">
                        <i class="fas fa-exclamation-triangle mr-2 mt-1"></i>
                        <div>
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" id="disclaimer" name="disclaimer" value="1"
                                    required>
                                <label class="form-check-label" for="disclaimer">
                                    I accept the disclaimer (non-refundable). Data may be incomplete or inaccurate; identity is
                                    not guaranteed.
                                </label>
                            </div>
                        </div>
                    </div>

                    <button class="btn btn-primary">
                        <i class="fas fa-credit-card mr-1"></i>
                        Pay ${{ number_format($gross, 2) }}@if(!empty($taxParts)) + {{ implode(' + ', $taxParts) }}@endif {{ $currency }} to Proceed
                    </button> <span class="text-info mt-2">(Payment for financial Check & KYC Check)</span>
                    @if(!empty($taxParts))
                        <div class="small text-muted mt-2">
                            Tax shown for {{ $tax['province_name'] ?: $tax['province_code'] }} — total
                            <strong>${{ number_format($tax['total'], 2) }} {{ $currency }}</strong>.
                        </div>
                    @endif

                </div>
            </form>
        @endunless

        {{-- Tabs - shown once paid, or always on the admin view - add/update by tanmay das 22-08-26 --}}
        @if (($hasPaid ?? false) || ($isAdminView ?? false))
            <ul class="nav nav-tabs mb-3" id="backgroundCheckTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link {{ $activeTab === 'search' ? 'active' : '' }}" id="search-tab" data-toggle="tab"
                        href="#search" role="tab">
                        <i class="fas fa-search mr-1"></i> View Tenant Financial Report
                    </a>
                </li>
                {{-- add/update by tanmay das 07-07-26: commented out, content panes below are already disabled --}}
                {{--
                <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'complaints' ? 'active' : '' }}" id="complaints-tab" data-toggle="tab" href="#complaints" role="tab">
                    <i class="fas fa-exclamation-circle mr-1"></i> View Complaints
                </a>
                </li>
                <li class="nav-item">
                <a class="nav-link {{ $activeTab === 'kyc' ? 'active' : '' }}" id="kyc-tab" data-toggle="tab" href="#kyc" role="tab">
                    <i class="fas fa-id-card mr-1"></i> View KYC Documents
                </a>
                </li>
                --}}
            </ul>

            <div class="tab-content" id="">
                {{-- Tab 1: View Financial Statement --}}

                <div class="tab-pane fade {{ $activeTab === 'search' ? 'show active' : '' }}" id="search" role="tabpanel"
                    aria-labelledby="search-tab">
                    @if (isset($parsedFinancialData) && count($parsedFinancialData) > 0)
                        @foreach ($parsedFinancialData as $dataIndex => $data)
                            @php
                                $payment = $data['payment'];
                                $webhook = $data['webhook_data'];
                                $account = $data['account'];
                                $stats = $account['statistics'] ?? [];
                                $quarterAll = $stats['quarter_all_time'] ?? [];
                                $quarter3Months = $stats['quarter_3_months'] ?? [];
                                $quarter6Months = $stats['quarter_6_months'] ?? [];
                                $quarter9Months = $stats['quarter_9_months'] ?? [];
                                $quarter12Months = $stats['quarter_12_months'] ?? [];
                                $transactions = $account['transactions'] ?? [];
                                $paySchedules = $account['payschedules'] ?? [];
                                $contacts = $webhook['contacts'] ?? [];
                                $monthlyCategoryStats = $account['monthly_category_stats'] ?? [];
                                $uniqueId = 'card-' . $dataIndex . '-' . uniqid();
                                // add/update by tanmay das 22-08-26: on the admin view a report may belong to a
                                // verification that is not verified yet - flag it rather than passing it off as final.
                                $reportVerification = $data['verification'] ?? null;
                                $reportStatus = $reportVerification->status ?? null;
                            @endphp

                            {{-- @if (($isAdminView ?? false) && $reportStatus && $reportStatus !== \App\Models\IncomeVerification::STATUS_VERIFIED)
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                This report belongs to an income verification with status
                                <strong>{{ ucfirst(str_replace('_', ' ', $reportStatus)) }}</strong> - treat the figures below as provisional.
                            </div>
                            @endif --}}

                            <div class="card mb-4" id="{{ $uniqueId }}">

                                <div class="card form-card">

                                    <div class="card-header">
                                        <h5 class="mb-0">
                                            <i class="fas fa-file-invoice-dollar mr-2 text-success"></i>
                                            Tenant Income Verification Report for
                                            {{ $application->tenant->name ?? 'Tenant' }}
                                        </h5>
                                    </div>

                                    <div class="card-body">

                                        <!-- ==================== 1. PAYMENT INFORMATION ==================== -->
                                        {{-- add/update by tanmay das 22-08-26: the admin view can reach a report with no payment on file --}}
                                        @if ($payment)
                                            <div class="section-card">
                                                <div class="section-header">
                                                    <i class="fas fa-credit-card"></i> Payment Information
                                                </div>
                                                <div class="section-body">
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered mb-0">
                                                            <tr>
                                                                <th style="width: 150px;">Transaction #</th>
                                                                <td>{{ $payment->txn_no }}</td>
                                                                <th style="width: 150px;">Invoice #</th>
                                                                <td>{{ $payment->invoice_no }}</td>
                                                            </tr>
                                                            <tr>
                                                                <th>Amount</th>
                                                                <td><strong>${{ number_format((float) ($payment->amount_cents / 100), 2) }}</strong>
                                                                </td>
                                                                <th>Paid At</th>
                                                                <td>{{ $payment->paid_at ? $payment->paid_at->format('Y-m-d H:i') : 'N/A' }}
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <th>Payment Method</th>
                                                                <td>{{ ucfirst($payment->payment_method_type ?? 'N/A') }}
                                                                </td>
                                                                <th>Status</th>
                                                                <td><span
                                                                        class="{{ ($payment->status ?? '') === 'succeeded' ? 'badge-verified' : 'badge badge-secondary' }}">{{ $payment->status ?? 'N/A' }}</span>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <th>Currency</th>
                                                                <td>{{ $payment->currency ?? 'N/A' }}</td>
                                                                <th>Receipt</th>
                                                                <td>
                                                                    @if ($payment->receipt_url)
                                                                        <a href="{{ $payment->receipt_url }}"
                                                                            target="_blank" class="btn btn-sm btn-link">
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
                                        @endif

                                        <!-- ==================== 2. PERSONAL INFORMATION ==================== -->
                                        <div class="section-card">
                                            <div class="section-header">
                                                <i class="fas fa-user"></i> Personal Information
                                            </div>
                                            <div class="section-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <table class="table table-sm mb-0">
                                                            <tr>
                                                                <td style="width: 120px;"><strong>Name:</strong></td>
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
                                                    <div class="col-md-6">
                                                        <table class="table table-sm mb-0">
                                                            <tr>
                                                                <td style="width: 120px;"><strong>Status:</strong></td>
                                                                <td><span
                                                                        class="badge-verified">{{ $webhook['status'] ?? 'N/A' }}</span>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td><strong>Type:</strong></td>
                                                                <td>{{ $webhook['type'] ?? 'N/A' }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td><strong>Contacts:</strong></td>
                                                                <td>
                                                                    @foreach ($contacts as $contact)
                                                                        <span class="badge bg-secondary mr-1">
                                                                            {{ $contact['type'] ?? '' }}:
                                                                            {{ $contact['contact'] ?? '' }}
                                                                        </span>
                                                                    @endforeach
                                                                </td>
                                                            </tr>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- ==================== 3. ACCOUNT INFORMATION ==================== -->
                                        <div class="section-card">
                                            <div class="section-header">
                                                <i class="fas fa-university"></i> Account Information
                                            </div>
                                            <div class="section-body">
                                                <div class="table-responsive">
                                                    <table class="table table-sm table-bordered mb-0">
                                                        <tr>
                                                            <th style="width: 150px;">Bank</th>
                                                            <td><strong>{{ $webhook['bank'] ?? 'N/A' }}</strong></td>
                                                            <th style="width: 150px;">Account Type</th>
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
                                                            <td colspan="3">
                                                                {{ $account['account_description'] ?? 'N/A' }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>Routing Code</th>
                                                            <td colspan="3">{{ $account['routing_code'] ?? 'N/A' }}</td>
                                                        </tr>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- ==================== 4. FINANCIAL SUMMARY ==================== -->
                                        @if (!empty($stats))
                                            <div class="section-card">
                                                <div class="section-header">
                                                    <i class="fas fa-chart-bar"></i> Financial Summary
                                                </div>
                                                <div class="section-body">
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered table-hover">
                                                            <thead class="table-light">
                                                                <tr>
                                                                    <th>Metric</th>
                                                                    <th>30 Days</th>
                                                                    <th>60 Days</th>
                                                                    <th>90 Days</th>
                                                                    <th>180 Days</th>
                                                                    <th>365 Days</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <tr>
                                                                    <td><strong>Total Debits</strong></td>
                                                                    <td>${{ number_format((float) ($stats['debits_30_total'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['debits_60_total'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['debits_90_total'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['debits_180_total'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['debits_365_total'] ?? 0), 2) }}
                                                                    </td>
                                                                </tr>
                                                                <tr>
                                                                    <td><strong>Total Credits</strong></td>
                                                                    <td>${{ number_format((float) ($stats['credits_30_total'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['credits_60_total'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['credits_90_total'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['credits_180_total'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['credits_365_total'] ?? 0), 2) }}
                                                                    </td>
                                                                </tr>
                                                                <tr>
                                                                    <td><strong>Debit Count</strong></td>
                                                                    <td>{{ $stats['debits_30_count'] ?? 0 }}</td>
                                                                    <td>{{ $stats['debits_60_count'] ?? 0 }}</td>
                                                                    <td>{{ $stats['debits_90_count'] ?? 0 }}</td>
                                                                    <td>{{ $stats['debits_180_count'] ?? 0 }}</td>
                                                                    <td>{{ $stats['debits_365_count'] ?? 0 }}</td>
                                                                </tr>
                                                                <tr>
                                                                    <td><strong>Credit Count</strong></td>
                                                                    <td>{{ $stats['credits_30_count'] ?? 0 }}</td>
                                                                    <td>{{ $stats['credits_60_count'] ?? 0 }}</td>
                                                                    <td>{{ $stats['credits_90_count'] ?? 0 }}</td>
                                                                    <td>{{ $stats['credits_180_count'] ?? 0 }}</td>
                                                                    <td>{{ $stats['credits_365_count'] ?? 0 }}</td>
                                                                </tr>
                                                                <tr class="table-info">
                                                                    <td><strong>Mean Closing Balance</strong></td>
                                                                    <td>${{ number_format((float) ($stats['mean_closing_balance_30'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['mean_closing_balance_60'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['mean_closing_balance_90'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['mean_closing_balance_180'] ?? 0), 2) }}
                                                                    </td>
                                                                    <td>${{ number_format((float) ($stats['mean_closing_balance_365'] ?? 0), 2) }}
                                                                    </td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>

                                                    <div class="row mt-3">
                                                        <div class="col-md-4">
                                                            <div class="card bg-light">
                                                                <div class="card-body">
                                                                    <h6 class="card-title">Account Health</h6>
                                                                    <table class="table table-sm mb-0">
                                                                        <tr>
                                                                            <td><strong>Days of History:</strong></td>
                                                                            <td>{{ $stats['days_of_history'] ?? 'N/A' }}
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Current Overdraft:</strong></td>
                                                                            <td>
                                                                                @if (isset($stats['current_overdraft']) && $stats['current_overdraft'])
                                                                                    <span
                                                                                        class="badge-overdraft">Yes</span>
                                                                                @else
                                                                                    <span
                                                                                        class="badge-no-overdraft">No</span>
                                                                                @endif
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Mean Balance (Overall):</strong>
                                                                            </td>
                                                                            <td>${{ number_format((float) ($stats['mean_closing_balance'] ?? 0), 2) }}
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Mean Balance After Payroll:</strong>
                                                                            </td>
                                                                            <td>${{ number_format((float) ($stats['mean_balance_after_payroll'] ?? 0), 2) }}
                                                                            </td>
                                                                        </tr>
                                                                    </table>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <div class="card bg-light">
                                                                <div class="card-body">
                                                                    <h6 class="card-title">Data Availability</h6>
                                                                    <table class="table table-sm mb-0">
                                                                        <tr>
                                                                            <td><strong>Has 30 Days Data:</strong></td>
                                                                            <td>{{ isset($stats['has_30_days']) && $stats['has_30_days'] ? 'Yes' : 'No' }}
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Has 60 Days Data:</strong></td>
                                                                            <td>{{ isset($stats['has_60_days']) && $stats['has_60_days'] ? 'Yes' : 'No' }}
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Has 90 Days Data:</strong></td>
                                                                            <td>{{ isset($stats['has_90_days']) && $stats['has_90_days'] ? 'Yes' : 'No' }}
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Has 180 Days Data:</strong></td>
                                                                            <td>{{ isset($stats['has_180_days']) && $stats['has_180_days'] ? 'Yes' : 'No' }}
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Has 365 Days Data:</strong></td>
                                                                            <td>{{ isset($stats['has_365_days']) && $stats['has_365_days'] ? 'Yes' : 'No' }}
                                                                            </td>
                                                                        </tr>
                                                                    </table>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <div class="card bg-light">
                                                                <div class="card-body">
                                                                    <h6 class="card-title">Return & Loan Summary</h6>
                                                                    <table class="table table-sm mb-0">
                                                                        <tr>
                                                                            <td><strong>Returns 30 Days:</strong></td>
                                                                            <td>{{ $stats['returns_30_count'] ?? 0 }}
                                                                                (${{ number_format((float) ($stats['returns_30_net'] ?? 0), 2) }})
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Returns 90 Days:</strong></td>
                                                                            <td>{{ $stats['returns_90_count'] ?? 0 }}
                                                                                (${{ number_format((float) ($stats['returns_90_net'] ?? 0), 2) }})
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Loans 30 Days:</strong></td>
                                                                            <td>{{ $stats['loans_30_count'] ?? 0 }}
                                                                                (${{ number_format((float) ($stats['loans_30_net'] ?? 0), 2) }})
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Payday Loans 30 Days:</strong></td>
                                                                            <td>{{ $stats['payday_30_count'] ?? 0 }}
                                                                                (${{ number_format((float) ($stats['payday_30_net'] ?? 0), 2) }})
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Overdraft 30 Days:</strong></td>
                                                                            <td>{{ $stats['overdraft_30_count'] ?? 0 }}
                                                                                (${{ number_format((float) ($stats['overdraft_30_net'] ?? 0), 2) }})
                                                                            </td>
                                                                        </tr>
                                                                    </table>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        <!-- ==================== 5. QUARTERLY STATISTICS ==================== -->
                                        @if (!empty($quarterAll) || !empty($quarter3Months))
                                            <div class="section-card">
                                                <div class="section-header">
                                                    <i class="fas fa-calendar-alt"></i> Quarterly Statistics
                                                </div>
                                                <div class="section-body">
                                                    <ul class="nav nav-tabs" role="tablist">
                                                        <li class="nav-item">
                                                            <a class="nav-link active" data-bs-toggle="tab"
                                                                href="#allTime-{{ $dataIndex }}">All Time</a>
                                                        </li>
                                                        <li class="nav-item">
                                                            <a class="nav-link" data-bs-toggle="tab"
                                                                href="#threeMonths-{{ $dataIndex }}">3 Months</a>
                                                        </li>
                                                        <li class="nav-item">
                                                            <a class="nav-link" data-bs-toggle="tab"
                                                                href="#sixMonths-{{ $dataIndex }}">6 Months</a>
                                                        </li>
                                                        @if (!empty($quarter9Months) && isset($quarter9Months['number_of_deposit']) && $quarter9Months['number_of_deposit'] > 0)
                                                            <li class="nav-item">
                                                                <a class="nav-link" data-bs-toggle="tab"
                                                                    href="#nineMonths-{{ $dataIndex }}">9 Months</a>
                                                            </li>
                                                        @endif
                                                        @if (
                                                            !empty($quarter12Months) &&
                                                                isset($quarter12Months['number_of_deposit']) &&
                                                                $quarter12Months['number_of_deposit'] > 0)
                                                            <li class="nav-item">
                                                                <a class="nav-link" data-bs-toggle="tab"
                                                                    href="#twelveMonths-{{ $dataIndex }}">12 Months</a>
                                                            </li>
                                                        @endif
                                                    </ul>

                                                    <div class="tab-content mt-3">
                                                        <!-- All Time -->
                                                        <div class="tab-pane fade show active"
                                                            id="allTime-{{ $dataIndex }}">
                                                            @include(
                                                                'landlord.financial_check.partials.quarterly-stats',
                                                                ['stats' => $quarterAll, 'title' => 'All Time']
                                                            )
                                                        </div>
                                                        <!-- 3 Months -->
                                                        <div class="tab-pane fade" id="threeMonths-{{ $dataIndex }}">
                                                            @include(
                                                                'landlord.financial_check.partials.quarterly-stats',
                                                                [
                                                                    'stats' => $quarter3Months,
                                                                    'title' => '3 Months',
                                                                ]
                                                            )
                                                        </div>
                                                        <!-- 6 Months -->
                                                        <div class="tab-pane fade" id="sixMonths-{{ $dataIndex }}">
                                                            @include(
                                                                'landlord.financial_check.partials.quarterly-stats',
                                                                [
                                                                    'stats' => $quarter6Months,
                                                                    'title' => '6 Months',
                                                                ]
                                                            )
                                                        </div>
                                                        <!-- 9 Months -->
                                                        @if (!empty($quarter9Months) && isset($quarter9Months['number_of_deposit']) && $quarter9Months['number_of_deposit'] > 0)
                                                            <div class="tab-pane fade"
                                                                id="nineMonths-{{ $dataIndex }}">
                                                                @include(
                                                                    'landlord.financial_check.partials.quarterly-stats',
                                                                    [
                                                                        'stats' => $quarter9Months,
                                                                        'title' => '9 Months',
                                                                    ]
                                                                )
                                                            </div>
                                                        @endif
                                                        <!-- 12 Months -->
                                                        @if (
                                                            !empty($quarter12Months) &&
                                                                isset($quarter12Months['number_of_deposit']) &&
                                                                $quarter12Months['number_of_deposit'] > 0)
                                                            <div class="tab-pane fade"
                                                                id="twelveMonths-{{ $dataIndex }}">
                                                                @include(
                                                                    'landlord.financial_check.partials.quarterly-stats',
                                                                    [
                                                                        'stats' => $quarter12Months,
                                                                        'title' => '12 Months',
                                                                    ]
                                                                )
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        <!-- ==================== 6. MONTHLY INCOME ==================== -->
                                        @if (isset($account['employer_monthly_income']) || isset($account['government_monthly_income']))
                                            <div class="section-card">
                                                <div class="section-header">
                                                    <i class="fas fa-money-bill-wave"></i> Monthly Income Breakdown
                                                </div>
                                                <div class="section-body">
                                                    <div class="row">
                                                        <div class="col-md-7">
                                                            <div class="table-responsive">
                                                                <table class="table table-sm table-bordered">
                                                                    <thead class="table-light">
                                                                        <tr>
                                                                            <th>Period</th>
                                                                            <th>Employer</th>
                                                                            <th>Government</th>
                                                                            <th>Non-Employer</th>
                                                                            <th>Total Credit</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        @for ($i = 0; $i <= 12; $i++)
                                                                            @php
                                                                                $key = $i . '_months_ago';
                                                                                $employer =
                                                                                    (float) ($account[
                                                                                        'employer_monthly_income'
                                                                                    ][$key] ?? 0);
                                                                                $government =
                                                                                    (float) ($account[
                                                                                        'government_monthly_income'
                                                                                    ][$key] ?? 0);
                                                                                $total =
                                                                                    (float) ($account[
                                                                                        'total_monthly_credit'
                                                                                    ][$key] ?? 0);
                                                                                $nonEmployer =
                                                                                    $total - $employer - $government;
                                                                                $employerFreq =
                                                                                    $account[
                                                                                        'employer_monthly_income_freq'
                                                                                    ][$key] ?? 0;
                                                                                $govtFreq =
                                                                                    $account[
                                                                                        'government_monthly_income_freq'
                                                                                    ][$key] ?? 0;
                                                                            @endphp
                                                                            @if ($employer > 0 || $government > 0 || $total > 0)
                                                                                <tr>
                                                                                    <td><strong>{{ $i == 0 ? 'Current Month' : $i . ' months ago' }}</strong>
                                                                                    </td>
                                                                                    <td>${{ number_format($employer, 2) }}
                                                                                        @if ($employerFreq > 0)
                                                                                            <span
                                                                                                class="badge bg-info">x{{ $employerFreq }}</span>
                                                                                        @endif
                                                                                    </td>
                                                                                    <td>${{ number_format($government, 2) }}
                                                                                        @if ($govtFreq > 0)
                                                                                            <span
                                                                                                class="badge bg-info">x{{ $govtFreq }}</span>
                                                                                        @endif
                                                                                    </td>
                                                                                    <td>${{ number_format($nonEmployer, 2) }}
                                                                                    </td>
                                                                                    <td><strong>${{ number_format($total, 2) }}</strong>
                                                                                    </td>
                                                                                </tr>
                                                                            @endif
                                                                        @endfor
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                        <div class="col-md-5">
                                                            <div class="card bg-light">
                                                                <div class="card-body">
                                                                    <h6 class="card-title">Income Averages & Metrics</h6>
                                                                    <table class="table table-sm mb-0">
                                                                        <tr>
                                                                            <td><strong>Average Monthly Employer
                                                                                    Income:</strong></td>
                                                                            <td class="text-end">
                                                                                <strong>${{ number_format((float) ($account['average_monthly_employer_income'] ?? 0), 2) }}</strong>
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Average Monthly Govt
                                                                                    Income:</strong></td>
                                                                            <td class="text-end">
                                                                                <strong>${{ number_format((float) ($account['average_monthly_govt_income'] ?? 0), 2) }}</strong>
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Average Monthly Non-Employer
                                                                                    Income:</strong></td>
                                                                            <td class="text-end">
                                                                                <strong>${{ number_format((float) ($account['average_monthly_non_employer_income'] ?? 0), 2) }}</strong>
                                                                            </td>
                                                                        </tr>
                                                                        <tr class="table-info">
                                                                            <td><strong>Average Monthly Free Cash
                                                                                    Flow:</strong></td>
                                                                            <td class="text-end">
                                                                                <strong>${{ number_format((float) ($account['average_monthly_free_cash_flow'] ?? 0), 2) }}</strong>
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Employer Income 30 to
                                                                                    Average:</strong></td>
                                                                            <td class="text-end">
                                                                                {{ number_format((float) ($account['employer_income_30_to_average'] ?? 0), 2) }}x
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Total Deposit Trend:</strong></td>
                                                                            <td class="text-end">
                                                                                {{ number_format((float) ($account['total_deposit_trend'] ?? 0), 2) }}x
                                                                            </td>
                                                                        </tr>
                                                                        <tr>
                                                                            <td><strong>Likely New Account:</strong></td>
                                                                            <td class="text-end">
                                                                                @if (isset($account['likely_new_account']) && $account['likely_new_account'])
                                                                                    <span
                                                                                        class="badge bg-warning text-dark">Yes</span>
                                                                                @else
                                                                                    <span
                                                                                        class="badge bg-success">No</span>
                                                                                @endif
                                                                            </td>
                                                                        </tr>
                                                                    </table>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        <!-- ==================== 7. CATEGORY BREAKDOWN ==================== -->
                                        <div class="section-card">
                                            <div class="section-header">
                                                <i class="fas fa-tags"></i> Transaction Category Breakdown
                                            </div>
                                            <div class="section-body">
                                                <div class="table-responsive">
                                                    <table class="table table-sm table-bordered">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th>Category</th>
                                                                <th>Debit Count</th>
                                                                <th>Debit Total</th>
                                                                <th>Credit Count</th>
                                                                <th>Credit Total</th>
                                                                <th>Net</th>
                                                                <th>Status</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @php
                                                                $categories = [
                                                                    'income' => [
                                                                        'label' => 'Income',
                                                                        'icon' => 'fa-arrow-up',
                                                                    ],
                                                                    'transfer' => [
                                                                        'label' => 'Transfer',
                                                                        'icon' => 'fa-exchange-alt',
                                                                    ],
                                                                    'shopping' => [
                                                                        'label' => 'Shopping',
                                                                        'icon' => 'fa-shopping-cart',
                                                                    ],
                                                                    'fees_and_charges' => [
                                                                        'label' => 'Fees & Charges',
                                                                        'icon' => 'fa-hand-holding-usd',
                                                                    ],
                                                                    'insurance' => [
                                                                        'label' => 'Insurance',
                                                                        'icon' => 'fa-shield-alt',
                                                                    ],
                                                                    'food_and_dining' => [
                                                                        'label' => 'Food & Dining',
                                                                        'icon' => 'fa-utensils',
                                                                    ],
                                                                    'auto_and_transport' => [
                                                                        'label' => 'Auto & Transport',
                                                                        'icon' => 'fa-car',
                                                                    ],
                                                                    'bills_and_utilities' => [
                                                                        'label' => 'Bills & Utilities',
                                                                        'icon' => 'fa-file-invoice',
                                                                    ],
                                                                    'health_and_fitness' => [
                                                                        'label' => 'Health & Fitness',
                                                                        'icon' => 'fa-heartbeat',
                                                                    ],
                                                                ];
                                                            @endphp
                                                            @foreach ($categories as $key => $cat)
                                                                @php
                                                                    $debitCount =
                                                                        (int) ($account[$key . '_debit_count'] ?? 0);
                                                                    $debitTotal =
                                                                        (float) ($account[$key . '_debit_total'] ?? 0);
                                                                    $creditCount =
                                                                        (int) ($account[$key . '_credit_count'] ?? 0);
                                                                    $creditTotal =
                                                                        (float) ($account[$key . '_credit_total'] ?? 0);
                                                                    $net = (float) ($account[$key . '_net'] ?? 0);
                                                                    $rowClass =
                                                                        $net < 0
                                                                            ? 'table-danger'
                                                                            : ($net > 0
                                                                                ? 'table-success'
                                                                                : '');
                                                                    $statusIcon =
                                                                        $net < 0 ? '↓' : ($net > 0 ? '↑' : '→');
                                                                @endphp
                                                                <tr class="{{ $rowClass }}">
                                                                    <td><i class="fas {{ $cat['icon'] }}"></i>
                                                                        <strong>{{ $cat['label'] }}</strong></td>
                                                                    <td>{{ $debitCount }}</td>
                                                                    <td>${{ number_format($debitTotal, 2) }}</td>
                                                                    <td>{{ $creditCount }}</td>
                                                                    <td>${{ number_format($creditTotal, 2) }}</td>
                                                                    <td><strong>${{ number_format($net, 2) }}</strong>
                                                                    </td>
                                                                    <td>
                                                                        <span
                                                                            class="badge {{ $net < 0 ? 'bg-danger' : ($net > 0 ? 'bg-success' : 'bg-secondary') }}">
                                                                            {{ $statusIcon }}
                                                                            {{ $net < 0 ? 'Negative' : ($net > 0 ? 'Positive' : 'Neutral') }}
                                                                        </span>
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                        <tfoot class="table-light">
                                                            <tr>
                                                                <th><strong>TOTAL</strong></th>
                                                                @php
                                                                    $totalDebitCount = 0;
                                                                    $totalDebitTotal = 0;
                                                                    $totalCreditCount = 0;
                                                                    $totalCreditTotal = 0;
                                                                    $totalNet = 0;
                                                                    foreach ($categories as $key => $cat) {
                                                                        $totalDebitCount +=
                                                                            (int) ($account[$key . '_debit_count'] ??
                                                                                0);
                                                                        $totalDebitTotal +=
                                                                            (float) ($account[$key . '_debit_total'] ??
                                                                                0);
                                                                        $totalCreditCount +=
                                                                            (int) ($account[$key . '_credit_count'] ??
                                                                                0);
                                                                        $totalCreditTotal +=
                                                                            (float) ($account[$key . '_credit_total'] ??
                                                                                0);
                                                                        $totalNet +=
                                                                            (float) ($account[$key . '_net'] ?? 0);
                                                                    }
                                                                @endphp
                                                                <th>{{ $totalDebitCount }}</th>
                                                                <th>${{ number_format($totalDebitTotal, 2) }}</th>
                                                                <th>{{ $totalCreditCount }}</th>
                                                                <th>${{ number_format($totalCreditTotal, 2) }}</th>
                                                                <th><strong>${{ number_format($totalNet, 2) }}</strong>
                                                                </th>
                                                                <th></th>
                                                            </tr>
                                                        </tfoot>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- ==================== 8. MONTHLY CATEGORY STATS ==================== -->
                                        @if (!empty($monthlyCategoryStats))
                                            <div class="section-card">
                                                <div class="section-header">
                                                    <i class="fas fa-chart-pie"></i> Monthly Category Statistics
                                                </div>
                                                <div class="section-body">
                                                    <div class="table-responsive"
                                                        style="max-height: 400px; overflow-y: auto;">
                                                        <table class="table table-sm table-bordered table-hover">
                                                            <thead class="table-light sticky-top">
                                                                <tr>
                                                                    <th>Month</th>
                                                                    <th>Income</th>
                                                                    <th>Transfer</th>
                                                                    <th>Shopping</th>
                                                                    <th>Fees & Charges</th>
                                                                    <th>Insurance</th>
                                                                    <th>Food & Dining</th>
                                                                    <th>Auto & Transport</th>
                                                                    <th>Bills & Utilities</th>
                                                                    <th>Health & Fitness</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($monthlyCategoryStats as $monthStat)
                                                                    @php
                                                                        $result = $monthStat['result'] ?? [];
                                                                        $start = $monthStat['start'] ?? 'N/A';
                                                                        $end = $monthStat['end'] ?? 'N/A';
                                                                        $monthLabel = date('M Y', strtotime($start));
                                                                    @endphp
                                                                    <tr>
                                                                        <td><strong>{{ $monthLabel }}</strong><br><small>{{ $start }}
                                                                                to {{ $end }}</small></td>
                                                                        <td
                                                                            class="{{ (float) ($result['income_net'] ?? 0) >= 0 ? 'table-success' : 'table-danger' }}">
                                                                            ${{ number_format((float) ($result['income_net'] ?? 0), 2) }}
                                                                        </td>
                                                                        <td
                                                                            class="{{ (float) ($result['transfer_net'] ?? 0) >= 0 ? 'table-success' : 'table-danger' }}">
                                                                            ${{ number_format((float) ($result['transfer_net'] ?? 0), 2) }}
                                                                        </td>
                                                                        <td
                                                                            class="{{ (float) ($result['shopping_net'] ?? 0) >= 0 ? 'table-success' : 'table-danger' }}">
                                                                            ${{ number_format((float) ($result['shopping_net'] ?? 0), 2) }}
                                                                        </td>
                                                                        <td
                                                                            class="{{ (float) ($result['fees_and_charges_net'] ?? 0) >= 0 ? 'table-success' : 'table-danger' }}">
                                                                            ${{ number_format((float) ($result['fees_and_charges_net'] ?? 0), 2) }}
                                                                        </td>
                                                                        <td
                                                                            class="{{ (float) ($result['insurance_net'] ?? 0) >= 0 ? 'table-success' : 'table-danger' }}">
                                                                            ${{ number_format((float) ($result['insurance_net'] ?? 0), 2) }}
                                                                        </td>
                                                                        <td
                                                                            class="{{ (float) ($result['food_and_dining_net'] ?? 0) >= 0 ? 'table-success' : 'table-danger' }}">
                                                                            ${{ number_format((float) ($result['food_and_dining_net'] ?? 0), 2) }}
                                                                        </td>
                                                                        <td
                                                                            class="{{ (float) ($result['auto_and_transport_net'] ?? 0) >= 0 ? 'table-success' : 'table-danger' }}">
                                                                            ${{ number_format((float) ($result['auto_and_transport_net'] ?? 0), 2) }}
                                                                        </td>
                                                                        <td
                                                                            class="{{ (float) ($result['bills_and_utilities_net'] ?? 0) >= 0 ? 'table-success' : 'table-danger' }}">
                                                                            ${{ number_format((float) ($result['bills_and_utilities_net'] ?? 0), 2) }}
                                                                        </td>
                                                                        <td
                                                                            class="{{ (float) ($result['health_and_fitness_net'] ?? 0) >= 0 ? 'table-success' : 'table-danger' }}">
                                                                            ${{ number_format((float) ($result['health_and_fitness_net'] ?? 0), 2) }}
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        <!-- ==================== 9. PAY SCHEDULES ==================== -->
                                        @if (!empty($paySchedules))
                                            <div class="section-card">
                                                <div class="section-header">
                                                    <i class="fas fa-calendar-check"></i> Pay Schedules
                                                </div>
                                                <div class="section-body">
                                                    @foreach ($paySchedules as $schedule)
                                                        <div class="card mb-3">
                                                            <div class="card-header bg-light">
                                                                <div
                                                                    class="d-flex justify-content-between align-items-center">
                                                                    <h6 class="mb-0">
                                                                        {{ $schedule['details'] ?? 'N/A' }}</h6>
                                                                    <span class="badge bg-primary">Score:
                                                                        {{ $schedule['score'] ?? 'N/A' }}</span>
                                                                </div>
                                                            </div>
                                                            <div class="card-body">
                                                                <div class="row">
                                                                    <div class="col-md-4">
                                                                        <table class="table table-sm mb-0">
                                                                            <tr>
                                                                                <td><strong>Account:</strong></td>
                                                                                <td>{{ $schedule['account'] ?? 'N/A' }}
                                                                                </td>
                                                                            </tr>
                                                                            <tr>
                                                                                <td><strong>Income Type:</strong></td>
                                                                                <td>{{ $schedule['income_type'] ?? 'N/A' }}
                                                                                </td>
                                                                            </tr>
                                                                            <tr>
                                                                                <td><strong>Frequency:</strong></td>
                                                                                <td><span
                                                                                        class="badge bg-info">{{ $schedule['frequency'] ?? 'N/A' }}</span>
                                                                                </td>
                                                                            </tr>
                                                                            <tr>
                                                                                <td><strong>Monthly Income:</strong></td>
                                                                                <td><strong>${{ number_format((float) ($schedule['monthly_income'] ?? 0), 2) }}</strong>
                                                                                </td>
                                                                            </tr>
                                                                            @if (isset($schedule['estimated_gross_income']))
                                                                                <tr>
                                                                                    <td><strong>Est. Gross Income:</strong>
                                                                                    </td>
                                                                                    <td>${{ number_format((float) ($schedule['estimated_gross_income'] ?? 0), 2) }}
                                                                                    </td>
                                                                                </tr>
                                                                            @endif
                                                                        </table>
                                                                    </div>
                                                                    <div class="col-md-4">
                                                                        <h6>Payment History</h6>
                                                                        <div class="table-responsive"
                                                                            style="max-height: 150px; overflow-y: auto;">
                                                                            <table class="table table-sm table-hover mb-0">
                                                                                <thead class="table-light">
                                                                                    <tr>
                                                                                        <th>Date</th>
                                                                                        <th>Amount</th>
                                                                                    </tr>
                                                                                </thead>
                                                                                <tbody>
                                                                                    @foreach ($schedule['payments'] ?? [] as $payment)
                                                                                        <tr>
                                                                                            <td>{{ $payment['date'] ?? 'N/A' }}
                                                                                            </td>
                                                                                            <td class="text-success">
                                                                                                ${{ number_format((float) ($payment['credit'] ?? 0), 2) }}
                                                                                            </td>
                                                                                        </tr>
                                                                                    @endforeach
                                                                                    @if (isset($schedule['missed_payments']) && count($schedule['missed_payments']) > 0)
                                                                                        <tr class="table-danger">
                                                                                            <td colspan="2">
                                                                                                <strong>Missed
                                                                                                    Payments:</strong>
                                                                                                {{ implode(', ', $schedule['missed_payments']) }}
                                                                                            </td>
                                                                                        </tr>
                                                                                    @endif
                                                                                </tbody>
                                                                            </table>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-4">
                                                                        <h6>Future Payments</h6>
                                                                        @if (isset($schedule['future_payments']) && count($schedule['future_payments']) > 0)
                                                                            <div class="list-group">
                                                                                @foreach ($schedule['future_payments'] as $futureDate)
                                                                                    <div
                                                                                        class="list-group-item list-group-item-action">
                                                                                        <i
                                                                                            class="fas fa-calendar-day text-primary"></i>
                                                                                        {{ $futureDate }}
                                                                                    </div>
                                                                                @endforeach
                                                                            </div>
                                                                        @else
                                                                            <p class="text-muted">No future payments
                                                                                scheduled</p>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif

                                        <!-- ==================== 10. RECENT TRANSACTIONS ==================== -->
                                        @if (!empty($transactions))
                                            <div class="section-card">
                                                <div class="section-header">
                                                    <i class="fas fa-list"></i> Recent Transactions
                                                    <span class="badge bg-secondary">{{ count($transactions) }}
                                                        total</span>
                                                </div>
                                                <div class="section-body">
                                                    <div class="table-responsive"
                                                        style="max-height: 500px; overflow-y: auto;">
                                                        <table class="table table-sm table-hover">
                                                            <thead class="table-light sticky-top">
                                                                <tr>
                                                                    <th>Date</th>
                                                                    <th>Description</th>
                                                                    <th>Category</th>
                                                                    <th>Flags</th>
                                                                    <th>Credit</th>
                                                                    <th>Debit</th>
                                                                    <th>Balance</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($transactions as $transaction)
                                                                    @php
                                                                        $credit = (float) ($transaction['credit'] ?? 0);
                                                                        $debit = (float) ($transaction['debit'] ?? 0);
                                                                        $flags = $transaction['flags'] ?? [];
                                                                        $isReturn = in_array('is_return', $flags);
                                                                        $isPayday = in_array('is_payday', $flags);
                                                                        $isPayroll = in_array('is_payroll', $flags);
                                                                        $isOverdraft = in_array(
                                                                            'is_in_overdraft',
                                                                            $flags,
                                                                        );
                                                                        $isBankruptcy = in_array(
                                                                            'is_bankruptcy_trustee',
                                                                            $flags,
                                                                        );
                                                                    @endphp
                                                                    <tr
                                                                        class="{{ $isReturn ? 'table-warning' : ($isOverdraft ? 'table-danger' : '') }}">
                                                                        <td>{{ $transaction['date'] ?? 'N/A' }}</td>
                                                                        <td>{{ Str::limit($transaction['details'] ?? 'N/A', 50) }}
                                                                        </td>
                                                                        <td>
                                                                            <span
                                                                                class="badge bg-secondary">{{ $transaction['category'] ?? 'N/A' }}</span>
                                                                        </td>
                                                                        <td>
                                                                            @if ($isPayroll)
                                                                                <span
                                                                                    class="badge bg-success">Payroll</span>
                                                                            @endif
                                                                            @if ($isPayday)
                                                                                <span
                                                                                    class="badge bg-warning text-dark">Payday
                                                                                    Loan</span>
                                                                            @endif
                                                                            @if ($isReturn)
                                                                                <span class="badge bg-info">Return</span>
                                                                            @endif
                                                                            @if ($isOverdraft)
                                                                                <span
                                                                                    class="badge bg-danger">Overdraft</span>
                                                                            @endif
                                                                            @if ($isBankruptcy)
                                                                                <span
                                                                                    class="badge bg-dark">Bankruptcy</span>
                                                                            @endif
                                                                        </td>
                                                                        <td class="text-success">
                                                                            @if ($credit > 0)
                                                                                <strong>${{ number_format($credit, 2) }}</strong>
                                                                            @else
                                                                                -
                                                                            @endif
                                                                        </td>
                                                                        <td class="text-danger">
                                                                            @if ($debit > 0)
                                                                                <strong>${{ number_format($debit, 2) }}</strong>
                                                                            @else
                                                                                -
                                                                            @endif
                                                                        </td>
                                                                        <td>
                                                                            <strong
                                                                                class="{{ (float) ($transaction['balance'] ?? 0) < 0 ? 'text-danger' : 'text-success' }}">
                                                                                ${{ number_format((float) ($transaction['balance'] ?? 0), 2) }}
                                                                            </strong>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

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

                {{-- Tab 2: View Complaints --}}
                <!-- <div class="tab-pane fade {{ $activeTab === 'complaints' ? 'show active' : '' }}" id="complaints" role="tabpanel" aria-labelledby="complaints-tab">
          <div class="card form-card">
            <div class="card-header">
              <h5 class="mb-0"><i class="fas fa-exclamation-circle mr-2 text-danger"></i> Complaints for {{ $application->tenant->name ?? 'Tenant' }}</h5>
            </div>
            <div class="card-body">
              @php
                  $statusBadge = function ($status) {
                      $s = strtolower((string) $status);
                      return $s === 'approved' ? 'success' : ($s === 'rejected' ? 'danger' : 'warning');
                  };
                  $myComplaint = \App\Models\TenantComplaint::where('tenant_id', $application->tenant_id)
                      ->where('landlord_id', auth()->id())
                      ->latest()
                      ->first();
                  $complaints = isset($complaints)
                      ? $complaints
                      : \App\Models\TenantComplaint::with(['application.property', 'landlord'])
                          ->where('tenant_id', $application->tenant_id)
                          ->where('status', 'approved')
                          ->latest()
                          ->paginate(10);
              @endphp

              {{-- Your complaint --}}
              @if ($myComplaint)
              @php
                  $bClass = $statusBadge($myComplaint->status ?? 'pending');
                  $rawMyDate = $myComplaint->complaint_date ?? $myComplaint->created_at;
                  $date = $rawMyDate ? \Carbon\Carbon::parse($rawMyDate)->format('d M Y') : '—';
                  $prop = optional($myComplaint->application)->property ?? ($myComplaint->property ?? null);
                  $isPendingOrRejected = in_array(
                      strtolower($myComplaint->status ?? 'pending'),
                      ['pending', 'rejected'],
                      true,
                  );
              @endphp

              <div class="border rounded p-3 mb-4" style="border-color:#bee5eb;background:#f8fdff;">
                <div class="d-flex justify-content-between align-items-center">
                  <div class="small">
                    @if ($myComplaint->status == 'pending' || $myComplaint->status == 'rejected')
    <span class="badge badge-{{ $bClass }}">{{ ucfirst(strtolower($myComplaint->status ?? 'pending')) }}</span>
    @endif
                    <span class="ml-2 font-weight-bold">Your complaint</span>
                  </div>
                  <div class="small text-muted">{{ $date }}</div>
                </div>

                @if ($isPendingOrRejected)
                <div class="mt-2 small text-muted">
                  @if (strtolower($myComplaint->status ?? 'pending') === 'pending')
    <i class="fas fa-hourglass-half mr-1"></i>
                  <strong>Pending!</strong> waiting for Admin approval to publish.
@else
    <i class="fas fa-ban mr-1"></i>
                  <strong>Rejected by Admin</strong> (not published).
    @endif
                </div>
                @endif

                <div class="mt-2">
                  <strong>Document:</strong>
                  @if (\App\Support\StoredFile::exists($myComplaint->document_path))
    <a href="{{ asset('public/' . $myComplaint->document_path) }}" target="_blank">View</a>
@else
    —
    @endif
                </div>

                @if (!empty($myComplaint->remark))
    <div class="mt-2">{{ $myComplaint->remark }}</div>
    @endif
              </div>
              @endif

              {{-- All approved complaints --}}
              @php $skipId = $myComplaint && strtolower($myComplaint->status) === 'approved' ? $myComplaint->id : null; @endphp
              @forelse($complaints as $c)
    @continue($skipId && $c->id == $skipId)
              @php
                  $status = strtolower($c->status ?? 'approved');
                  $badge = $statusBadge($status);
                  $rawDate = $c->complaint_date ?? $c->created_at;
                  $date = $rawDate ? \Carbon\Carbon::parse($rawDate)->format('d M Y') : '—';
                  $prop = optional($c->application)->property ?? ($c->property ?? null);
                  $isYou = (int) $c->landlord_id === (int) auth()->id();
              @endphp

              <div class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center">
                  <div class="small">
                    <span class="badge badge-{{ $badge }}">{{ ucfirst($status) }}</span>

                    @if (!empty($c->complaint_id))
    <span class="ml-2">· ID:
                      <span class="badge badge-dark">{{ $c->complaint_id }}</span>
                    </span>
    @endif

                    @if ($prop)
    <span class="ml-2">
                      <i class="fas fa-home text-muted mr-1"></i><span class="property-name">{{ $prop->property_title }}</span>
                    </span>
    @endif
                  </div>
                  <div class="small text-muted">{{ $date }}</div>
                </div>

                <div class="mt-2 small text-muted">
                  From: <strong>{{ optional($c->landlord)->name ?? '—' }}</strong>
                  @if ($isYou)
    <span class="text-success">(you)</span>
    @endif
                  @if (!empty($c->application?->application_id))
    <span class="ml-2">· App ID:
                    <span class="badge badge-dark">{{ $c->application->application_id }}</span>
                  </span>
    @endif
                </div>

                <div class="mt-2">
                  <strong>Document:</strong>
                  @if (\App\Support\StoredFile::exists($c->document_path))
    <a href="{{ asset('public/' . $c->document_path) }}" target="_blank">View</a>
@else
    —
    @endif
                </div>

                @if (!empty($c->remark))
    <div class="mt-2">{{ $c->remark }}</div>
    @endif
              </div>
          @empty
              @if (!$myComplaint)
    <div class="alert alert-light border mb-0">
                No complaints for this tenant yet.
              </div>
    @endif
    @endforelse

              @if ($complaints instanceof \Illuminate\Pagination\LengthAwarePaginator && $complaints->count() > 0)
    <div class="mt-3">
                {{ $complaints->links('pagination::bootstrap-4') }}
              </div>
    @endif
            </div>
          </div>
        </div> -->

                {{-- Tab 3: View KYC Documents --}}
                <!-- <div class="tab-pane fade {{ $activeTab === 'kyc' ? 'show active' : '' }}" id="kyc" role="tabpanel" aria-labelledby="kyc-tab">
          <div class="card form-card">
            <div class="card-header">
              <h5 class="mb-0"><i class="fas fa-id-card mr-2 text-primary"></i> KYC Documents</h5>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <div class="upload-tile h-100 d-flex flex-column">
                    <div class="upload-tile-head">
                      <span class="title">ID Proof 1</span>
                      @if ($application->id_proof_1)
    <span class="badge badge-success">Provided</span>
@else
    <span class="badge badge-light">Not provided</span>
    @endif
                    </div>
                    <div class="flex-grow-1">
                      @if (\App\Support\StoredFile::exists($application->id_proof_1))
    <div class="small text-muted mb-2">ID Proof document is on record.</div>
                      <a href="{{ asset('public/' . $application->id_proof_1) }}" target="_blank" class="btn btn-sm btn-light">
                        <i class="fas fa-external-link-alt mr-1"></i> View file
                      </a>
@else
    <div class="text-muted">No ID Proof 1 document uploaded.</div>
    @endif
                    </div>
                  </div>
                </div>

                <div class="col-md-6 mb-3">
                  <div class="upload-tile h-100 d-flex flex-column">
                    <div class="upload-tile-head">
                      <span class="title">ID Proof 2</span>
                      @if ($application->id_proof_2)
    <span class="badge badge-success">Provided</span>
@else
    <span class="badge badge-light">Not provided</span>
    @endif
                    </div>
                    <div class="flex-grow-1">
                      @if (\App\Support\StoredFile::exists($application->id_proof_2))
    <div class="small text-muted mb-2">ID Proof document is on record.</div>
                      <a href="{{ asset('public/' . $application->id_proof_2) }}" target="_blank" class="btn btn-sm btn-light">
                        <i class="fas fa-external-link-alt mr-1"></i> View file
                      </a>
@else
    <div class="text-muted">No ID Proof 2 document uploaded.</div>
    @endif
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div> -->

            </div>
        @endif
    </div>
@endsection
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const jurSel = document.getElementById('jurisdiction');
            const dbSel = document.getElementById('database_select');

            if (!jurSel) return;

            // Function to fetch databases for a jurisdiction
            async function fetchDatabases(jurisdictionId) {
                if (!jurisdictionId) {
                    if (dbSel) {
                        dbSel.disabled = true;
                        dbSel.innerHTML = '<option value="">-- select jurisdiction first --</option>';
                    }
                    return;
                }

                if (dbSel) {
                    dbSel.disabled = true;
                    dbSel.innerHTML = '<option value="">Loading...</option>';
                }

                try {
                    const res = await fetch("{{ url('landlord/jurisdiction') }}/" + encodeURIComponent(
                        jurisdictionId) + "/databases", {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    if (!res.ok) throw new Error('Network error: ' + res.status);

                    const json = await res.json();
                    const data = json.data || [];

                    if (!Array.isArray(data) || data.length === 0) {
                        if (dbSel) {
                            dbSel.innerHTML = '<option value="">-- no databases found --</option>';
                            dbSel.disabled = true;
                        }
                        return;
                    }

                    if (dbSel) {
                        dbSel.disabled = false;
                        dbSel.innerHTML = '<option value="">-- select database --</option>';

                        data.forEach(function(db) {
                            const opt = document.createElement('option');
                            let dataArray = db.split("-");
                            opt.value = dataArray[0];
                            opt.text = dataArray[1];
                            dbSel.appendChild(opt);
                        });

                        // If there's already a selected value from the server, set it
                        @if (isset($input['database_id']) && !empty($input['database_id']))
                            const existingDb = "{{ $input['database_id'] ?? '' }}";
                            if (existingDb) {
                                dbSel.value = existingDb;
                            }
                        @endif
                    }

                } catch (err) {
                    console.error(err);
                    if (dbSel) {
                        dbSel.disabled = true;
                        dbSel.innerHTML = '<option value="">-- error loading --</option>';
                    }
                }
            }

            // Initialize on page load if jurisdiction exists
            if (jurSel && jurSel.value) {
                fetchDatabases(jurSel.value);
            }

            // Also handle changes
            if (jurSel) {
                jurSel.addEventListener('change', function() {
                    fetchDatabases(this.value);
                });
            }

            // Handle tab persistence
            $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
                const id = e.target.getAttribute('href');
                if (id) {
                    const tab = id.replace('#', '');
                    history.replaceState(null, '', '?tab=' + tab);
                }
            });
        });
    </script>
@endpush
