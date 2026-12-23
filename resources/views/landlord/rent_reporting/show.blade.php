{{-- add/update by tanmay das 22-12-26: landlord Rent Payment Reporting page -- consent status, report form (missed
     months + note + declaration), payment and the admin's FrontLobby updates for every report --}}
@extends('layouts.admin')

@section('title', 'Rent Payment Reporting — ' . ($application->agreement_id ?: ($application->application_id ?: '#' . $application->id)))

@push('styles')
<style>
  .rpr-months { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: .25rem .75rem; max-height: 260px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: .25rem; padding: .5rem .75rem; }
  .rpr-pay-callout { border-left: 4px solid #1f4b99; }
  tr.rpr-highlight { background: #fff8e1; }
</style>
@endpush

@section('content')
@php
  [$cClass, $cText] = \App\Models\RentReportingConsent::badgeFor($consent);
  $rentTerms = \App\Models\TenantApplication::rentTermsText($application->final_rent_amount, $application->rent_due_day);
  $feeAvailable = $quote['base_cents'] > 0;
  $payReport = $payReportId ? $reports->firstWhere('id', $payReportId) : null;
  if ($payReport && $payReport->isPaid()) { $payReport = null; }
  $oldMonths = (array) old('unpaid_months', []);
  // add/update by tanmay das 22-12-26: month schedule (grace periods) replaces the last-24-months grid
  $scheduleRows = collect($schedule['rows'] ?? []);
  $hasReportable = $scheduleRows->contains(fn ($r) => $r['state'] === 'reportable');
@endphp
<div class="container-fluid">
  <div class="card card-outline card-info">
    <div class="card-header d-flex align-items-center flex-wrap">
      <h3 class="card-title mb-0">
        <i class="fas fa-file-invoice-dollar mr-2" aria-hidden="true"></i>Rent Payment Reporting
      </h3>
      <a href="{{ $backUrl }}" class="btn btn-sm btn-light ml-auto my-1">
        <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back to Applicants
      </a>
    </div>

    <div class="card-body">
      <div class="row">
        <div class="col-lg-6">
          <dl class="row mb-3">
            <dt class="col-sm-4">Tenant</dt>
            <dd class="col-sm-8">{{ $application->tenant?->name ?? '—' }} @if($application->tenant?->tenant_id)<span class="badge badge-dark">{{ $application->tenant->tenant_id }}</span>@endif</dd>
            <dt class="col-sm-4">Property</dt>
            <dd class="col-sm-8">{{ $application->property?->property_title ?? '—' }}</dd>
            <dt class="col-sm-4">Application</dt>
            <dd class="col-sm-8"><a href="{{ route('landlord.applications.show', $application->id) }}">{{ $application->application_id ?: '#' . $application->id }}</a></dd>
            <dt class="col-sm-4">Agreement No.</dt>
            <dd class="col-sm-8"><span class="application-no">{{ $application->agreement_id ?? '—' }}</span></dd>
            <dt class="col-sm-4">Rent Terms</dt>
            <dd class="col-sm-8">{{ $rentTerms ?? '—' }}</dd>
            <dt class="col-sm-4">Tenant Consent</dt>
            <dd class="col-sm-8">
              <span class="badge badge-{{ $cClass }}">{{ $cText }}</span>
              @if($consent?->responded_at)
                <small class="text-muted ml-1">{{ $consent->responded_at->format('d M Y, g:i A') }}</small>
              @elseif($consent?->requested_at)
                <small class="text-muted ml-1">requested {{ $consent->requested_at->format('d M Y, g:i A') }}</small>
              @endif
            </dd>
          </dl>

          @if($blockedReason)
            <div class="alert alert-warning">{{ $blockedReason }}.</div>
          @elseif(!$consent || !$consent->isApproved())
            <form method="POST" action="{{ route('landlord.applications.rent-reporting.consent', $application) }}" class="mb-3">
              @csrf
@include('rent_reporting._tz_input')
              <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-paper-plane mr-1" aria-hidden="true"></i>
                {{ $consent ? 'Resend Consent Request' : 'Request Consent' }}
              </button>
              <small class="text-muted d-block mt-1">The tenant must approve before you can report rent payments.</small>
            </form>
          @endif
        </div>

        <div class="col-lg-6">
          @if($payReport)
            <div class="card rpr-pay-callout mb-3">
              <div class="card-body">
                <h5 class="mb-2"><i class="fas fa-credit-card mr-1" aria-hidden="true"></i> Complete payment</h5>
                <p class="mb-2">
                  Report <strong>{{ $payReport->invoice_no }}</strong> ({{ $payReport->unpaid_months_text }}) is saved.
                  Pay <strong>${{ number_format($quote['total_cents'] / 100, 2) }} CAD</strong>
                  @if($quote['tax_cents'] > 0)<span class="text-muted">(${{ number_format($quote['base_cents'] / 100, 2) }} + {{ implode(' + ', $quote['tax_parts']) ?: 'tax' }})</span>@endif
                  so our team can file it with FrontLobby.
                </p>
                @if($feeAvailable)
                <form method="POST" action="{{ route('landlord.rent-reporting.pay', $payReport) }}">
                  @csrf
@include('rent_reporting._tz_input')
                  <button type="submit" class="btn btn-success"><i class="fas fa-lock mr-1" aria-hidden="true"></i> Pay Now</button>
                </form>
                @else
                  <div class="text-muted small">Payments are not available yet. Please try again later.</div>
                @endif
              </div>
            </div>
          @endif

          @if(!$blockedReason && $consent?->isApproved())
          <div class="card mb-3">
            <div class="card-header"><strong>Report Rent Payment</strong></div>
            <div class="card-body">
              @if($rentTerms)
                <p class="mb-2"><i class="fas fa-info-circle text-info mr-1" aria-hidden="true"></i>
                  Monthly rent: <strong>${{ number_format((float) $application->final_rent_amount, 2) }}</strong>, due on day <strong>{{ $application->rent_due_day }}</strong> of each month{{ \App\Services\RentPaymentScheduleService::graceText((int) $application->rent_due_day) }}.</p>
                <p class="small text-muted mb-2">{{-- add/update by tanmay das 22-12-26 --}}
                  A missed month can be reported from its due date until its grace period ends. If it is not reported by then,
                  it is recorded as paid by the tenant automatically. Times are in {{ $schedule['tz'] }}.</p>
              @endif
              <form method="POST" action="{{ route('landlord.applications.rent-reporting.store', $application) }}" novalidate>
                @csrf
@include('rent_reporting._tz_input')
                {{-- add/update by tanmay das 22-12-26: only months whose due date has passed and whose grace period has not
                     ended (and that are not recorded yet) can be reported; recorded months are shown locked --}}
                <div class="form-group">
                  <label class="font-weight-bold mb-1">Month(s) the tenant did not pay <span class="text-danger">*</span></label>
                  @if($scheduleRows->isEmpty())
                    <div class="alert alert-light border small mb-0">No rent month is due yet since the tenant's approval.</div>
                  @else
                  <div class="rpr-months @error('unpaid_months') border-danger @enderror @error('unpaid_months.*') border-danger @enderror" role="group" aria-label="Unpaid months">
                    @foreach($scheduleRows as $row)
                      @php $ym = $row['key']; $canReport = $row['state'] === 'reportable'; @endphp
                      <div class="custom-control custom-checkbox mb-1">
                        <input type="checkbox" class="custom-control-input" id="rprMonth{{ $ym }}" name="unpaid_months[]" value="{{ $ym }}"
                          {{ $canReport ? '' : 'disabled' }} {{ $canReport && in_array($ym, $oldMonths, true) ? 'checked' : '' }}>
                        <label class="custom-control-label" for="rprMonth{{ $ym }}">
                          {{ $row['label'] }}
                          @if($canReport)
                            <small class="d-block text-muted">due {{ $row['due']->format('d M') }}, report by {{ $row['grace_end']->format('d M, g:i A') }}</small>
                          @elseif($row['record'])
                            <i class="fas fa-lock text-muted ml-1" aria-hidden="true"></i>
                            <span class="badge badge-{{ $row['record']->status_badge }} d-block mt-1">{{ $row['record']->status_label }}</span>
                          @else
                            <i class="fas fa-lock text-muted ml-1" aria-hidden="true"></i>
                            <small class="d-block text-muted">grace period ended</small>
                          @endif
                        </label>
                      </div>
                    @endforeach
                  </div>
                  @endif
                  @if(!$hasReportable)
                    <div class="alert alert-info small mt-2 mb-0">
                      No month can be reported right now.
                      @if($schedule['next'])
                        The next reporting window is for <strong>{{ $schedule['next']['label'] }}</strong>:
                        from {{ $schedule['next']['due']->format('d M Y') }} until {{ \App\Models\RentReportingEvent::formatInZone($schedule['next']['grace_end'], $schedule['tz']) }}.
                      @endif
                    </div>
                  @endif
                  @error('unpaid_months')<div class="text-danger small">{{ $message }}</div>@enderror
                  @error('unpaid_months.*')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                  <label for="rprNote" class="font-weight-bold mb-1">Note</label>
                  <textarea id="rprNote" name="note" rows="3" maxlength="2000" class="form-control @error('note') is-invalid @enderror"
                    placeholder="Anything our team should know (e.g. partial payment, payment arrangement)">{{ old('note') }}</textarea>
                  @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                  <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input @error('declaration') is-invalid @enderror" id="rprDeclaration" name="declaration" value="1" {{ old('declaration') ? 'checked' : '' }}>
                    <label class="custom-control-label" for="rprDeclaration">
                      I confirm that the information above is accurate and complete, and that I have the tenant's authorization
                      to report their rent payment history to FrontLobby.
                    </label>
                    @error('declaration')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                  </div>
                </div>
                <p class="small text-muted mb-2">
                  Fee: ${{ number_format($quote['base_cents'] / 100, 2) }} CAD
                  @if($quote['tax_cents'] > 0) + tax (${{ number_format($quote['total_cents'] / 100, 2) }} total)@endif,
                  paid after you submit the report.
                </p>
                <button type="submit" class="btn btn-primary" {{ ($feeAvailable && $hasReportable) ? '' : 'disabled' }}>
                  <i class="fas fa-file-upload mr-1" aria-hidden="true"></i> Submit Report
                </button>
                @unless($feeAvailable)
                  <small class="text-muted d-block mt-1">Rent payment reporting is not available yet.</small>
                @endunless
              </form>
            </div>
          </div>
          @endif
        </div>
      </div>

      {{-- add/update by tanmay das 22-12-26: month-by-month record history --}}
      @if($consent?->isApproved())
        <h5 class="mt-2">Rent Payment Records</h5>
        <p class="small text-muted mb-2">Months are tracked from the tenant's approval. Unreported months are recorded as paid when their grace period ends.</p>
        <div class="mb-4">@include('rent_reporting._records', ['records' => $records])</div>
      @endif

      <h5 class="mt-2">Reports</h5>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead>
            <tr>
              <th>Submitted</th>
              <th>Invoice</th>
              <th>Unpaid Month(s)</th>
              <th>Payment</th>
              <th>Status</th>
              <th>Update from AssuredRent</th>
              <th class="text-right">Action</th>
            </tr>
          </thead>
          <tbody>
            @forelse($reports as $r)
              @php [$rClass, $rText] = \App\Models\RentPaymentReport::badgeFor($r); @endphp
              <tr class="{{ $payReport && $payReport->id === $r->id ? 'rpr-highlight' : '' }}">
                <td class="text-nowrap">{{ $r->created_at->format('d M Y, g:i A') }}</td>
                <td>{{ $r->invoice_no }}</td>
                <td>{{ $r->unpaid_months_text }}@if($r->note)<br><small class="text-muted">{{ \Illuminate\Support\Str::limit($r->note, 80) }}</small>@endif</td>
                <td>
                  @if($r->isPaid())
                    <span class="badge badge-success">Paid</span><br><small class="text-muted">{{ optional($r->paid_at)->format('d M Y') }}</small>
                  @else
                    <span class="badge badge-secondary">Unpaid</span>
                  @endif
                </td>
                <td>
                  <span class="badge badge-{{ $r->report_status === 'awaiting_admin' ? 'info' : $rClass }}">{{ $r->report_status === 'awaiting_admin' ? 'Awaiting Admin Update' : $rText }}</span>
                  @if($r->report_status === 'awaiting_admin' && $r->admin_due_at)
                    <br><small class="text-muted">update expected by {{ $r->admin_due_at->format('d M Y, g:i A') }}</small>
                  @endif
                </td>
                <td>
                  @if($r->admin_update_message)
                    {!! nl2br(e($r->admin_update_message)) !!}
                    <br><small class="text-muted">{{ optional($r->admin_updated_at)->format('d M Y, g:i A') }}</small>
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
                <td class="text-right text-nowrap">
                  @if($r->isPaid())
                    <a href="{{ route('landlord.rent_reporting.payments.invoice.show', $r) }}" class="btn btn-sm btn-outline-secondary">
                      <i class="far fa-file-alt mr-1" aria-hidden="true"></i> Invoice
                    </a>
                  @elseif($feeAvailable && !$blockedReason && $consent?->isApproved())
                    <form method="POST" action="{{ route('landlord.rent-reporting.pay', $r) }}" class="d-inline">
                      @csrf
@include('rent_reporting._tz_input')
                      <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-credit-card mr-1" aria-hidden="true"></i> Pay Now</button>
                    </form>
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-muted p-4">No rent payment reports yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
