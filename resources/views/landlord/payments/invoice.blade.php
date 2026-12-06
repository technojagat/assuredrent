@extends('layouts.admin')
@section('title', $data['subject'] ?? 'Invoice')

@section('content')
    <style>
        /* add/update by tanmay das 20-08-26: single rule for both media -- the logo
           is print-only (d-none d-print-block), so there is nothing to override */
        .invoice-logo {
            max-height: 140px;
            width: auto;
        }

        @media print {

            /* Hide buttons, links and navigation.
               add/update by tanmay das 20-08-26: was also hiding
               .d-flex.justify-content-between, which is the class on the invoice's
               own Invoice Date / Invoice No / Order ID row -- that block disappeared
               from every printed invoice. Page furniture is marked .no-print instead
               (AdminLTE already hides .no-print, .main-header and .main-sidebar). */
            .btn,
            a,
            nav,
            .navbar,
            .footer,
            .card-header,
            .no-print,
            [onclick],
            [role="button"] {
                display: none !important;
            }

            /* Remove card borders and shadows for cleaner print */
            .card {
                border: none !important;
                box-shadow: none !important;
            }

            /* Adjust layout for print */
            body {
                background: #fff !important;
            }

            .container {
                width: 100%;
                max-width: 100%;
            }
        }
    </style>
    <div class="container">

        <div class="d-flex justify-content-between align-items-center mb-3 no-print">
            <h4 class="mb-0"><i class="far fa-file-alt mr-2"></i> {{ $data['subject'] ?? 'Invoice' }}</h4>
            <div>
                <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                    <i class="fas fa-print mr-1"></i> Print
                </button>
                <a href="{{ route('landlord.payments.index') }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Transactions
                </a>
            </div>
        </div>

        {{-- add/update by tanmay das 20-08-26: site logo, print-only
             (d-none hides it on screen, Bootstrap's d-print-block brings it back for print) --}}
        <div class="mb-3 d-none d-print-block">
            <img src="{{ \App\Support\Settings::logoUrl() }}"
                 alt="{{ config('app.name', 'AssuredRent') }} logo"
                 class="invoice-logo">
        </div>

        <div class="card form-card">
            <div class="card-body">
                <div class="mb-5 d-flex justify-content-between">
                    <div>
                        {{-- Mirror the landlord email layout --}}
                        <h5 class="mb-1">Payment Receipt / Invoice</h5>
                        <p class="text-muted mb-3">Hello {{ $data['landlordName'] }}, your invoice is below.</p>
                    </div>
                    <div>
                        <strong>Invoice Date:</strong> {{ $data['invoiceDate'] }}<br>
                        <strong>Invoice No:</strong> {{ $data['invoiceNo'] }}<br>
                        <strong>Order ID:</strong> {{ $data['orderId'] }}
                    </div>
                </div>

                {{-- Reuse the invoice table partial used by emails --}}
                @include('emails.background_check._invoice_table', $data)

                <p class="mt-3 text-muted">{{ $data['issuerLine'] }}</p>
                <p class="mt-2">This invoice has been paid with: {{ $data['paidWith'] }}</p>

                @if (!empty($data['receiptUrl']))
                    <a target="_blank" href="{{ $data['receiptUrl'] }}" class="btn btn-outline-secondary">
                        View Stripe Receipt
                    </a>
                @endif

                {{-- add/update by tanmay das 20-08-26: sign-off is print-only --}}
                <div class="mt-5 d-none d-print-block">
                    <h5><strong>Received with thanks,</strong></h5>
                    <h5><strong>AssuredRent Team</strong></h5>
                </div>
            </div>
        </div>

    </div>
@endsection
