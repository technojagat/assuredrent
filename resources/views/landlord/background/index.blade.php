@extends('layouts.admin')
@section('title','Background Check (Legal Database)')

@section('content')
@php
  use App\Support\Settings;

  // add/update by tanmay das 28-07-26: landlord's background-check payment is the background-check
  // fee only -- KYC_CHECK_AMOUNT_CENTS is a separate, tenant-side fee and must not be added here.
  $amountCents = (int) Settings::get('BACKGROUND_CHECK_AMOUNT_CENTS', config('assured.bg.amount_cents', 0));
  $currency    = strtoupper((string) Settings::get('STRIPE_CURRENCY', config('assured.stripe.currency', 'cad')));
  $hstRate     = (float) Settings::get('HST_RATE', config('assured.tax.hst_rate', 0.13));
  $inclusive   = filter_var(Settings::get('HST_TAX_INCLUSIVE', config('assured.tax.hst_inclusive', true)), FILTER_VALIDATE_BOOL);

  $gross   = round($amountCents / 100, 2);
  $subtotal= $inclusive ? round($gross / (1 + $hstRate), 2) : $gross;
  $hstAmt  = $inclusive ? round($gross - $subtotal, 2) : round($subtotal * $hstRate, 2);

  $activeTab = $activeTab ?? request()->input('tab', 'search');
  $isAdmin = \App\Support\AdminAccess::isPanelUser(auth()->user());

  // add/update by tanmay das 29-08-26: the pay button spells out which tax applies and at what
  // rate, resolved from the PROPERTY's province (properties.property_state) through the same
  // CanadaTaxService the invoice uses, so the button and the invoice can't disagree.
  // Resolved here rather than in the controller because eight different controller methods
  // render this view -- passing it from each one would leave most of them without it.
  $tax = \App\Services\CanadaTaxService::calculate(
      optional($application->property)->property_state,
      $gross
  );

  // add/update by tanmay das 01-09-26: label building moved onto CanadaTaxService so this
  // button and the Stripe line items are worded from the same code, not two copies of it.
  $taxParts = \App\Services\CanadaTaxService::labelParts($tax);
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
          @if($latestPayment ?? null)
            @if(($latestPayment->status ?? '') === 'succeeded')
              <span class="badge badge-success">Paid</span>
            @elseif(($latestPayment->status ?? '') === 'failed')
              <span class="badge badge-danger">Failed</span>
            @else
              <span class="badge badge-secondary">{{ ucfirst($latestPayment->status) }}</span>
            @endif
            @if(($latestPayment->status ?? '') === 'succeeded')
              <a href="{{ $isAdmin ? route('admin.payments.invoice.show', $latestPayment) : route('landlord.payments.invoice.show', $latestPayment) }}" class="badge badge-danger">
                <i class="far fa-file-alt mr-1"></i> View Invoice
              </a>
            @endif
          @endif
        </div>
      </div>

      <div class="ml-auto d-flex flex-wrap align-items-center">
        {{-- add/update by tanmay das 29-08-26: shortcut to the same "Mark as Checked" dialog
             the pending list uses, so an admin doesn't have to go back to that list to
             record the result. Once the check is marked, this becomes a link to the
             completed report instead -- re-submitting the dialog would overwrite the
             stored note with whatever the (empty) form posts. --}}
        @if($isAdmin)
          @if($application->landlord_background_check_status === 'checked')
            <a href="{{ route('admin.background.checked', $application) }}" class="btn btn-sm btn-outline-success mr-2">
              <i class="fas fa-clipboard-check mr-1"></i> View Checked Report
            </a>
          @else
            <button type="button" class="btn btn-sm btn-success mr-2"
                    data-toggle="modal" data-target="#markCheckedModal"
                    onclick="setMarkCheckedApplicationId({{ $application->id }})">
              <i class="fas fa-check mr-1"></i> Mark as Checked
            </button>
          @endif
        @endif

        <a href="{{ $isAdmin ? route('admin.background.pending.index') : route('landlord.applications.show', $application) }}" class="btn btn-sm btn-light">
          <i class="fas fa-arrow-left mr-1"></i> Back to {{ $isAdmin ? 'Pending List' : 'Application' }}
        </a>
      </div>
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
              {{-- add/update by tanmay das 18-07-26 --}}
              <label class="form-check-label" for="disclaimer">
                I accept the disclaimer (<a href="#" target="_blank">non-refundable</a>). Data may be incomplete or inaccurate; identity is not guaranteed.
              </label>
            </div>
          </div>
        </div>

        {{-- add/update by tanmay das 29-08-26: the fee now spells out the applicable tax and rate
             for the property's province, e.g. "$9.99 + HST(13%)" in Ontario, "$9.99 + GST(5%) +
             QST(9.975%)" in Quebec. A province with no rate on record shows the fee alone. --}}
        <button type="submit" class="btn btn-primary" id="bgCheckPayBtn" disabled>
          <i class="fas fa-credit-card mr-1"></i>
          Pay ${{ number_format($gross,2) }}@if(!empty($taxParts)) + {{ implode(' + ', $taxParts) }}@endif {{ $currency }} to Proceed
        </button> {{-- add/update by tanmay das 28-07-26: label matches the background-check-only charge --}}
        <span class="text-info mt-2">(Payment for Background Check)</span>
        @if(!empty($taxParts))
          <div class="small text-muted mt-2">
            Tax shown for {{ $tax['province_name'] ?: $tax['province_code'] }} — total
            <strong>${{ number_format($tax['total'], 2) }} {{ $currency }}</strong>.
          </div>
        @endif

      </div>
    </form>
  @endunless

  {{-- Tabs - Only show if paid --}}
  @if($hasPaid ?? false)
    <ul class="nav nav-tabs mb-3" id="backgroundCheckTabs" role="tablist">
      <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'search' ? 'active' : '' }}" id="search-tab" data-toggle="tab" href="#search" role="tab">
          <i class="fas fa-search mr-1"></i> Search Legal Database
        </a>
      </li>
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
    </ul>

    <div class="tab-content" id="backgroundCheckTabsContent">
      {{-- Tab 1: Search Legal Database --}}
      <div class="tab-pane fade {{ $activeTab === 'search' ? 'show active' : '' }}" id="search" role="tabpanel" aria-labelledby="search-tab">
        {{-- Search form --}}
        <form method="GET" action="{{ $isAdmin ? route('admin.background.search', $application) : route('landlord.applications.background.search', $application) }}" class="card form-card mb-3">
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
                >
                  <option value="">-- select jurisdiction first --</option>
                </select>
              </div>

              <div class=" col-md-3">
                <button type="submit" class="btn mt-4 btn-primary btn-block btn-sm">
                  <i class="fas fa-search mr-1"></i> Search
                </button>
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
        @if(!empty($items))
          <div class="card form-card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
              <h5 class="mb-0"><i class="fas fa-list mr-2"></i> Matches</h5>
              <div class="d-flex align-items-center">
                <small class="text-muted mr-3">Total: {{ count($items) }}</small>
                {{-- add/update by tanmay das 23-07-26 - searches every column across all matches, not just the visible page --}}
                <div class="input-group input-group-sm" style="width: 240px;">
                  <div class="input-group-prepend">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                  </div>
                  <input type="text" id="matchesTableSearch" class="form-control" placeholder="Search all matches...">
                </div>
              </div>
            </div>
            <div class="card-body p-0">
              <div class="table-responsive">
                <table id="canliiMatchesTable" class="table table-hover table-results mb-0">
                  <thead>
                    <tr>
                      <th style="width:10%;" class="text-center">Sl. No.</th>
                      <th style="width:60%;">Title</th>
                      <th style="width:25%;">Citation</th>
                      <th style="width:15%;" class="text-right pr-3">Open</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($items as $row)
                      <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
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
            </div>
          </div>
        @elseif(isset($items) && empty($items))
          <div class="alert alert-light border">
            <i class="far fa-folder-open mr-1"></i> No matches found.
          </div>
        @endif
      </div>

      {{-- Tab 2: View Complaints --}}
      <div class="tab-pane fade {{ $activeTab === 'complaints' ? 'show active' : '' }}" id="complaints" role="tabpanel" aria-labelledby="complaints-tab">
        <div class="card form-card">
          <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-exclamation-circle mr-2 text-danger"></i> Complaints for {{ $application->tenant->name ?? 'Tenant' }}</h5>
          </div>
          <div class="card-body">
            @php
              $statusBadge = function ($status) {
                $s = strtolower((string)$status);
                return $s === 'approved' ? 'success' : ($s === 'rejected' ? 'danger' : 'warning');
              };
              $myComplaint = \App\Models\TenantComplaint::where('tenant_id', $application->tenant_id)
                ->where('landlord_id', auth()->id())
                ->latest()
                ->first();
              $complaints = isset($complaints) ? $complaints : \App\Models\TenantComplaint::with(['application.property', 'landlord'])
                ->where('tenant_id', $application->tenant_id)
                ->where('status', 'approved')
                ->latest()
                ->paginate(10);
            @endphp

            {{-- Your complaint --}}
            @if($myComplaint)
              @php
                $bClass = $statusBadge($myComplaint->status ?? 'pending');
                $rawMyDate = $myComplaint->complaint_date ?? $myComplaint->created_at;
                $date = $rawMyDate ? \Carbon\Carbon::parse($rawMyDate)->format('d M Y') : '—';
                $prop = optional($myComplaint->application)->property ?? ($myComplaint->property ?? null);
                $isPendingOrRejected = in_array(strtolower($myComplaint->status ?? 'pending'), ['pending','rejected'], true);
              @endphp

              <div class="border rounded p-3 mb-4" style="border-color:#bee5eb;background:#f8fdff;">
                <div class="d-flex justify-content-between align-items-center">
                  <div class="small">
                    @if($myComplaint->status == 'pending' || $myComplaint->status == 'rejected')
                      <span class="badge badge-{{ $bClass }}">{{ ucfirst(strtolower($myComplaint->status ?? 'pending')) }}</span>
                    @endif
                    <span class="ml-2 font-weight-bold">Your complaint</span>
                  </div>
                  <div class="small text-muted">{{ $date }}</div>
                </div>

                @if($isPendingOrRejected)
                  <div class="mt-2 small text-muted">
                    @if(strtolower($myComplaint->status ?? 'pending') === 'pending')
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
                    <a href="{{ asset('public/'.$myComplaint->document_path) }}" target="_blank">View</a>
                  @else
                    —
                  @endif
                </div>

                @if(!empty($myComplaint->remark))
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
                $isYou = (int)($c->landlord_id) === (int)auth()->id();
              @endphp

              <div class="border rounded p-3 mb-3">
                <div class="d-flex justify-content-between align-items-center">
                  <div class="small">
                    <span class="badge badge-{{ $badge }}">{{ ucfirst($status) }}</span>

                    @if(!empty($c->complaint_id))
                      <span class="ml-2">· ID:
                        <span class="badge badge-dark">{{ $c->complaint_id }}</span>
                      </span>
                    @endif

                    @if($prop)
                      <span class="ml-2">
                        <i class="fas fa-home text-muted mr-1"></i><span class="property-name">{{ $prop->property_title }}</span>
                      </span>
                    @endif
                  </div>
                  <div class="small text-muted">{{ $date }}</div>
                </div>

                <div class="mt-2 small text-muted">
                  From: <strong>{{ optional($c->landlord)->name ?? '—' }}</strong>
                  @if($isYou)<span class="text-success">(you)</span>@endif
                  @if(!empty($c->application?->application_id))
                    <span class="ml-2">· App ID:
                      <span class="badge badge-dark">{{ $c->application->application_id }}</span>
                    </span>
                  @endif
                </div>

                <div class="mt-2">
                  <strong>Document:</strong>
                  @if (\App\Support\StoredFile::exists($c->document_path))
                    <a href="{{ asset('public/'.$c->document_path) }}" target="_blank">View</a>
                  @else
                    —
                  @endif
                </div>

                @if(!empty($c->remark))
                  <div class="mt-2">{{ $c->remark }}</div>
                @endif
              </div>
            @empty
              @if(!$myComplaint)
                <div class="alert alert-light border mb-0">
                  No complaints for this tenant yet.
                </div>
              @endif
            @endforelse

            @if($complaints instanceof \Illuminate\Pagination\LengthAwarePaginator && $complaints->count() > 0)
              <div class="mt-3">
                {{ $complaints->links('pagination::bootstrap-4') }}
              </div>
            @endif
          </div>
        </div>
      </div>

      {{-- Tab 3: View KYC Documents --}}
      <div class="tab-pane fade {{ $activeTab === 'kyc' ? 'show active' : '' }}" id="kyc" role="tabpanel" aria-labelledby="kyc-tab">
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
                    @if($application->id_proof_1)
                      <span class="badge badge-success">Provided</span>
                    @else
                      <span class="badge badge-light">Not provided</span>
                    @endif
                  </div>
                  <div class="flex-grow-1">
                    @if (\App\Support\StoredFile::exists($application->id_proof_1))
                      <div class="small text-muted mb-2">ID Proof document is on record.</div>
                      <a href="{{ asset('public/'.$application->id_proof_1) }}" target="_blank" class="btn btn-sm btn-light">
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
                    @if($application->id_proof_2)
                      <span class="badge badge-success">Provided</span>
                    @else
                      <span class="badge badge-light">Not provided</span>
                    @endif
                  </div>
                  <div class="flex-grow-1">
                    @if (\App\Support\StoredFile::exists($application->id_proof_2))
                      <div class="small text-muted mb-2">ID Proof document is on record.</div>
                      <a href="{{ asset('public/'.$application->id_proof_2) }}" target="_blank" class="btn btn-sm btn-light">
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
      </div>
    </div>
  @endif

  {{-- add/update by tanmay das 29-08-26: the dialog the header shortcut opens. Admin-only --
       the PATCH route behind it sits in the role:admin group, so it must never render for
       a landlord. --}}
  @if($isAdmin && $application->landlord_background_check_status !== 'checked')
    @include('admin.applications.partials._mark_checked_modal')
  @endif
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // add/update by tanmay das 28-07-26
    // Keep the payment button disabled until the disclaimer checkbox is checked
    const disclaimer = document.getElementById('disclaimer');
    const payBtn = document.getElementById('bgCheckPayBtn');
    if (disclaimer && payBtn) {
        const toggleBgCheckPayBtn = function () {
            payBtn.disabled = !disclaimer.checked;
        };
        toggleBgCheckPayBtn();
        disclaimer.addEventListener('change', toggleBgCheckPayBtn);
    }
});

document.addEventListener('DOMContentLoaded', function () {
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
            const res = await fetch("{{ url(($isAdmin ? 'admin' : 'landlord').'/jurisdiction') }}/" + encodeURIComponent(jurisdictionId) + "/databases", {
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
        jurSel.addEventListener('change', function () {
            fetchDatabases(this.value);
        });
    }

    // Handle tab persistence
    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        const id = e.target.getAttribute('href');
        if (id) {
            const tab = id.replace('#', '');
            history.replaceState(null, '', '?tab=' + tab);
        }
    });
});
</script>

{{-- add/update by tanmay das 23-07-26 - client-side search + pagination over the full Matches result set (not just the current server page) --}}
<script>
$(function () {
    var $table = $('#canliiMatchesTable');
    if (!$table.length || !$.fn.DataTable) return;

    var table = $table.DataTable({
        responsive: true,
        autoWidth: false,
        pageLength: 10,
        order: [],
        dom: 'rt<"d-flex justify-content-center py-2"p>'
    });

    $('#matchesTableSearch').on('keyup', function () {
        table.search(this.value).draw();
    });
});
</script>
@endpush
