{{-- add/update by tanmay das 11-12-26: landlord status / result page for a Canadian Criminal Record Check --}}
@extends('layouts.admin')

@section('title', 'Criminal Record Check — ' . ($application->application_id ?: '#' . $application->id))

@section('content')
@php [$bClass, $bText] = $badge; @endphp
<div class="container-fluid">
  <div class="card card-outline card-info">
    <div class="card-header d-flex align-items-center flex-wrap">
      <h3 class="card-title mb-0">
        <i class="fas fa-fingerprint mr-2" aria-hidden="true"></i>Canadian Criminal Record Check
      </h3>
      <a href="{{ $backUrl }}" class="btn btn-sm btn-light ml-auto my-1">
        <i class="fas fa-arrow-left mr-1" aria-hidden="true"></i> Back to Applicants
      </a>
    </div>

    <div class="card-body">
      <div class="row">
        <div class="col-lg-7">
          <dl class="row mb-0">
            <dt class="col-sm-4">Tenant</dt>
            <dd class="col-sm-8">{{ $application->tenant?->name ?? '—' }} @if($application->tenant?->tenant_id)<span class="badge badge-dark">{{ $application->tenant->tenant_id }}</span>@endif</dd>
            <dt class="col-sm-4">Application</dt>
            <dd class="col-sm-8">
              <a href="{{ route('landlord.applications.show', $application->id) }}">{{ $application->application_id ?: '#' . $application->id }}</a>
            </dd>
            <dt class="col-sm-4">Property</dt>
            <dd class="col-sm-8">{{ $application->property?->property_title ?? '—' }}</dd>
            <dt class="col-sm-4">Check</dt>
            <dd class="col-sm-8">{{ $check->level_label }}</dd>
            <dt class="col-sm-4">Status</dt>
            <dd class="col-sm-8"><span class="badge badge-{{ $bClass }}" style="font-size: 14px;">{{ $bText }}</span></dd>
            @if($check->isComplete())
              <dt class="col-sm-4">Result</dt>
              <dd class="col-sm-8">
                @if($check->credibled_result === 'Cleared')
                  <span class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>Clear</span> &mdash; no records found.
                @elseif($check->credibled_result === 'Review')
                  <span class="text-danger font-weight-bold"><i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i>Review</span> &mdash; please read the full report.
                @else
                  Completed &mdash; please read the full report.
                @endif
              </dd>
            @endif
            <dt class="col-sm-4">Requested On</dt>
            <dd class="col-sm-8">{{ optional($check->paid_at)->format('d M Y, g:i A') ?? '—' }}</dd>
            @if($check->completed_at)
              <dt class="col-sm-4">Completed On</dt>
              <dd class="col-sm-8">{{ $check->completed_at->format('d M Y, g:i A') }}</dd>
            @endif
            <dt class="col-sm-4">Last Updated</dt>
            <dd class="col-sm-8">{{ optional($check->status_checked_at ?? $check->updated_at)->format('d M Y, g:i A') }}</dd>
          </dl>

          @if($check->isSubmissionFailed())
            <div class="alert alert-warning mt-3 mb-0">
              Your payment was received. Our team is finishing the set-up of this check with our screening partner and will
              contact you within 72 hours.
            </div>
          @elseif(!$check->isComplete())
            <div class="alert alert-info mt-3 mb-0">
              The tenant has been emailed a secure link to give consent and complete the check. The status updates here
              automatically; you can also refresh it now.
            </div>
          @endif

          @if($rows->isNotEmpty())
            <table class="table table-sm table-bordered mt-3 mb-0">
              <thead><tr><th>Component</th><th>Status</th><th>Result</th></tr></thead>
              <tbody>
                @foreach($rows as $r)
                  <tr>
                    <td>{{ $r['name'] }}</td>
                    <td>{{ $r['status'] ?: '—' }}</td>
                    <td>{{ ($r['result'] && $r['result'] !== 'None') ? $r['result'] : '—' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          @endif
        </div>

        <div class="col-lg-5 mt-3 mt-lg-0">
          <div class="d-flex flex-column" style="gap: .5rem;">
            @if($check->isComplete())
              <a href="{{ route('landlord.applications.criminal.pdf', $application->id) }}" class="btn btn-primary">
                <i class="fas fa-file-pdf mr-1" aria-hidden="true"></i> Download Report (PDF)
              </a>
            @endif
            @if($check->credibled_check_uuid)
              <form method="POST" action="{{ route('landlord.applications.criminal.refresh', $application->id) }}" class="m-0">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-block">
                  <i class="fas fa-sync-alt mr-1" aria-hidden="true"></i> Refresh Status
                </button>
              </form>
            @endif
            <a href="{{ route('landlord.criminal.payments.invoice.show', $check->id) }}" class="btn btn-outline-secondary">
              <i class="far fa-file-alt mr-1" aria-hidden="true"></i> View Invoice
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
