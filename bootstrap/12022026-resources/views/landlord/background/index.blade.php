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

  // incoming props:
  // $jurisdictions (collection), $selectedJurisdiction (string)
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
          Search legal decisions by tenant name (partial matches allowed)
          @if($latestPayment ?? null)
          @if(($latestPayment->status ?? '') === 'succeeded')
              <span class="badge badge-success">Paid</span>
            @elseif(($latestPayment->status ?? '') === 'failed')
              <span class="badge badge-danger">Failed</span>
            @else
              <span class="badge badge-secondary">{{ ucfirst($latestPayment->status) }}</span>
            @endif
            @if(($latestPayment->status ?? '') === 'succeeded')
              <a href="{{ route('landlord.payments.invoice.show', $latestPayment) }}" class="badge badge-danger">
                <i class="far fa-file-alt mr-1"></i> View Invoice 
              </a>
            @endif
            @endif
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
      </div>
    </form>
  @endunless

  {{-- Payment Status (trimmed) --}}
  @if($latestPayment ?? null)
   <!--  <div class="card form-card mb-3">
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
    </div> -->
  @endif

  {{-- Search form (formal, aligned layout) --}}
  <form method="GET" action="{{ route('landlord.applications.background.search', $application) }}" class="card form-card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0"><i class="fas fa-search mr-2"></i> Search Legal Database</h5>
    </div>

    <div class="card-body">
      <div class="form-row">
        {{-- Tenant name (readonly input for consistent UI) --}}
        <div class="form-group col-md-3">
          <label for="tenant_name" class="font-weight-bold">Tenant name<span class="text-danger">*</span></label>
          <input
            type="text"
            id="tenant_name"
            name="q"
            class="form-control form-control-sm"
            value="{{ old('q', $input['q'] ?? ($application->tenant->name ?? '')) }}"
            readonly
            aria-describedby="tenantHelp"
          />
          <small id="tenantHelp" class="form-text text-muted">Partial matches allowed; results depend on database selection.</small>
        </div>

        {{-- Jurisdiction dropdown --}}
        <div class="form-group col-md-3">
          <label for="jurisdiction" class="font-weight-bold">Select Jurisdiction<span class="text-danger">*</span></label>
          <select
            name="jurisdiction"
            id="jurisdiction"
            class="form-control form-control-sm"
            @if(!($hasPaid ?? false)) disabled @endif
            required
          >
            @if(isset($jurisdictions) && $jurisdictions->count())
              @foreach($jurisdictions as $j)
                <option value="{{ $j->jurisdictionId }}"
                  @if( (string)old('jurisdiction', $selectedJurisdiction ?? '') === (string)$j->jurisdictionId ) selected @endif
                >
                  {{ $j->jurisdiction_name }}
                </option>
              @endforeach
            @else
              <option value="{{ old('jurisdiction', $selectedJurisdiction ?? 'on') }}">{{ $selectedJurisdiction ?? 'Ontario' }}</option>
            @endif
          </select>
        </div>

        {{-- Database dropdown --}}
        <div class="form-group col-md-3">
          <label for="database_select" class="font-weight-bold">Database<span class="text-danger">*</span></label>
          <select
            name="database_id"
            id="database_select"
            class="form-control form-control-sm"
            required
            @if(!($hasPaid ?? false)) disabled @endif 
          >
            <option value="">-- select jurisdiction first --</option>
          </select>
        </div>

        <div class=" col-md-3">
          @if($hasPaid ?? false)
            <button type="submit" class="btn mt-4 btn-primary btn-block btn-sm">
              <i class="fas fa-search mr-1"></i> Search
            </button>
          @else
            <div class="w-100">
              <button
                type="button"
                class="btn btn-outline-secondary btn-block btn-sm"
                disabled
              >
                <i class="fas fa-search mr-1"></i> Search (Paid only)
              </button>
            </div>
          @endif
        </div>
      </div>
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
                        @elseif(empty($row['siteUrl']))
                            @php 
                                $year = explode(" ", $row['citation']); 
                                $file_folder_name = strtolower(str_replace(' ', '', $row['citation']));

                                $site_url = "https://www.canlii.org/fr/qc/qcca/doc/".$year[0]."/".$file_folder_name."/".$file_folder_name.".pdf";
                            @endphp
                            <a target="_blank" class="btn btn-sm btn-outline-primary" href="{{$site_url}}">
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
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const jurSel = document.getElementById('jurisdiction');
    const dbSel = document.getElementById('database_select');

    if (!jurSel) return;

    // Function to fetch databases for a jurisdiction
    async function fetchDatabases(jurisdictionId) {
        if (!jurisdictionId) {
            dbSel.disabled = true;
            dbSel.innerHTML = '<option value="">-- select jurisdiction first --</option>';
            return;
        }

        dbSel.disabled = true;
        dbSel.innerHTML = '<option value="">Loading...</option>';

        try {
            const res = await fetch("{{ url('landlord/jurisdiction') }}/" + encodeURIComponent(jurisdictionId) + "/databases", {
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
                dbSel.innerHTML = '<option value="">-- no databases found --</option>';
                dbSel.disabled = true;
                return;
            }

            dbSel.disabled = false;
            dbSel.innerHTML = '<option value="">-- select database --</option>';

            data.forEach(function (db) {
                const opt = document.createElement('option');
                let dataArray = db.split("-");
                opt.value = dataArray[0];
                opt.text = dataArray[1];
                dbSel.appendChild(opt);
            });

            // If there's already a selected value from the server, set it
            @if(isset($input['database_id']) && !empty($input['database_id']))
                const existingDb = "{{ $input['database_id'] ?? '' }}";
                if (existingDb) {
                    dbSel.value = existingDb;
                }
            @endif

        } catch (err) {
            console.error(err);
            dbSel.disabled = true;
            dbSel.innerHTML = '<option value="">-- error loading --</option>';
        }
    }

    // Initialize on page load
    fetchDatabases(jurSel.value);

    // Also handle changes
    jurSel.addEventListener('change', function () {
        fetchDatabases(this.value);
    });
});
</script>
@endpush