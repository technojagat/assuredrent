@extends('layouts.admin')
@section('title','Background Check (Legal Database)')

@section('content')
@php
  use App\Support\Settings;

  // Read values straight from settings table (with safe fallbacks to config you've already mapped)
  $amountCents = (int) Settings::get('BACKGROUND_CHECK_AMOUNT_CENTS', config('assured.bg.amount_cents', 0));
  $currency    = strtoupper((string) Settings::get('STRIPE_CURRENCY', config('assured.stripe.currency', 'cad')));
  $hstRate     = (float) Settings::get('HST_RATE', config('assured.tax.hst_rate', 0.13));
  $inclusive   = filter_var(Settings::get('HST_TAX_INCLUSIVE', config('assured.tax.hst_inclusive', true)), FILTER_VALIDATE_BOOL);

  // Calculations
  $gross   = round($amountCents / 100, 2);
  $subtotal= $inclusive ? round($gross / (1 + $hstRate), 2) : $gross;
  $hstAmt  = $inclusive ? round($gross - $subtotal, 2) : round($subtotal * $hstRate, 2);
@endphp

<div class="container">

  {{-- Flash Messages --}}
  @if(session('bc_payment_flash'))
    <div class="alert alert-info">{{ session('bc_payment_flash') }}</div>
  @endif

  {{-- Header --}}
  <div class="card form-card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <h4 class="mb-1">
          <i class="fas fa-balance-scale mr-2 text-primary"></i>
          Background Check — Application #{{ $application->application_id }}
        </h4>
        <div class="text-muted small">
          Search ON LTB decisions by tenant name (partial matches allowed)
        </div>
      </div>

      <a href="{{ route('landlord.applications.show', $application) }}" class="btn btn-sm btn-light ml-auto">
        <i class="fas fa-arrow-left mr-1"></i> Back to Application
      </a>
    </div>
  </div>

  {{-- Payment Gate (only if not paid) --}}
  @unless($hasPaid ?? false)
    <form method="POST" action="{{ route('landlord.applications.background.pay', $application) }}" class="card form-card mb-3">
      @csrf
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="fas fa-lock mr-2"></i> Unlock Search</h5>
        {{-- If you want to show a breakdown, uncomment below --}}
        {{-- <small class="text-muted">
          Amount (excl. HST): ${{ number_format($subtotal,2) }} {{ $currency }}
          <span class="text-muted">| HST {{ (int)round($hstRate*100) }}% calculated at checkout</span>
        </small> --}}
      </div>

      <div class="card-body">
        <div class="alert alert-warning d-flex align-items-start">
          <i class="fas fa-exclamation-triangle mr-2 mt-1"></i>
          <div>
            <div class="form-check mb-1">
              <input class="form-check-input" type="checkbox" id="disclaimer" name="disclaimer" value="1" required>
              <label class="form-check-label" for="disclaimer">
                I accept the disclaimer (non-refundable). Data may be incomplete or inaccurate; identity is not guaranteed.
              </label>
            </div>
          </div>
        </div>

        <button class="btn btn-primary">
          <i class="fas fa-credit-card mr-1"></i>
          Pay ${{ number_format($gross,2) }} {{ $currency }} to Proceed
        </button>
        {{-- <div class="small text-muted mt-2">
          (Approx. subtotal ${{ number_format($subtotal,2) }} + HST ${{ number_format($hstAmt,2) }} = ${{ number_format($gross,2) }})
        </div> --}}
      </div>
    </form>
  @endunless

  {{-- Payment Status (trimmed) --}}
  @if($latestPayment ?? null)
    <div class="card form-card mb-3">
      <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-receipt mr-2"></i> Payment Status</h5>
      </div>
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            @if(($latestPayment->status ?? '') === 'succeeded')
              <span class="badge badge-success">Paid</span>
            @elseif(($latestPayment->status ?? '') === 'failed')
              <span class="badge badge-danger">Failed</span>
            @else
              <span class="badge badge-secondary">{{ ucfirst($latestPayment->status) }}</span>
            @endif
          </div>

          <div>
            @if(($latestPayment->status ?? '') === 'succeeded')
              <a href="{{ route('landlord.payments.invoice.show', $latestPayment) }}" class="btn btn-outline-secondary btn-sm">
                <i class="far fa-file-alt mr-1"></i> View Invoice
              </a>
            @endif
          </div>
        </div>
      </div>
    </div>
  @endif

  {{-- Search form --}}
  <form method="GET" action="{{ route('landlord.applications.background.search', $application) }}" class="card form-card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0"><i class="fas fa-search mr-2"></i> Search Legal Database</h5>
    </div>

    <div class="card-body">
      <div class="form-row">
        <div class="form-group col-md-8">
          <input type="hidden" name="q" value="{{ old('q', $input['q'] ?? ($application->tenant->name ?? '')) }}">
          <h5 class="bg-success p-2 rounded text-white d-inline-block">
            <strong>Tenant name:</strong>
            {{ old('q', $input['q'] ?? ($application->tenant->name ?? '')) }}
          </h5>
        </div>
      </div>

      @if($hasPaid ?? false)
        <button class="btn btn-primary">
          <i class="fas fa-search mr-1"></i> Search
        </button>
      @else
        <div class="alert alert-info mb-0">
          <i class="fas fa-info-circle mr-1"></i>
          Please complete payment to enable the search.
        </div>
      @endif
    </div>
  </form>

  {{-- API/top-level errors --}}
  @if(!empty($error))
    <div class="alert alert-danger">
      <i class="fas fa-times-circle mr-1"></i> {{ $error }}
    </div>
  @endif

  {{-- Results --}}
  @if(($hasPaid ?? false))
    @if(isset($paginator) && $paginator->count())
      <div class="card form-card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="fas fa-list mr-2"></i> Matches</h5>
          <small class="text-muted">Total: {{ $paginator->total() }}</small>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover table-results mb-0">
              <thead>
                <tr>
                  <th style="width:10%;" class="text-center">Sl. No.</th>
                  <th style="width:60%;">Title</th>
                  <th style="width:25%;">Citation</th>
                  <th style="width:15%;" class="text-right pr-3">Open</th>
                </tr>
              </thead>
              <tbody>
                @foreach($paginator as $row)
                  <tr>
                    <td class="text-center">{{ ($paginator->firstItem() ?? 0) + $loop->index }}</td>
                    <td>{{ $row['title'] ?: '—' }}</td>
                    <td>{{ $row['citation'] ?: '—' }}</td>
                    <td class="text-right pr-3">
                      @if(!empty($row['siteUrl']))
                        <a target="_blank" class="btn btn-sm btn-outline-primary" href="{{ $row['siteUrl'] }}">
                          <i class="fas fa-external-link-alt"></i> Open
                        </a>
                      @else
                        <span class="text-muted">—</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="px-3 py-2 d-flex justify-content-center">
            {{ $paginator->appends(request()->except('page'))->links() }}
          </div>
        </div>
      </div>
    @else
      <div class="alert alert-light border">
        <i class="far fa-folder-open mr-1"></i> No matches found.
      </div>
    @endif
  @endif

</div>
@endsection
