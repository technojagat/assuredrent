@extends('layouts.admin')
@section('title','Tenant Application (Admin)')

@section('content')
<div class="container">

  <div class="card form-card shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
      <div>
        <h4 class="mb-1">
          Application <span class="badge badge-dark mr-2">
            <i class="fas fa-hashtag"></i> {{ $application->application_id }}</span>
          <span class="badge
            {{ $application->status === 'Approved' ? 'badge-success'
              : ($application->status === 'Rejected' ? 'badge-danger'
              : 'badge-warning') }}">
            {{ ucfirst($application->status) }}
          </span>
        </h4>
        <div class="text-muted small">
          <strong>Property:</strong> <span class="property-name">{{ optional($application->property)->property_title ?? '—' }}</span> ·
          <strong>Tenant:</strong> {{ optional($application->tenant)->name ?? '—' }}
        </div>
      </div>

      {{-- Admin back --}}
      <div class="ml-auto">
        {{-- add/update by tanmay das 19-10-26: back to the All Applications list (with its filters) when that is where the
             admin came from; otherwise the property's own application list, as before --}}
        {{-- add/update by tanmay das 19-10-26: exact path match (a prefix match also caught this page itself), and the
             applicants cards page ("View Details") is a place to go back to as well --}}
        @php
          $__prev = url()->previous();
          $__prevPath = rtrim((string) parse_url($__prev, PHP_URL_PATH), '/');
          $__pathOf = fn ($url) => rtrim((string) parse_url($url, PHP_URL_PATH), '/');
          if ($__prevPath === $__pathOf(route('admin.properties.applicants', $application->property_id))) {
              [$__backUrl, $__backLabel] = [$__prev, 'Back to Applicants'];
          } elseif ($__prevPath === $__pathOf(route('admin.applications.all'))) {
              [$__backUrl, $__backLabel] = [$__prev, 'Back to Property Applications'];
          } else {
              [$__backUrl, $__backLabel] = [route('admin.properties.applicants', $application->property_id), 'Back to Applicants'];
          }
        @endphp
        <a href="{{ $__backUrl }}" class="btn btn-sm btn-light">
          <i class="fas fa-arrow-left mr-1"></i> {{ $__backLabel }}
        </a>
      </div>
    </div>
  </div>

  @php
    // Recompute here in case view used standalone
    $isRejected = isset($isRejected) ? $isRejected : (strtolower((string)$application->status) === 'rejected');
    $bothApproved = isset($bothApproved) ? $bothApproved :
        ($application->agreement_id && $application->final_move_on_date && $application->tenant_accepted_at);

    // add/update by tanmay das 17-08-26: the province form labels captured when this
    // application was submitted (falls back to the property's province for older
    // applications). Slot mapping matches the apply form: form_1 -> orea_410_form.
    $formLabels = $application->formLabels();
    $form1Label = $formLabels['form_1'];
    $form2Label = $formLabels['form_2'];
    // $files is keyed by label -- keep the two distinct so neither document is lost
    if ($form1Label === $form2Label) {
        $form1Label .= ' (1)';
        $form2Label .= ' (2)';
    }

    $files = [
      'ID Proof 1' => $application->id_proof_1,
      'ID Proof 2' => $application->id_proof_2,
      $form1Label  => $application->orea_410_form,
      $form2Label  => $application->orea_400_form,
      'Pay Slip 1' => $application->pay_slip_1,
      'Pay Slip 2' => $application->pay_slip_2,
      'Pay Slip 3' => $application->pay_slip_3,
      'Credit Report' => $application->credit_report,
      'Bank Statement 1' => $application->bank_statement_1,
      'Bank Statement 2' => $application->bank_statement_2,
      'Bank Statement 3' => $application->bank_statement_3,
    ];
    // add/update by tanmay das 17-08-26: provinces without a lease_form_2_label never ask for a
    // second form, so don't list it as a missing document (formLabels() keeps it enabled
    // whenever this application actually has one on file)
    if (! $formLabels['form_2_enabled']) {
        unset($files[$form2Label]);
    }

    $provided = collect($files)->filter()->count();

    // add/update by tanmay das 19-10-26: same tabs as the landlord's application page -- Application Info, Tenant
    // Profile (?sub= picks its sub-tab), Agreement, Move-in Checklist. Communication stays off, as on the landlord page.
    $tab = in_array(request('tab'), ['documents', 'tenant-profile', 'agreement', 'prerequisites'], true) ? request('tab') : 'documents';
    $tpSub = in_array(request('sub'), ['personal', 'previous-landlord', 'screening', 'references', 'documents', 'credit', 'complaints', 'background', 'income'], true)
        ? request('sub') : 'personal';
  @endphp

  {{-- Tabs (Admin read-only; keep same sections) --}}
  <ul class="nav nav-tabs mb-3" id="adminAppTabs" role="tablist">
    <!-- <li class="nav-item">
      <a class="nav-link {{ in_array($tab, ['', 'overview']) ? 'active' : '' }}" data-toggle="tab" href="#overview" role="tab">
        <i class="fas fa-info-circle mr-1"></i> Overview
      </a>
    </li> -->

    <li class="nav-item">
      <a class="nav-link {{ $tab==='documents' ? 'active' : '' }}" data-toggle="tab" href="#documents" role="tab">
        <i class="fas fa-info-circle mr-1"></i> Application Info {{-- add/update by tanmay das 19-10-26: was "Documents", like the landlord page --}}
        <!-- <span class="badge badge-light ml-1">{{ $provided }}/{{ count($files) }}</span> -->
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link {{ $tab==='tenant-profile' ? 'active' : '' }}" data-toggle="tab" href="#tenant-profile" role="tab">
        <i class="fas fa-user mr-1"></i> Tenant Profile
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link {{ $tab==='agreement' ? 'active' : '' }}" data-toggle="tab" href="#agreement" role="tab">
        <i class="fas fa-file-signature mr-1"></i> Agreement
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link {{ $tab==='prerequisites' ? 'active' : '' }}" data-toggle="tab" href="#prerequisites" role="tab">
        <i class="fas fa-clipboard-check mr-1"></i> Move-in Checklist
      </a>
    </li>
    {{-- add/update by tanmay das 19-10-26: Communication tab stays commented out, as on the landlord's page --}}
  </ul>

  <div class="tab-content" id="adminAppTabsContent">

    {{-- OVERVIEW (read-only) --}}
<!--     <div class="tab-pane fade {{ in_array($tab, ['', 'overview']) ? 'show active' : '' }}" id="overview" role="tabpanel">
      <div class="row">
        <div class="col-md-6 mb-3">
          <div class="card h-100">
            <div class="card-header d-flex align-items-center">
              <i class="fas fa-file-signature mr-2"></i> Agreement Details
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-kv mb-0">
                  <tbody>
                    <tr><th>Agreement #</th><td>{{ $application->agreement_id ?? '— not generated —' }}</td></tr>
                    <tr><th>Final Move-in</th><td>{{ optional($application->final_move_on_date)->format('d M Y') ?? '—' }}</td></tr>
                    <tr><th>Agreement Date</th><td>{{ $application->agreement_date_display ?? '—' }}</td></tr>{{-- add/update by tanmay das 28-10-26 --}}
                    <tr><th>Landlord Verified</th><td>{{ optional($application->landlord_verified_at)->format('d M Y') ?? '—' }}</td></tr>
                    <tr>
                      <th>Tenant Accepted</th>
                      <td>
                        @if($application->tenant_accepted_at)
                          <span class="badge badge-success">Yes ({{ \Carbon\Carbon::parse($application->tenant_accepted_at)->format('d M Y') }})</span>
                        @else
                          <span class="badge badge-warning">Pending</span>
                        @endif
                      </td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div class="my-3 small text-muted">
                <strong>Requested Move-in:</strong> {{ optional($application->requested_move_in)->format('d M Y') ?? '—' }}<br>
                <strong>Remarks:</strong> {{ $application->remarks ?: '—' }}
              </div>

              {{-- No admin action buttons here --}}
            </div>
          </div>
        </div>

        <div class="col-md-6 mb-3">
          <div class="card h-100">
            <div class="card-header d-flex align-items-center">
              <i class="fas fa-envelope-open-text mr-2"></i> Status
            </div>
            <div class="card-body">
              @if($isRejected)
                <div class="alert alert-secondary mb-0">
                  This application has been <strong>Rejected</strong>.
                </div>
              @elseif($bothApproved)
                <div class="alert alert-info mb-0">
                  Tenant accepted on {{ optional($application->tenant_accepted_at)->format('d M Y') }}.
                </div>
              @else
                <div class="alert alert-light border mb-0">
                  Awaiting finalization between landlord and tenant.
                </div>
              @endif
            </div>
          </div>
        </div>
      </div>
    </div> -->

    {{-- APPLICATION INFO (was "Documents")
         add/update by tanmay das 19-10-26: laid out like the landlord's "Application Info" tab on
         landlord/applications/{id} -- Application Details as a 4-column grid and Submitted Documents as a table with an
         in-page View -- plus the admin-only cards: Required Documents Acknowledged and Consent Acknowledged, and the
         Lease Agreement Consent row. This pane used to close right after its first card, so the acknowledgement and
         document cards rendered outside it and showed under every tab; it is now one properly nested pane. --}}
    <div class="tab-pane fade {{ $tab==='documents' ? 'show active' : '' }}" id="documents" role="tabpanel">
      @php
        $appDetails = [
          'Requested Move-in' => optional($application->requested_move_in)->format('d M Y') ?? '—',
          'Bi-Weekly Income'  => $application->bi_weekly !== null ? '$' . number_format($application->bi_weekly, 2) : '—',
          'Total Occupants'   => $application->total_occupants ?? '—',
          'Adults'            => $application->adults ?? '—',
          'Minors'            => $application->minors ?? '—',
          'Has Pets'          => $application->has_pets ? 'Yes' : 'No',
        ];
        if ($application->has_pets && $application->pet_types) {
          $appDetails['Pet Details'] = $application->pet_types;
        }
        $appDetails['Remarks'] = $application->remarks ?: '—';

        // same document names as the landlord's page, plus the two ID proofs (admin sees them; the landlord doesn't)
        $files = [
          'ID Proof 1'                      => $application->id_proof_1,
          'ID Proof 2'                      => $application->id_proof_2,
          $form1Label                       => $application->orea_410_form,
          $form2Label                       => $application->orea_400_form,
          'Latest Pay Stub'                 => $application->pay_slip_1,
          'Second Most Recent Pay Stub'     => $application->pay_slip_2,
          'Third Most Recent Pay Stub'      => $application->pay_slip_3,
          'Credit Report'                   => $application->credit_report,
          "Current Month's Bank Statement"  => $application->bank_statement_1,
          "Previous Month's Bank Statement" => $application->bank_statement_2,
          'Two Months Ago Bank Statement'   => $application->bank_statement_3,
        ];
        if (! $formLabels['form_2_enabled']) {
          unset($files[$form2Label]);
        }
        $provided = collect($files)->filter()->count();

        // audit snapshot of what the tenant ticked when applying (copied labels, filtered by the stored context)
        $docAcks = $application->requiredDocumentAcknowledgments->where('context', 'tenant_application');
        $consentAcks = $application->requiredDocumentAcknowledgments->where('context', 'tenant_application_consent');
      @endphp

      <div class="card form-card">
        <div class="card-header">
          <h5 class="mb-0"><i class="fas fa-clipboard-list mr-2"></i> Application Details</h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-bordered app-details-grid mb-0">
              <tbody>
                @foreach (array_chunk($appDetails, 2, true) as $pair)
                  <tr>
                    @foreach ($pair as $label => $value)
                      <th scope="row">{{ $label }}</th>
                      <td>{{ $value }}</td>
                    @endforeach
                    @if (count($pair) === 1)
                      <th scope="row"></th>
                      <td></td>
                    @endif
                  </tr>
                @endforeach
                @if ($application->property?->agreement_file_path)
                  <tr>
                    <th scope="row">Lease Agreement Consent</th>
                    <td colspan="3">
                      @if ($application->lease_agreement_consent)
                        <span class="badge badge-success">Confirmed</span>
                        <span class="text-muted small ml-1">{{ optional($application->lease_agreement_consented_at)->format('d M Y, h:i A') }}</span>
                      @else
                        <span class="badge badge-secondary">Not confirmed</span>
                      @endif
                    </td>
                  </tr>
                @endif
                {{-- add/update by tanmay das 22-10-26: the two acknowledgement cards are now rows here; the info button
                     opens the ticked points in a popup (same info-pulse-btn as landlord Create Property) --}}
                @if ($docAcks->isNotEmpty())
                  <tr>
                    <th scope="row">Required Documents Acknowledged</th>
                    <td colspan="3">
                      <div class="ack-row">
                        <span class="badge badge-success">{{ $docAcks->count() }} {{ \Illuminate\Support\Str::plural('point', $docAcks->count()) }} accepted</span>
                        <span class="text-muted small">{{ optional($docAcks->first()->acknowledged_at)->format('d M Y, h:i A') }}</span>
                        <button type="button" class="info-pulse-btn" data-toggle="modal" data-target="#docAcksModal"
                                title="View Required Documents Acknowledged" aria-label="View the required documents the tenant acknowledged">
                          <i class="fas fa-info"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                @endif
                @if ($consentAcks->isNotEmpty())
                  <tr>
                    <th scope="row">Consent Acknowledged</th>
                    <td colspan="3">
                      <div class="ack-row">
                        <span class="badge badge-success">{{ $consentAcks->count() }} {{ \Illuminate\Support\Str::plural('point', $consentAcks->count()) }} accepted</span>
                        <span class="text-muted small">{{ optional($consentAcks->first()->acknowledged_at)->format('d M Y, h:i A') }}</span>
                        <button type="button" class="info-pulse-btn" data-toggle="modal" data-target="#consentAcksModal"
                                title="View Consent Acknowledged" aria-label="View the consent points the tenant acknowledged">
                          <i class="fas fa-info"></i>
                        </button>
                      </div>
                    </td>
                  </tr>
                @endif
              </tbody>
            </table>
          </div>
        </div>
      </div>

      @if ($docAcks->isNotEmpty())
        <div class="modal fade" id="docAcksModal" tabindex="-1" role="dialog" aria-labelledby="docAcksModalTitle" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="docAcksModalTitle"><i class="fas fa-clipboard-check mr-2"></i> Required Documents Acknowledged</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
              </div>
              <div class="modal-body">
                <ol class="ack-modal-list">
                  @foreach ($docAcks as $ack)
                    <li><i class="fas fa-check-circle text-success mr-1"></i> {{ $ack->label }}</li>
                  @endforeach
                </ol>
                <div class="text-muted small">Acknowledged {{ optional($docAcks->first()->acknowledged_at)->format('d M Y, h:i A') }}</div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
              </div>
            </div>
          </div>
        </div>
      @endif

      @if ($consentAcks->isNotEmpty())
        <div class="modal fade" id="consentAcksModal" tabindex="-1" role="dialog" aria-labelledby="consentAcksModalTitle" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="consentAcksModalTitle"><i class="fas fa-user-check mr-2"></i> Consent Acknowledged</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
              </div>
              <div class="modal-body">
                <ol class="ack-modal-list">
                  @foreach ($consentAcks as $ack)
                    <li>
                      <i class="fas fa-check-circle text-success mr-1"></i> <strong>{{ $ack->label }}</strong>
                      @if ($ack->description)<div class="text-muted small mt-1">{{ $ack->description }}</div>@endif
                    </li>
                  @endforeach
                </ol>
                <div class="text-muted small">Acknowledged {{ optional($consentAcks->first()->acknowledged_at)->format('d M Y, h:i A') }}</div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
              </div>
            </div>
          </div>
        </div>
      @endif

      {{-- add/update by tanmay das 22-10-26: replaced by the two table rows + popups above
      @if ($docAcks->isNotEmpty())
        <div class="card form-card">
          <div class="card-header d-flex align-items-center">
            <h5 class="mb-0"><i class="fas fa-clipboard-check mr-2"></i> Required Documents Acknowledged</h5>
          </div>
          <div class="card-body">
            <ul class="list-unstyled mb-1">
              @foreach ($docAcks as $ack)
                <li><i class="fas fa-check-circle text-success mr-1"></i> {{ $ack->label }}</li>
              @endforeach
            </ul>
            <div class="text-muted small">Acknowledged {{ optional($docAcks->first()->acknowledged_at)->format('d M Y, h:i A') }}</div>
          </div>
        </div>
      @endif

      @if ($consentAcks->isNotEmpty())
        <div class="card form-card">
          <div class="card-header d-flex align-items-center">
            <h5 class="mb-0"><i class="fas fa-user-check mr-2"></i> Consent Acknowledged</h5>
          </div>
          <div class="card-body">
            <ul class="list-unstyled mb-1">
              @foreach ($consentAcks as $ack)
                <li class="mb-1">
                  <i class="fas fa-check-circle text-success mr-1"></i> <strong>{{ $ack->label }}</strong>
                  @if ($ack->description)<span class="text-muted">&nbsp;{{ $ack->description }}</span>@endif
                </li>
              @endforeach
            </ul>
            <div class="text-muted small">Acknowledged {{ optional($consentAcks->first()->acknowledged_at)->format('d M Y, h:i A') }}</div>
          </div>
        </div>
      @endif
      --}}

      <div class="card form-card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i> Submitted Documents</h5>
          <span class="badge {{ $provided === count($files) ? 'badge-success' : 'badge-light' }}">{{ $provided }}/{{ count($files) }} provided</span>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th style="width: 80px;">Sl. No.</th>
                  <th>Document</th>
                  <th class="text-center" style="width: 140px;">File</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($files as $label => $path)
                  <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $label }}</td>
                    <td class="text-center">
                      @if ($path && \App\Support\StoredFile::exists($path))
                        <a href="{{ asset('public/' . $path) }}" target="_blank" rel="noopener"
                           data-doc-preview="{{ asset('public/' . $path) }}" data-doc-download="{{ asset('public/' . $path) }}"
                           data-doc-title="{{ $label }}" class="btn btn-sm btn-outline-info" aria-label="View {{ $label }}">
                          <i class="fas fa-eye mr-1"></i> View
                        </a>
                      @elseif ($path)
                        <span class="text-muted small">File not available</span>
                      @else
                        <span class="text-muted small">Not provided</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>{{-- /#documents --}}

    {{-- TENANT PROFILE: add/update by tanmay das 19-10-26 (see the partial) --}}
    <div class="tab-pane fade {{ $tab==='tenant-profile' ? 'show active' : '' }}" id="tenant-profile" role="tabpanel">
      @include('admin.applications.partials.tenant-profile-pane')
    </div>

    {{-- AGREEMENT
         add/update by tanmay das 19-10-26: the same rows as the landlord's Agreement tab (landlord/applications/{id}),
         read-only: agreement number, the agreement sent, the tenant's signed copy and move-in inspection report (each
         with View in the page's document viewer + Download), final move-in, agreement date, landlord verified. No
         "Generate Agreement ID" / resend -- those are landlord actions. The old "Tenant Accepted" row and its notes were
         dropped: they belong to an earlier agreement flow and always read "Pending" under the current one. --}}
    @php
      $agrDocs = [
        'agreement'  => [$application->agreement_file, 'Agreement'],
        'signed'     => [$application->signed_agreement_file, 'Signed Agreement'],
        'inspection' => [$application->inspection_report_file, 'Move-in Inspection Report'],
      ];
    @endphp
    <div class="tab-pane fade {{ $tab==='agreement' ? 'show active' : '' }}" id="agreement" role="tabpanel">
      <div class="card form-card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="fas fa-file-contract mr-2"></i> Agreement</h5>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-kv mb-0">
              <tbody>
                <tr>
                  <th>Agreement Number</th>
                  <td>{!! $application->agreement_id ? e($application->agreement_id) : '<span class="text-muted">— not generated —</span>' !!}</td>
                </tr>
                @foreach (['agreement' => 'Agreement File Send', 'signed' => 'Signed Agreement File Received', 'inspection' => 'Move-in Inspection Report'] as $type => $rowLabel)
                  @php [$docPath, $docTitle] = $agrDocs[$type]; @endphp
                  <tr>
                    <th>{{ $rowLabel }}</th>
                    <td>
                      @if (\App\Support\StoredFile::exists($docPath))
                        <div class="d-flex flex-wrap align-items-center">
                          <button type="button" class="btn btn-sm {{ $type === 'agreement' ? 'btn-outline-info' : 'btn-outline-success' }} mr-2 mb-1"
                                  data-doc-preview="{{ route('admin.applications.document', [$application, 'type' => $type]) }}"
                                  data-doc-download="{{ route('admin.applications.document', [$application, 'type' => $type, 'download' => 1]) }}"
                                  data-doc-title="{{ $docTitle }}"
                                  data-doc-ext="{{ strtolower(pathinfo((string) $docPath, PATHINFO_EXTENSION)) }}">
                            <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                          </button>
                          <a href="{{ route('admin.applications.document', [$application, 'type' => $type, 'download' => 1]) }}"
                             class="btn btn-sm {{ $type === 'agreement' ? 'btn-outline-primary' : 'btn-outline-success' }} mb-1">
                            <i class="fas fa-download mr-1" aria-hidden="true"></i> Download {{ $docTitle }}
                          </a>
                        </div>
                        @if ($type === 'agreement' && $application->agreement_original_name)
                          <small class="text-muted d-block mt-1"><i class="fas fa-file-pdf mr-1" aria-hidden="true"></i>{{ $application->agreement_original_name }}</small>
                        @endif
                      @elseif ($docPath)
                        <span class="text-muted">— file not available —</span>
                      @else
                        <span class="text-muted">— not uploaded —</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
                <tr><th>Final Move-in</th><td>{{ optional($application->final_move_on_date)->format('d M Y') ?? '—' }}</td></tr>
                <tr><th>Agreement Date</th><td>{{ $application->agreement_date_display ?? '—' }}</td></tr>{{-- add/update by tanmay das 28-10-26 --}}
                <tr><th>Landlord Verified</th><td>{{ optional($application->landlord_verified_at)->format('d M Y') ?? '—' }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    {{-- MOVE-IN CHECKLIST
         add/update by tanmay das 19-10-26: the landlord's Move-in Checklist tab, read-only for admin -- the same four items
         and progress bar, with View in the page's document viewer, but no upload / replace / remove / generate.
         "Provided by: You" reads "Landlord" here. --}}
    @php
      $ckSigned  = (bool) $application->signed_agreement_file;
      $ckNumber  = (bool) $application->agreement_id;
      $ckInspect = (bool) $application->inspection_report_file;
      $ckInsure  = (bool) $application->tenant_insurance_file;
      $ckDone    = (int) $ckSigned + (int) $ckNumber + (int) $ckInspect + (int) $ckInsure;
      $ckExt     = fn ($p) => strtolower(pathinfo((string) $p, PATHINFO_EXTENSION));
    @endphp
    <div class="tab-pane fade {{ $tab==='prerequisites' ? 'show active' : '' }}" id="prerequisites" role="tabpanel">
      <div class="card h-100 movein-checklist">
        <div class="card-header d-flex align-items-center flex-wrap">
          <h5 class="mb-0"><i class="fas fa-clipboard-check mr-2" aria-hidden="true"></i> Move-in Checklist</h5>
          <span class="ml-auto movein-progress-text">{{ $ckDone }} of 4 complete</span>
        </div>
        <div class="card-body">
          <div class="progress mb-3" style="height: 8px;" role="progressbar" aria-label="Move-in checklist progress"
               aria-valuenow="{{ $ckDone }}" aria-valuemin="0" aria-valuemax="4">
            <div class="progress-bar" style="width: {{ $ckDone * 25 }}%; background: #1b8a4c;"></div>
          </div>
          <div class="table-responsive">
            <table class="table mb-0 movein-table">
              <thead>
                <tr><th scope="col">Item</th><th scope="col">Provided by</th><th scope="col">Status</th><th scope="col" class="text-right">Action</th></tr>
              </thead>
              <tbody>
                <tr>
                  <td><strong>Signed Agreement</strong></td>
                  <td>Tenant</td>
                  <td>
                    @if ($ckSigned)
                      <span class="badge badge-success"><i class="fas fa-check mr-1" aria-hidden="true"></i>Uploaded</span>
                    @elseif ($application->agreement_file)
                      <span class="badge badge-warning">Awaiting tenant</span>
                      @if ($application->agreement_sign_by)<small class="d-block mt-1">due {{ $application->agreement_sign_by->format('d M Y') }}</small>@endif
                    @else
                      <span class="badge badge-light">Agreement not sent yet</span>
                    @endif
                  </td>
                  <td class="text-right">
                    @if ($ckSigned)
                      @if (\App\Support\StoredFile::exists($application->signed_agreement_file))
                      <button type="button" class="btn btn-sm btn-outline-info"
                              data-doc-preview="{{ route('admin.applications.document', [$application, 'type' => 'signed']) }}"
                              data-doc-download="{{ route('admin.applications.document', [$application, 'type' => 'signed', 'download' => 1]) }}"
                              data-doc-title="Signed Agreement" data-doc-ext="{{ $ckExt($application->signed_agreement_file) }}">
                        <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                      </button>
                      @else
                        <span class="text-muted small">File not available</span>
                      @endif
                    @else
                      <span class="text-muted">—</span>
                    @endif
                  </td>
                </tr>
                <tr>
                  <td><strong>Agreement Number</strong></td>
                  <td>Landlord</td>
                  <td>
                    @if ($ckNumber)
                      <span class="badge badge-success"><i class="fas fa-check mr-1" aria-hidden="true"></i>Issued</span>
                      <small class="d-block mt-1">{{ $application->agreement_id }}</small>
                    @elseif ($ckSigned)
                      <span class="badge badge-info">Ready to generate</span>
                    @else
                      <span class="badge badge-light">After the signed copy</span>
                    @endif
                  </td>
                  <td class="text-right"><span class="text-muted">—</span></td>
                </tr>
                <tr>
                  <td><strong>Move-in Inspection Report</strong></td>
                  <td>Tenant</td>
                  <td>
                    @if ($ckInspect)
                      <span class="badge badge-success"><i class="fas fa-check mr-1" aria-hidden="true"></i>Uploaded</span>
                      @php $ckConsent = $application->latestInspectionConsent(); @endphp
                      @if ($ckConsent->isNotEmpty())
                        <small class="d-block mt-1" title="{{ $ckConsent->pluck('label')->implode(' | ') }}">
                          <i class="fas fa-check-circle text-success mr-1" aria-hidden="true"></i>Tenant accepted the inspection confirmation on
                          {{ \Carbon\Carbon::parse($ckConsent->first()->acknowledged_at)->format('d M Y, g:i A') }}
                        </small>
                      @endif
                    @else
                      <span class="badge badge-light">Not uploaded yet</span>
                    @endif
                  </td>
                  <td class="text-right">
                    @if ($ckInspect)
                      @if (\App\Support\StoredFile::exists($application->inspection_report_file))
                      <button type="button" class="btn btn-sm btn-outline-info"
                              data-doc-preview="{{ route('admin.applications.document', [$application, 'type' => 'inspection']) }}"
                              data-doc-download="{{ route('admin.applications.document', [$application, 'type' => 'inspection', 'download' => 1]) }}"
                              data-doc-title="Move-in Inspection Report" data-doc-ext="{{ $ckExt($application->inspection_report_file) }}">
                        <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                      </button>
                      @else
                        <span class="text-muted small">File not available</span>
                      @endif
                    @else
                      <span class="text-muted">—</span>
                    @endif
                  </td>
                </tr>
                <tr class="movein-row-you">
                  <td><strong>Tenant Insurance</strong></td>
                  <td>Landlord</td>
                  <td>
                    @if ($ckInsure)
                      <span class="badge badge-success"><i class="fas fa-check mr-1" aria-hidden="true"></i>Uploaded</span>
                    @else
                      <span class="badge badge-warning">Not uploaded yet</span>
                    @endif
                  </td>
                  <td class="text-right">
                    @if ($ckInsure)
                      @if (\App\Support\StoredFile::exists($application->tenant_insurance_file))
                      <button type="button" class="btn btn-sm btn-outline-info"
                              data-doc-preview="{{ asset('public/' . $application->tenant_insurance_file) }}"
                              data-doc-download="{{ asset('public/' . $application->tenant_insurance_file) }}"
                              data-doc-title="Tenant Insurance">
                        <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                      </button>
                      @else
                        <span class="text-muted small">File not available</span>
                      @endif
                    @else
                      <span class="text-muted">—</span>
                    @endif
                  </td>
                </tr>
                @if ($application->legal_agreement_file)
                  <tr class="movein-row-legacy">
                    <td><strong>Legal Agreement</strong> <small class="d-block">uploaded earlier</small></td>
                    <td>Landlord</td>
                    <td><span class="badge badge-success">Uploaded</span></td>
                    <td class="text-right">
                      @if (\App\Support\StoredFile::exists($application->legal_agreement_file))
                      <button type="button" class="btn btn-sm btn-outline-info"
                              data-doc-preview="{{ asset('public/' . $application->legal_agreement_file) }}"
                              data-doc-download="{{ asset('public/' . $application->legal_agreement_file) }}"
                              data-doc-title="Legal Agreement">
                        <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                      </button>
                      @else
                        <span class="text-muted small">File not available</span>
                      @endif
                    </td>
                  </tr>
                @endif
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    {{-- add/update by tanmay das 19-10-26: Communication and the old Prerequisites panes disabled (the Move-in Checklist above replaces Prerequisites).
         @if (false) rather than a Blade comment because these panes already contain Blade comments. --}}
    @if (false)
    {{-- COMMUNICATION (read-only timeline) --}}
    <div class="tab-pane fade {{ $tab==='communication' ? 'show active' : '' }}" id="communication" role="tabpanel">
      <div class="card form-card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="fas fa-comments mr-2"></i> Communication Log</h5>
          <small class="text-muted">Tenant sent: {{ $tenantSent }} · Landlord sent: {{ $landlordSent }}</small>
        </div>
        <div class="card-body">
          <div class="timeline">
            @forelse($application->communications as $msg)
              <div class="timeline-item">
                <div class="timeline-dot {{ $msg->sender_role === 'landlord' ? 'bg-success' : 'bg-primary' }}"></div>
                <div class="timeline-content">
                  <div class="d-flex justify-content-between align-items-center">
                    <div class="font-weight-bold text-capitalize">{{ $msg->sender_role }}</div>
                    <div class="small text-muted">{{ optional($msg->created_at)->format('d M Y') }}</div>
                  </div>
                  <div class="mt-1">{{ $msg->remarks }}</div>
                  @if($msg->final_move_on_date || $msg->agreement_date || $msg->proposed_move_in)
                    <ul class="mb-0 small mt-2 text-muted">
                      @if($msg->final_move_on_date)
                        <li><strong>Final Move-in:</strong> {{ \Carbon\Carbon::parse($msg->final_move_on_date)->format('d M Y') }}</li>
                      @endif
                      @if($msg->agreement_date)
                        <li><strong>Agreement Date:</strong> {{ \Carbon\Carbon::parse($msg->agreement_date)->format('d M Y') }}</li>
                      @endif
                      @if($msg->proposed_move_in)
                        <li><strong>Requested Different Move-in:</strong> {{ \Carbon\Carbon::parse($msg->proposed_move_in)->format('d M Y') }}</li>
                      @endif
                    </ul>
                  @endif
                </div>
              </div>
            @empty
              <div class="text-muted">No messages yet.</div>
            @endforelse
          </div>
          {{-- No composer in Admin read-only view --}}
        </div>
      </div>
    </div>

    {{-- PREREQUISITES (read-only) --}}
    <div class="tab-pane fade {{ $tab==='prerequisites' ? 'show active' : '' }}" id="prerequisites" role="tabpanel">
      <div class="card h-100">
        <div class="card-header d-flex align-items-center">
          <i class="fas fa-clipboard-check mr-2"></i> Prerequisites (before move-in)
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-kv mb-0">
              <tbody>
                <tr>
                  <th>Legal Agreement</th>
                  <td>
                    @if($application->legal_agreement_file)
                      <a href="{{ asset('public/'.$application->legal_agreement_file) }}" target="_blank">View</a>
                    @else
                      <span class="text-muted">Not uploaded</span>
                    @endif
                  </td>
                </tr>
                <tr>
                  <th>Tenant Insurance</th>
                  <td>
                    @if($application->tenant_insurance_file)
                      <a href="{{ asset('public/'.$application->tenant_insurance_file) }}" target="_blank">View</a>
                    @else
                      <span class="text-muted">Not uploaded</span>
                    @endif
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          {{-- No upload form in Admin read-only --}}
        </div>
      </div>
    </div>

    @endif {{-- /disabled Communication / Agreement / Prerequisites panes --}}
  </div>

</div>

{{-- add/update by tanmay das 19-10-26: Application Details grid (same rules as landlord/applications/show) and the
     in-page document viewer used by the Submitted Documents "View" buttons --}}
@push('styles')
<style>
  .app-details-grid { table-layout: fixed; }
  /* add/update by tanmay das 22-10-26: acknowledgement rows + their popups */
  .ack-row { display: flex; align-items: center; flex-wrap: wrap; gap: .5rem; }
  .ack-row .info-pulse-btn { margin-left: .25rem; }
  .ack-modal-list { padding-left: 1.25rem; margin-bottom: .75rem; }
  .ack-modal-list li { padding: .45rem 0; border-bottom: 1px dashed #e2e8f0; }
  .ack-modal-list li:last-child { border-bottom: 0; }
  .movein-checklist .movein-progress-text { font-size: 14px; font-weight: 600; color: #1C2E4A; }
  .movein-table th { font-size: 14px; color: #475569; font-weight: 700; border-top: 0; white-space: nowrap; }
  .movein-table td { font-size: 14px; color: #1C2E4A; vertical-align: middle; }
  .movein-table small { font-size: 13px; color: #475569; }
  .movein-table .badge { font-size: 13px; font-weight: 600; padding: .3em .6em; }
  .movein-table .badge-success { background: #e3f6ec; color: #14532d; }
  .movein-table .badge-warning { background: #fff4d6; color: #6b4a00; }
  .movein-table .badge-info { background: #e3f0fb; color: #0b4a7a; }
  .movein-table .badge-light { background: #eef1f5; color: #334155; }
  .movein-table .movein-row-you td { background: #fbfdff; }
  .movein-table .movein-row-legacy td { background: #fafafa; }
  .app-details-grid th, .app-details-grid td { padding: .7rem .9rem; vertical-align: middle; word-break: break-word; }
  .app-details-grid th { width: 20%; background: #f7f9fc; color: #475569; font-weight: 600; }
  .app-details-grid td { width: 30%; color: #0f172a; font-weight: 500; }
  @media (max-width: 767.98px) {
    .app-details-grid, .app-details-grid tbody, .app-details-grid tr { display: block; width: 100%; min-width: 0; }
    .app-details-grid tr { display: flex; flex-wrap: wrap; }
    .app-details-grid th, .app-details-grid td { width: 50%; }
    .app-details-grid th:empty, .app-details-grid td:empty { display: none; }
    .app-details-grid td[colspan] { width: 50%; }
  }
</style>
@endpush
@include('partials.document-preview')
{{-- add/update by tanmay das 24-10-26: details popup per complaint in Tenant Profile > Complaints --}}
@include('partials.tenant-profile.complaint-modals', ['tenantComplaints' => $tenantComplaints])

@push('scripts')
<script>
  (function() {
    const hash = window.location.hash.replace('#','');
    if (hash) {
      const trigger = document.querySelector(`a[data-toggle="tab"][href="#${hash}"]`);
      if (trigger) $(trigger).tab('show');
    }
    $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
      const id = e.target.getAttribute('href');
      if (id) history.replaceState(null, '', id);
    });
  })();
</script>
@endpush
@endsection
