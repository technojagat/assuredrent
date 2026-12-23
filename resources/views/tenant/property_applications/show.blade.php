@extends('layouts.admin')
@section('title', 'Your Application')

@section('content')
    <div class="container">

        <div class="card form-card shadow-sm mb-3">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <h4 class="mb-1">
                        Application <span class="badge badge-dark mr-2" style="font-size: 0.9rem;">
                            <i class="fas fa-hashtag"></i>{{ $application->application_id }}</span>
                        <span
                            class="badge
            {{ $application->status === 'Approved'
                ? 'badge-success'
                : ($application->status === 'Rejected'
                    ? 'badge-danger'
                    : ($application->status === 'Pending'
                        ? 'badge-warning'
                        : 'badge-secondary')) }}">
                            {{-- add/update by tanmay das 14-10-26: same wording as the landlord pages --}}
                            {{ $application->landlordStatusLabel() }}
                        </span>
                    </h4>
                    <div class="text-muted small">
                        Submitted: {{ optional($application->submitted_at)->format('d M Y') ?: '—' }}
                    </div>
                </div>

                <a href="{{ route('tenant.properties.index') }}" class="btn btn-sm btn-light ml-auto">
                    <i class="fas fa-arrow-left mr-1"></i> Back to Properties
                </a>
            </div>
        </div>

        @php
            $isRejected = strcasecmp((string) $application->status, 'Rejected') === 0;
            $bothApproved = $application->agreement_id && $application->final_move_on_date;

            // add/update by tanmay das 15-08-26: the province form labels captured when this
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
                $form1Label => $application->orea_410_form,
                $form2Label => $application->orea_400_form,
                'Latest Pay Stub' => $application->pay_slip_1,
                'Second Most Recent Pay Stub' => $application->pay_slip_2,
                'Third Most Recent Pay Stub' => $application->pay_slip_3,
                'Credit Report' => $application->credit_report,
                "Current Month's Bank Statement" => $application->bank_statement_1,
                "Previous Month's Bank Statement" => $application->bank_statement_2,
                'Two Months Ago Bank Statement' => $application->bank_statement_3,
            ];
            // add/update by tanmay das 17-08-26: provinces without a lease_form_2_label never
            // ask for a second form, so don't list it as a missing document (formLabels()
            // keeps it enabled whenever this application actually has one on file)
            if (! $formLabels['form_2_enabled']) {
                unset($files[$form2Label]);
            }

            $providedCount = collect($files)->filter()->count();

            $tab = request()->query('tab', 'documents');
            // add/update by tanmay das 06-10-26: the Communication tab is commented out -- old links land on Documents
            if ($tab === 'communication') {
                $tab = 'documents';
            }

            $agreementFileSend = false;

            if ($application->agreement_file) {
                $agreementFileSend = \Storage::disk('public')->exists(
                    'tenants/' . $application->tenant_id . '/AGREEMENT/' . $application->agreement_file,
                );

                $agreementFileSend = true;
            }
            // add/update by tanmay das 24-10-26: View / Download only when the file is actually on disk
            $agreementFileExists = \App\Support\StoredFile::exists($application->agreement_file);
            $signedFileExists = \App\Support\StoredFile::exists($application->signed_agreement_file);
            // add/update by tanmay das 14-10-26: Agreement / Move-in tabs exist only once the agreement is sent
            if (!$agreementFileSend && in_array($tab, ['agreement', 'movein'], true)) {
                $tab = 'documents';
            }
        @endphp

        @if ($isRejected)
            <div class="alert alert-secondary">
                This application has been <strong>Rejected</strong>.
            </div>
        @endif

        <ul class="nav nav-tabs mb-3" id="appTabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'documents' ? 'active' : '' }}" id="documents-tab" data-toggle="tab"
                    href="#documents" role="tab">
                    <i class="fas fa-folder-open mr-1"></i> Documents
                    @if (!$bothApproved && !$isRejected)
                        <span class="badge badge-light ml-1">{{ $providedCount }}/{{ count($files) }}</span>
                    @endif
                </a>
            </li>

            {{-- add/update by tanmay das 06-10-26: Communication tab commented out (same as the landlord page)
            <li class="nav-item">
                <a class="nav-link {{ $tab === 'communication' ? 'active' : '' }}" id="communication-tab" data-toggle="tab"
                    href="#communication" role="tab">
                    <i class="fas fa-comments mr-1"></i> Communication
                </a>
            </li>
            --}}
            @if ($agreementFileSend == true)
                <li class="nav-item">
                    {{-- add/update by tanmay das 14-10-26: red until the signed agreement is uploaded --}}
                    <a class="nav-link {{ $tab === 'agreement' ? 'active' : '' }} {{ $application->signed_agreement_file ? '' : 'tab-pending' }}" id="agreement-tab" data-toggle="tab"
                        href="#agreement" role="tab">
                        <i class="fas fa-file-signature mr-1"></i> Agreement
                        @unless ($application->signed_agreement_file)<span class="sr-only"> (signed agreement not uploaded yet)</span>@endunless
                    </a>
                </li>
                {{-- add/update by tanmay das 14-10-26: move-in details in their own tab --}}
                <li class="nav-item">
                    {{-- add/update by tanmay das 14-10-26: red until the move-in inspection report is uploaded --}}
                    <a class="nav-link {{ $tab === 'movein' ? 'active' : '' }} {{ $application->inspection_report_file ? '' : 'tab-pending' }}" id="movein-tab" data-toggle="tab"
                        href="#movein" role="tab">
                        <i class="fas fa-truck-moving mr-1"></i> Move-in
                        @unless ($application->inspection_report_file)<span class="sr-only"> (inspection report not uploaded yet)</span>@endunless
                    </a>
                </li>
            @endif
        </ul>

        <div class="tab-content" id="appTabsContent">

            <div class="tab-pane fade {{ $tab === 'documents' ? 'show active' : '' }}" id="documents" role="tabpanel"
                aria-labelledby="documents-tab">
                <div class="card form-card">
                    <div class="card-body">
                        {{-- add/update by tanmay das 07-10-26: 4 columns (label | value | label | value) -- two key/value
                             tables side by side from lg up, stacked on smaller screens --}}
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="table-responsive">
                                    <table class="table table-kv mb-0">
                                        <tbody>
                                            {{-- add/update by tanmay das 18-07-26 --}}
                                            <tr>
                                                <th>Requested Move-in:</th>
                                                <td>{{ $application->requested_move_in_display ?? '—' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Total Occupants:</th>
                                                <td>{{ $application->total_occupants ?? '—' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Adults:</th>
                                                <td>{{ $application->adults ?? '—' }}</td>
                                            </tr>
                                            <tr>
                                                <th>Minors:</th>
                                                <td>{{ $application->minors ?? '—' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="table-responsive">
                                    <table class="table table-kv mb-0">
                                        <tbody>
                                            <tr>
                                                <th>Has Pets:</th>
                                                <td>{{ $application->has_pets ? 'Yes' : 'No' }}</td>
                                            </tr>
                                            @if ($application->has_pets && $application->pet_types)
                                                <tr>
                                                    <th>Pet Details:</th>
                                                    <td>{{ $application->pet_types }}</td>
                                                </tr>
                                            @endif
                                            <tr>
                                                <th>Remarks:</th>
                                                <td>{{ $application->remarks ?: '—' }}</td>
                                            </tr>
                                            {{-- add/update by tanmay das 11-07-26 --}}
                                            <tr>
                                                <th>Bi-Weekly income:</th>
                                                <td>{{ $application->bi_weekly !== null ? '$' . number_format($application->bi_weekly, 2) : '—' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card form-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i> Submitted Documents</h5>
                        {{-- ml-auto: AdminLTE's .card-header::after clearfix is a 3rd flex item, which would centre this --}}
                        <small class="text-muted ml-auto">{{ $providedCount }}/{{ count($files) }} provided</small>
                    </div>
                    <div class="card-body">
                        {{-- add/update by tanmay das 07-10-26: documents as a table (was a grid of tiles), same look as the
                             profile's Documents tab; the green "Provided" badge is gone -- a View button means it's on file --}}
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col" style="width:80px;">Sl. No.</th>
                                        <th scope="col">Document</th>
                                        <th scope="col" style="width:160px;">File</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($files as $label => $path)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $label }}</td>
                                            <td>
                                                @if ($path && \App\Support\StoredFile::exists($path))
                                                    <a href="{{ asset('public/' . $path) }}" target="_blank"
                                                        data-doc-preview="{{ asset('public/' . $path) }}" data-doc-download="{{ asset('public/' . $path) }}" data-doc-title="{{ $label }}">
                                                        <i class="fas fa-eye mr-1" aria-hidden="true"></i>View
                                                    </a>
                                                @elseif ($path)
                                                    <span class="text-muted">File not available</span>
                                                @else
                                                    <span class="text-muted">Not provided</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- add/update by tanmay das 01-08-26: what the tenant checked off on the
                     consent checkboxes at submit time (see partials on the apply form) --}}
                @php
                    $consentAcks = $application->requiredDocumentAcknowledgments->where('context', 'tenant_application_consent');
                @endphp
                @if ($consentAcks->isNotEmpty())
                    <div class="card form-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-user-check mr-2"></i> Consent Provided</h5>
                        </div>
                        <div class="card-body">
                            @foreach ($consentAcks as $ack)
                                <div class="form-group d-flex align-items-start mb-3">
                                    <input type="checkbox" class="mr-3 mt-1" style="width:18px;height:18px;flex-shrink:0;" checked disabled>
                                    <div>
                                        <strong>{{ $ack->label }}</strong>
                                        @if ($ack->description)
                                            <span class="text-muted">&nbsp;{{ $ack->description }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                            <div class="text-muted small">
                                Confirmed {{ optional($consentAcks->first()->acknowledged_at)->format('d M Y, h:i A') }}
                            </div>
                        </div>
                    </div>
                @endif
            </div>
            {{-- add/update by tanmay das 14-10-26: Move-in tab -- meeting, move-in date, inspection report, insurance --}}
            @if ($agreementFileSend == true)
                <div class="tab-pane fade {{ $tab === 'movein' ? 'show active' : '' }}" id="movein" role="tabpanel"
                    aria-labelledby="movein-tab">
                    <div class="card form-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-truck-moving mr-2"></i> Move-in</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-kv mb-0">
                                    <tbody>
                                        @if ($application->in_person_meeting_date)
                                            <tr>
                                                <th>Meeting with Landlord</th>
                                                <td>{{ $application->in_person_meeting_date->format('d M Y') }}</td>
                                            </tr>
                                        @endif
                                        <tr>
                                            <th>Final Move-in</th>
                                            <td>
                                                {{ optional($application->final_move_on_date)->format('d M Y') ?: '—' }}
                                                {{-- add/update by tanmay das 06-10-26: changeable until the agreement number is issued --}}
                                                {{-- add/update by tanmay das 07-10-26: "Change" button commented out at the user's request (the
                                                     #changeMoveInModal markup and the tenant.applications.move-in-date route are left in place)
                                                @if ($application->agreement_file && !$application->agreement_id && !$application->tenant_accepted_at)
                                                    <button type="button" class="btn btn-sm btn-outline-primary ml-2"
                                                        data-toggle="modal" data-target="#changeMoveInModal">
                                                        <i class="fas fa-calendar-alt mr-1"></i> Change
                                                    </button>
                                                @endif
                                                --}}
                                            </td>
                                        </tr>
                                        {{-- add/update by tanmay das 28-10-26: the blank form admin uploaded, to fill in on move-in day --}}
                                        @if (!empty($inspectionFormUrl))
                                            <tr>
                                                <th>Move-in Inspection Form</th>
                                                <td>
                                                    <a href="{{ $inspectionFormUrl }}" target="_blank" rel="noopener"
                                                        class="btn btn-sm btn-outline-info"
                                                        data-doc-preview="{{ $inspectionFormUrl }}"
                                                        data-doc-download="{{ $inspectionFormUrl }}"
                                                        data-doc-title="Move-in Inspection Form"
                                                        aria-label="View the blank move-in inspection form">
                                                        <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                                    </a>
                                                    <a href="{{ $inspectionFormUrl }}" download="{{ $inspectionFormName }}"
                                                        class="btn btn-sm btn-outline-primary ml-1"
                                                        aria-label="Download the blank move-in inspection form">
                                                        <i class="fas fa-download mr-1" aria-hidden="true"></i> Download
                                                    </a>
                                                    <small class="d-block text-muted mt-1">Blank form from AssuredRent. Fill it in with your landlord on move-in day, then upload it below.</small>
                                                </td>
                                            </tr>
                                        @endif
                                        {{-- add/update by tanmay das 06-10-26: filled-in move-in inspection report, viewable by the landlord --}}
                                        <tr>
                                            <th>Move-in Inspection Report</th>
                                            <td>
                                                <div class="d-flex flex-wrap align-items-center">
                                                    @if ($application->inspection_report_file)
                                                        @if (\App\Support\StoredFile::exists($application->inspection_report_file))
                                                        <a href="{{ route('tenant.applications.download-agreement', ['application' => $application, 'type' => 'inspection', 'inline' => 1]) }}"
                                                            data-doc-preview="{{ route('tenant.applications.download-agreement', ['application' => $application, 'type' => 'inspection', 'inline' => 1]) }}"
                                                            data-doc-download="{{ route('tenant.applications.download-agreement', ['application' => $application, 'type' => 'inspection']) }}"
                                                            data-doc-title="Move-in Inspection Report" data-doc-ext="{{ strtolower(pathinfo((string) $application->inspection_report_file, PATHINFO_EXTENSION)) }}"
                                                            target="_blank" rel="noopener" class="btn btn-sm btn-outline-success mr-2 mb-1">
                                                            <i class="fas fa-eye mr-1"></i> View Inspection Report
                                                        </a>
                                                        @else
                                                            <span class="text-muted mr-2 mb-1">— file not available —</span>
                                                        @endif
                                                        @if ($inspectionConsent->isNotEmpty())
                                                            <small class="text-muted d-block w-100 mb-1"><i class="fas fa-check-circle text-success mr-1"></i>You accepted the inspection confirmation on {{ \Carbon\Carbon::parse($inspectionConsent->first()->acknowledged_at)->format('d M Y, g:i A') }}</small>
                                                        @endif
                                                        {{-- add/update by tanmay das 06-10-26: delete own upload --}}
                                                        @if (!$application->agreement_id && !$application->tenant_accepted_at && $application->canUploadInspectionReport())
                                                            <form method="POST" action="{{ route('tenant.applications.delete-upload', [$application, 'inspection']) }}"
                                                                class="d-inline mr-2 mb-1 js-delete-upload" data-label="inspection report">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete the uploaded inspection report">
                                                                    <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Delete
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @else
                                                        <span class="text-muted mr-2 mb-1">— not uploaded —</span>
                                                    @endif
                                                    {{-- add/update by tanmay das 28-10-26: re-upload only within 3 days of the first upload --}}
                                                    @if ($application->agreement_file && $application->canUploadInspectionReport())
                                                        <button type="button" class="btn btn-sm btn-primary mb-1"
                                                            data-toggle="modal" data-target="#uploadInspectionReportModal">
                                                            <i class="fas fa-upload mr-1"></i>
                                                            {{ $application->inspection_report_file ? 'Re-upload Inspection Report' : 'Upload Inspection Report' }}
                                                        </button>
                                                    @endif
                                                    @if ($application->inspection_report_file && $application->inspection_reupload_deadline_display)
                                                        @if ($application->canUploadInspectionReport())
                                                            <small class="d-block w-100 text-muted mt-1"><i class="fas fa-clock mr-1" aria-hidden="true"></i>You can re-upload until {{ $application->inspection_reupload_deadline_display }}.</small>
                                                        @else
                                                            <small class="d-block w-100 text-muted mt-1"><i class="fas fa-lock mr-1" aria-hidden="true"></i>This report is final: re-upload was open for {{ \App\Models\TenantApplication::INSPECTION_REUPLOAD_DAYS }} days after the first upload.</small>
                                                        @endif
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                        {{-- add/update by tanmay das 28-10-26: its own row under the report -- the upload date/time in the
                                             zone it was uploaded from (was an "Uploaded:" line inside the row above) --}}
                                        <tr>
                                            <th>Inspection Report Uploaded Date &amp; Time</th>
                                            <td>
                                                @if ($application->inspection_report_uploaded_display)
                                                    {{ $application->inspection_report_uploaded_display }}
                                                @elseif ($application->inspection_report_file)
                                                    Uploaded
                                                @else
                                                    <span class="text-muted">Not uploaded yet</span>
                                                @endif
                                            </td>
                                        </tr>
                                        {{-- add/update by tanmay das 06-10-26: tenant insurance document uploaded by the landlord --}}
                                        @if ($application->tenant_insurance_file)
                                            <tr>
                                                <th>Tenant Insurance</th>
                                                <td>
                                                    @if (\App\Support\StoredFile::exists($application->tenant_insurance_file))
                                                    <a href="{{ asset('public/' . $application->tenant_insurance_file) }}" target="_blank" rel="noopener"
                                                        data-doc-preview="{{ asset('public/' . $application->tenant_insurance_file) }}"
                                                        data-doc-download="{{ asset('public/' . $application->tenant_insurance_file) }}"
                                                        data-doc-title="Tenant Insurance" class="btn btn-sm btn-outline-info mb-1">
                                                        <i class="fas fa-eye mr-1"></i> View Insurance
                                                    </a>
                                                    @else
                                                        <span class="text-muted">— file not available —</span>
                                                    @endif
                                                    <small class="text-muted d-block">Provided by your landlord</small>
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        {{-- add/update by tanmay das 14-10-26: Move-in checklist + its own Save (needs the inspection report;
                             same save as the Agreement tab, so either tab's Save marks it saved) --}}
                        @php
                            $mvSigned = (bool) $application->signed_agreement_file;
                            $mvReport = (bool) $application->inspection_report_file;
                        @endphp
                        <div class="card-footer agreement-save-bar">
                            <ul class="agreement-checklist list-unstyled mb-0">
                                <li class="{{ $mvReport ? 'is-done' : 'is-optional' }}">
                                    <i class="fas {{ $mvReport ? 'fa-check-circle' : 'fa-clock' }}" aria-hidden="true"></i>
                                    Move-in inspection report {{ $mvReport ? 'uploaded' : 'not uploaded yet (optional until move-in day)' }}
                                </li>
                                <li class="is-done">
                                    <i class="fas fa-check-circle" aria-hidden="true"></i>
                                    Move-in date {{ optional($application->final_move_on_date)->format('d M Y') ?: '—' }}
                                </li>
                            </ul>
                            {{-- add/update by tanmay das 28-10-26: Save button + "Saved / Not saved yet" badge removed -- the
                                 upload itself saves and emails the landlord. The checklist above stays as the status. --}}
                        </div>
                    </div>
                </div>
            @endif
            @if ($agreementFileSend == true)
                <div class="tab-pane fade {{ $tab === 'agreement' ? 'show active' : '' }}" id="agreement" role="tabpanel"
                    aria-labelledby="agreement-tab">
                    <div class="card form-card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-file-signature mr-2"></i> Agreement</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-kv mb-0">
                                    <tbody>
                                        <tr>
                                            <th>Agreement Number</th>
                                            {{-- add/update by tanmay das 06-10-26: issued by the landlord after they review the signed copy --}}
                                            <td>
                                                @if ($application->agreement_id)
                                                    {{ $application->agreement_id }}
                                                @else
                                                    <span class="text-muted">Your landlord will issue it after reviewing your signed copy.</span>
                                                @endif
                                            </td>
                                        </tr>
                                        {{-- add/update by tanmay das 22-12-26: final rent terms set by the landlord with the agreement number (incl. grace period) --}}
                                        @if ($application->agreement_id && $application->final_rent_amount !== null)
                                        <tr>
                                            <th>Rent Terms</th>
                                            <td>{{ \App\Models\TenantApplication::rentTermsText($application->final_rent_amount, $application->rent_due_day) }}</td>
                                        </tr>
                                        @endif
                                        <tr>
                                            <th>Agreement File Received</th>
                                            <td>
                                                @if ($agreementFileExists)
                                                    {{-- add/update by tanmay das 06-10-26: View opens it on the page (no download) --}}
                                                    <div class="d-flex flex-wrap align-items-center">
                                                        <button type="button" class="btn btn-sm btn-outline-info mr-2 mb-1"
                                                            data-doc-preview="{{ route('tenant.applications.download-agreement', ['application' => $application, 'inline' => 1]) }}"
                                                            data-doc-download="{{ route('tenant.applications.download-agreement', ['application' => $application]) }}"
                                                            data-doc-title="Agreement" data-doc-ext="{{ strtolower(pathinfo((string) $application->agreement_file, PATHINFO_EXTENSION)) }}">
                                                            <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                                        </button>
                                                        <a href="{{ route('tenant.applications.download-agreement', $application) }}"
                                                            class="btn btn-sm btn-outline-primary mb-1">
                                                            <i class="fas fa-download mr-1"></i> Download Agreement
                                                        </a>
                                                    </div>
                                                @elseif ($application->agreement_file)
                                                    <span class="text-muted">— file not available —</span>
                                                @else
                                                    <span class="text-muted">— not uploaded —</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Signed Agreement File Sent</th>
                                            <td>
                                                {{-- add/update by tanmay das 29-08-26: the upload button used to live in the
                                                     Communication tab, inside a branch that closes as soon as the agreement is
                                                     generated -- so it was unreachable exactly when the tenant needed it. It
                                                     belongs here, on the row it describes, which renders whenever there is an
                                                     agreement on file. --}}
                                                <div class="d-flex flex-wrap align-items-center">
                                                    @if ($signedFileExists)
                                                        <button type="button" class="btn btn-sm btn-outline-success mr-2 mb-1"
                                                            data-doc-preview="{{ route('tenant.applications.download-agreement', ['application' => $application, 'type' => 'signed', 'inline' => 1]) }}"
                                                            data-doc-download="{{ route('tenant.applications.download-agreement', ['application' => $application, 'type' => 'signed']) }}"
                                                            data-doc-title="Signed Agreement" data-doc-ext="{{ strtolower(pathinfo((string) $application->signed_agreement_file, PATHINFO_EXTENSION)) }}">
                                                            <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                                        </button>
                                                        <a href="{{ route('tenant.applications.download-agreement', $application) }}?type=signed"
                                                            class="btn btn-sm btn-outline-success mr-2 mb-1">
                                                            <i class="fas fa-download mr-1"></i> Download Signed Agreement
                                                        </a>
                                                        {{-- add/update by tanmay das 06-10-26: delete own upload --}}
                                                        {{-- add/update by tanmay das 07-10-26: Delete for the signed agreement commented out at the user's
                                                             request (the inspection report keeps its Delete; Re-upload still replaces the signed copy)
                                                        @if (!$application->agreement_id && !$application->tenant_accepted_at)
                                                            <form method="POST" action="{{ route('tenant.applications.delete-upload', [$application, 'signed']) }}"
                                                                class="d-inline mr-2 mb-1 js-delete-upload" data-label="signed agreement">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Delete the uploaded signed agreement">
                                                                    <i class="fas fa-trash-alt mr-1" aria-hidden="true"></i> Delete
                                                                </button>
                                                            </form>
                                                        @endif
                                                        --}}
                                                    @elseif ($application->signed_agreement_file)
                                                        <span class="text-muted mr-2 mb-1">— file not available —</span>
                                                    @else
                                                        <span class="text-muted mr-2 mb-1">— not uploaded —</span>
                                                    @endif

                                                    {{-- add/update by tanmay das 28-10-26: no upload / re-upload once the agreement number is
                                                         issued -- the landlord approved that copy (also refused server-side) --}}
                                                    @if ($application->agreement_file && !$application->agreement_id)
                                                        <button type="button" class="btn btn-sm btn-primary mb-1"
                                                            data-toggle="modal" data-target="#uploadSignedAgreementModal">
                                                            <i class="fas fa-upload mr-1"></i>
                                                            {{ $application->signed_agreement_file ? 'Re-upload Signed Copy' : 'Upload Signed Copy' }}
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                        {{-- add/update by tanmay das 06-10-26: set by the landlord in the "Finalize Tenant" modal --}}
                                        {{-- add/update by tanmay das 28-10-26: was "Sign & Upload By" (the deadline). Now the
                                             actual upload time, in the zone the tenant uploaded from; before the
                                             upload it shows "Not uploaded yet" with the deadline. --}}
                                        @if ($application->agreement_sign_by || $application->signed_agreement_file)
                                            <tr>
                                                <th>Signed &amp; Uploaded Date &amp; Time</th>
                                                <td>
                                                    @if ($application->signed_agreement_uploaded_display)
                                                        {{ $application->signed_agreement_uploaded_display }}
                                                    @elseif ($application->signed_agreement_file)
                                                        Uploaded
                                                    @else
                                                        <span class="text-muted">Not uploaded yet</span>
                                                        @if ($application->agreement_sign_by)
                                                            &middot; due by {{ $application->agreement_sign_by->format('d M Y') }}
                                                            @if ($application->agreement_sign_by->lt(today()))
                                                                <span class="badge badge-danger ml-1">Overdue</span>
                                                            @endif
                                                        @endif
                                                    @endif
                                                </td>
                                            </tr>
                                        @endif
                                        {{-- add/update by tanmay das 14-10-26: meeting, move-in date, inspection report and insurance moved to the Move-in tab --}}
                                        <tr>
                                            <th>Agreement Date</th>
                                            <td>{{ $application->agreement_date_display ?? '—' }}</td>{{-- add/update by tanmay das 28-10-26: date + time + zone --}}
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        {{-- add/update by tanmay das 22-12-26: rent payment reporting -- consent status and month-by-month records --}}
                        @if (isset($rentConsent) && $rentConsent)
                            <div class="card-body border-top">
                                <h6 class="mb-1"><i class="fas fa-file-invoice-dollar mr-1" aria-hidden="true"></i> Rent Payment Reporting
                                    @php [$rcClass, $rcText] = \App\Models\RentReportingConsent::badgeFor($rentConsent); @endphp
                                    <span class="badge badge-{{ $rcClass }} ml-1">{{ $rcText }}</span>
                                </h6>
                                @if ($rentConsent->isApproved())
                                    <p class="small text-muted mb-2">
                                        Your landlord can report a missed month only between the rent due date and the end of the grace
                                        period. Months not reported by then are recorded as paid.
                                    </p>
                                    @include('rent_reporting._records', ['records' => $rentRecords, 'rrCompact' => true])
                                @elseif ($rentConsent->isPending())
                                    <a href="{{ route('tenant.rent-reporting.consent.show', $rentConsent->token) }}" class="btn btn-sm btn-warning mt-1">Review &amp; Respond</a>
                                @endif
                            </div>
                        @endif
                        {{-- add/update by tanmay das 06-10-26: "Save" -- confirms the uploads are complete and shows
                             what is saved. Each upload already saves on its own; this is the tenant's confirmation. --}}
                        @if ($application->agreement_file)
                            @php
                                $hasSigned = (bool) $application->signed_agreement_file;
                                $hasReport = (bool) $application->inspection_report_file;
                            @endphp
                            <div class="card-footer agreement-save-bar">
                                <ul class="agreement-checklist list-unstyled mb-0">
                                    <li class="{{ $hasSigned ? 'is-done' : 'is-missing' }}">
                                        <i class="fas {{ $hasSigned ? 'fa-check-circle' : 'fa-times-circle' }}" aria-hidden="true"></i>
                                        Signed agreement {{ $hasSigned ? 'uploaded' : 'not uploaded (required)' }}
                                    </li>
                                    {{-- add/update by tanmay das 14-10-26: inspection report + move-in date lines moved to the Move-in tab --}}
                                </ul>
                                {{-- add/update by tanmay das 28-10-26: Save button + "Saved / Not saved yet" badge removed -- the
                                     upload itself saves and emails the landlord. The checklist above stays as the status. --}}
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- add/update by tanmay das 06-10-26: Communication tab disabled. Wrapped in an if(false) guard instead
                 of a Blade comment because the block already contains Blade comments, and those do not nest.
                 Change false to true (and restore the tab link above) to bring it back. --}}
            @if (false)
            <div class="tab-pane fade {{ $tab === 'communication' ? 'show active' : '' }}" id="communication"
                role="tabpanel">

                @php
                    $communications = $application->communications()->oldest()->get();

                    $latestLandlordDate = $communications
                        ->where('sender_role', 'landlord')
                        ->whereNotNull('proposed_move_in')
                        ->last();
                    $tenantAccepted = $communications
                        ->where('sender_role', 'tenant')
                        ->where('remarks', 'I have accepted the proposed move-in date.')
                        ->last();

                    $tenantFinalRequests = $communications
                        ->where('sender_role', 'tenant')
                        ->whereNotNull('proposed_move_in')
                        ->count();
                    $tenantHasUsedFinalRequest = $tenantFinalRequests >= 2;

                    $agreementGenerated = $application->agreement_id && $application->final_move_on_date;
                    $communicationClosed = $application->status === 'Rejected' || $agreementGenerated;
                @endphp

                <div class="card shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-comments mr-2 text-primary"></i> Communication
                        </h5>
                    </div>

                    <div class="card-body chat-body">

                        @foreach ($communications as $msg)
                            <div class="chat-row {{ $msg->sender_role === 'tenant' ? 'chat-right' : 'chat-left' }}">
                                <div class="chat-bubble">

                                    <div class="chat-meta">
                                        <strong>
                                            @if ($msg->sender_role === 'tenant')
                                                You
                                                <!-- {{ auth()->user()->display_name ?? 'You' }}
                                                                        @if (auth()->user()->tenant_id)
                                                ({{ auth()->user()->tenant_id }})
                                                @endif -->
                                            @else
                                                {{ $application->property->landlord->display_name ?? 'Landlord' }}
                                                @if ($application->property->landlord->landlord_id)
                                                    ({{ $application->property->landlord->landlord_id }})
                                                @endif
                                            @endif
                                        </strong>
                                        <span>{{ $msg->created_at->format('d M Y') }}
                                            {{ $msg->created_at->format('h:i A') }}</span>
                                    </div>
                                    @if ($msg->proposed_move_in)
                                        {{-- add/update by tanmay das 29-08-26: dropped text-white --
                                             custom-style.css restyles .badge-info to a light mint
                                             background with navy text, and Bootstrap's .text-white
                                             is !important, so the label rendered white-on-mint --}}
                                        <div class="chat-extra badge badge-info">
                                            Proposed Move-in: {{ $msg->proposed_move_in->format('d M Y') }}
                                        </div>
                                    @endif
                                    <div class="chat-text">{{ $msg->remarks }}</div>

                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="card-footer bg-light">
                        @if (!$communicationClosed)

                            {{-- add/update by tanmay das 18-07-26 --}}
                            @if (!$latestLandlordDate && !$tenantAccepted && !$tenantHasUsedFinalRequest)
                                <div class="alert alert-info">
                                    <p>Waiting for landlord to respond to your application.</p>
                                    <p class="mb-0">Your requested move-in date:
                                        <strong>{{ $application->requested_move_in_display }}</strong>
                                    </p>
                                </div>
                            @endif

                            @if ($latestLandlordDate && !$tenantAccepted && !$tenantHasUsedFinalRequest)
                                <div class="alert alert-warning">
                                    <p>Landlord has proposed a new move-in date:
                                        <strong>{{ optional($latestLandlordDate->proposed_move_in)->format('d M Y') }}</strong>
                                    </p>
                                </div>

                                <div class="mb-3">
                                    <h6>Your Options:</h6>

                                    <div class="mb-3">
                                        <form method="POST"
                                            action="{{ route('tenant.applications.accept-proposed-date', $application) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-block">
                                                <i class="fas fa-check mr-1"></i> Accept Proposed Date
                                            </button>
                                        </form>
                                    </div>

                                    @if (!$tenantHasUsedFinalRequest)
                                        <div>
                                            <button type="button" class="btn btn-outline-primary btn-block"
                                                data-toggle="collapse" data-target="#finalRequestForm">
                                                <i class="fas fa-calendar-alt mr-1"></i> Request Another Move-in Date
                                                (Final)
                                            </button>
                                            <div class="collapse mt-2" id="finalRequestForm">
                                                <div class="card card-body">
                                                    <form method="POST"
                                                        action="{{ route('tenant.applications.submit-final-request', $application) }}">
                                                        @csrf
                                                        <div class="form-group">
                                                            <label>Your Final Move-in Date Request</label>
                                                            <input type="date" name="proposed_move_in"
                                                                class="form-control" min="{{ date('Y-m-d') }}"
                                                                value="{{ date('Y-m-d') }}" required>
                                                            <small class="text-muted">Only current or future dates
                                                                allowed</small>
                                                        </div>
                                                        <div class="form-group">
                                                            <label>Reason/Remarks</label>
                                                            <textarea name="remarks" class="form-control" rows="2" required>Requesting an alternative move-in date.</textarea>
                                                        </div>
                                                        <div class="alert alert-warning">
                                                            <small><i class="fas fa-exclamation-triangle mr-1"></i> This is
                                                                your final request. The landlord can either accept it and
                                                                generate an agreement or reject the application.</small>
                                                        </div>
                                                        <button type="submit" class="btn btn-primary">Submit Final
                                                            Request</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if ($tenantHasUsedFinalRequest && !$agreementGenerated)
                                <div class="alert alert-info">
                                    <p>You have submitted your final move-in date request.</p>
                                    <p class="mb-0">Waiting for landlord to either accept and generate agreement or
                                        reject the application.</p>
                                </div>
                            @endif

                            @if ($tenantAccepted && $agreementFileSend == false)
                                <div class="alert alert-success">
                                    <p>You have accepted the landlord's proposed date.</p>
                                    <p class="mb-0">Waiting for landlord to generate the agreement.</p>
                                </div>
                            @endif

                            @if ($agreementFileSend)
                                <hr>
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="text-muted small">
                                        @if ($application->signed_agreement_file)
                                            <i class="fas fa-check-circle text-success mr-1"></i> Signed agreement
                                            uploaded.
                                        @else
                                            <i class="fas fa-info-circle text-info mr-1"></i> Please upload your signed
                                            agreement copy.
                                        @endif
                                    </span>
                                    {{-- add/update by tanmay das 29-08-26: the upload button used to sit in this
                                         @else -- i.e. it only appeared when there was NO agreement to sign. It now
                                         lives on the Agreement tab's "Signed Agreement File Sent" row. A stray
                                         "<p>holl</p>" debug line went with it. --}}
                                    @if ($agreementFileExists)
                                        <button type="button" class="btn btn-sm btn-outline-info mr-2 mb-1"
                                                            data-doc-preview="{{ route('tenant.applications.download-agreement', ['application' => $application, 'inline' => 1]) }}"
                                                            data-doc-download="{{ route('tenant.applications.download-agreement', ['application' => $application]) }}"
                                                            data-doc-title="Agreement" data-doc-ext="{{ strtolower(pathinfo((string) $application->agreement_file, PATHINFO_EXTENSION)) }}">
                                                            <i class="fas fa-eye mr-1" aria-hidden="true"></i> View
                                                        </button>
                                        <a href="{{ route('tenant.applications.download-agreement', $application) }}"
                                            class="btn btn-sm btn-outline-primary mb-1">
                                            <i class="fas fa-download mr-1"></i> Download Agreement
                                        </a>
                                    @endif
                                </div>
                            @endif
                        @else
                            <div class="alert alert-secondary">
                                Communication closed.
                                @if ($application->status === 'Rejected')
                                    Application was rejected.
                                @elseif($agreementGenerated)
                                    Agreement has been generated.
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @endif {{-- /if(false): Communication tab --}}

        </div>

    </div>
    @include('partials.document-preview') {{-- add/update by tanmay das 06-10-26 --}}
@endsection

{{-- Upload Signed Agreement Modal --}}
@if ($agreementFileSend)
    <div class="modal fade" id="uploadSignedAgreementModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-file-signature mr-2"></i> Upload Signed Agreement</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <form id="uploadSignedAgreementForm" method="POST"
                    action="{{ route('tenant.applications.upload-signed-agreement', $application) }}"
                    enctype="multipart/form-data">
                    @csrf
                    {{-- add/update by tanmay das 28-10-26: the tenant's time zone, so the upload time is shown in it --}}
                    <input type="hidden" name="upload_tz" class="js-browser-tz" value="">
                    <script>
                        try { document.currentScript.previousElementSibling.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
                    </script>
                    <div class="modal-body">
                        @if ($application->signed_agreement_file)
                            <div class="alert alert-info mb-3">
                                <i class="fas fa-info-circle mr-1"></i> A signed copy is already on file. Uploading a
                                new one will replace it.
                            </div>
                        @endif
                        <div class="form-group mb-0">
                            <label class="font-weight-bold">Select Signed Agreement (PDF)</label>
                            <div class="custom-file">
                                <input type="file" class="custom-file-input" id="signedAgreementFile"
                                    name="signed_agreement_file" accept=".pdf" required>
                                <label class="custom-file-label" for="signedAgreementFile">Choose file...</label>
                            </div>
                            <small class="form-text text-muted">Accepted format: PDF. Max size: 5 MB.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload mr-1"></i> Upload
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif

{{-- add/update by tanmay das 06-10-26: change move-in date / upload inspection report (Agreement tab) --}}
@if ($agreementFileSend)
    <div class="modal fade" id="changeMoveInModal" tabindex="-1" role="dialog" aria-labelledby="changeMoveInTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form class="modal-content" method="POST" action="{{ route('tenant.applications.move-in-date', $application) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="changeMoveInTitle"><i class="fas fa-calendar-alt mr-2"></i> Change Move-in Date</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-0">
                        <label for="newMoveInDate">New move-in date <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="newMoveInDate" name="final_move_on_date"
                            value="{{ optional($application->final_move_on_date)->format('Y-m-d') }}" min="{{ now()->format('Y-m-d') }}" required>
                        <small class="form-text text-muted">Your landlord will see the new date on your application.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="uploadInspectionReportModal" tabindex="-1" role="dialog" aria-labelledby="uploadInspectionTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <form class="modal-content" method="POST" action="{{ route('tenant.applications.inspection-report', $application) }}" enctype="multipart/form-data">
                @csrf
                {{-- add/update by tanmay das 28-10-26: the tenant's time zone, so the upload time is saved and shown in it --}}
                <input type="hidden" name="upload_tz" value="">
                <script>try { document.currentScript.previousElementSibling.value = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}</script>
                <div class="modal-header">
                    <h5 class="modal-title" id="uploadInspectionTitle"><i class="fas fa-clipboard-check mr-2"></i> Upload Inspection Report</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    @if ($application->inspection_report_file)
                        <div class="alert alert-info mb-3"><i class="fas fa-info-circle mr-1"></i> A report is already on file. Uploading a new one will replace it.</div>
                    @endif
                    {{-- add/update by tanmay das 14-10-26: file input first, consent checkbox(es) below it --}}
                    <div class="form-group">
                        <label for="inspectionReportFile">Filled-in move-in inspection report <span class="text-danger">*</span></label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="inspectionReportFile" name="inspection_report"
                                accept=".pdf,.jpg,.jpeg,.png" required>
                            <label class="custom-file-label" for="inspectionReportFile">Choose file...</label>
                        </div>
                        <small class="form-text text-muted">PDF or photo (JPG/PNG), up to 10 MB.</small>
                    </div>
                    {{-- add/update by tanmay das 06-10-26: admin-managed consent, every item must be ticked --}}
                    @if ($inspectionAckItems->isNotEmpty())
                        <fieldset class="inspection-consent mb-0">
                            <legend class="sr-only">Confirmation</legend>
                            @foreach ($inspectionAckItems as $item)
                                <div class="custom-control custom-checkbox mb-2">
                                    <input type="checkbox" class="custom-control-input js-inspection-consent" id="inspectionConsent{{ $item->id }}"
                                        name="acknowledged_document_ids[]" value="{{ $item->id }}" required>
                                    <label class="custom-control-label" for="inspectionConsent{{ $item->id }}">
                                        {{ $item->label }}
                                        @if ($item->description)
                                            <small class="d-block text-muted mt-1">{{ $item->description }}</small>
                                        @endif
                                    </label>
                                </div>
                            @endforeach
                        </fieldset>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary js-inspection-upload-btn" {{ $inspectionAckItems->isNotEmpty() ? 'disabled' : '' }}><i class="fas fa-upload mr-1"></i> Upload</button>
                </div>
            </form>
        </div>
    </div>
@endif


@push('styles')
<style>
    /* add/update by tanmay das 06-10-26: Agreement tab "Save" bar */
    .agreement-save-bar { display: flex; flex-direction: column; align-items: flex-start; gap: .75rem; background: #fff; }
    .agreement-checklist li { font-size: .9rem; padding: .1rem 0; }
    .agreement-checklist li i { width: 1.1rem; }
    .agreement-checklist .is-done i { color: #1b8a4c; }
    .agreement-checklist .is-missing { color: #a32b27; }
    .agreement-checklist .is-optional i { color: #9a6700; }
    .agreement-save-action { display: flex; flex-direction: row; align-items: center; flex-wrap: wrap; gap: .5rem; }
    /* add/update by tanmay das 14-10-26: tab with an upload still to do */
    .nav-tabs .nav-link.tab-pending,
    .nav-tabs .nav-link.tab-pending i { color: #c62828 !important; }
    .nav-tabs .nav-link.tab-pending.active { border-color: #c62828 !important; }
</style>
@endpush

@push('scripts')
    <script>
        (function() {
            const hash = window.location.hash.replace('#', '');
            if (hash) {
                const trigger = document.querySelector(`a[data-toggle="tab"][href="#${hash}"]`);
                if (trigger) $(trigger).tab('show');
            }
            $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
                const id = e.target.getAttribute('href');
                if (id) history.replaceState(null, '', id);
            });
        })();
    </script>
    {{-- add/update by tanmay das 14-10-26: an uploaded document (signed copy / inspection report) that hasn't been
         saved blocks leaving the page. Links on the page show an alert and take the tenant to the Save button;
         anything else (refresh, back, closing the tab, logout) gets the browser's own "Leave site?" prompt.
         Only applies while that Save can actually be pressed, so the tenant can never be trapped. --}}
    @php
        $unsavedDoc = null;
        // add/update by tanmay das 28-10-26: no Save step any more (an upload saves itself), so nothing is ever
        // "unsaved" and the guard below never renders. Kept, switched off, in case Save comes back.
        if (false && $application->agreement_file && $application->signed_agreement_file) {
            // add/update by tanmay das 14-10-26: each tab has its own saved state now
            if (!$application->agreement_submitted_at) {
                $unsavedDoc = 'agreement';
            } elseif ($application->inspection_report_file && !$application->movein_submitted_at) {
                $unsavedDoc = 'movein';
            }
        }
    @endphp
    @if ($unsavedDoc)
    <script>
        (function () {
            var targetTab = @json($unsavedDoc);
            var leaving = false;   // set when one of this page's own forms submits (upload / save / delete)

            function goToSave() {
                var tabLink = document.querySelector('a[data-toggle="tab"][href="#' + targetTab + '"]');
                if (tabLink && !tabLink.classList.contains('active')) tabLink.click();
                setTimeout(function () {
                    var btn = document.querySelector('#' + targetTab + ' .agreement-save-bar button[type="submit"]');
                    if (btn) { btn.scrollIntoView({ behavior: 'smooth', block: 'center' }); btn.focus(); }
                }, 250);
            }

            // Links: window capture runs before the global loader's document-level handler, so stopping here
            // also keeps the loader from showing for a navigation that isn't happening.
            window.addEventListener('click', function (e) {
                var a = e.target.closest && e.target.closest('a[href]');
                if (!a || leaving) return;
                if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
                if (a.hasAttribute('download') || a.hasAttribute('data-toggle') || a.hasAttribute('data-doc-preview')) return;
                var target = a.getAttribute('target');
                if (target && target !== '_self') return;
                var href = a.getAttribute('href') || '';
                if (href === '' || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) return;
                var dest;
                try { dest = new URL(a.href, location.href); } catch (err) { return; }
                if (dest.origin === location.origin && dest.pathname === location.pathname && dest.search === location.search) return;

                e.preventDefault();
                e.stopImmediatePropagation();
                Swal.fire({
                    icon: 'warning',
                    title: 'Please save first',
                    text: 'You have uploaded a document that is not saved yet. Press Save before leaving this page.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#1C2E4A',
                    allowOutsideClick: false
                }).then(goToSave);
            }, true);

            // This page's own forms reload this page -- they must not trigger the prompt.
            var origSubmit = HTMLFormElement.prototype.submit;
            HTMLFormElement.prototype.submit = function () {
                if (this.closest('.content-wrapper, .modal')) leaving = true;
                return origSubmit.apply(this, arguments);
            };
            window.addEventListener('submit', function (e) {
                if (!e.defaultPrevented && e.target.closest('.content-wrapper, .modal')) leaving = true;
            });

            window.addEventListener('beforeunload', function (e) {
                if (leaving) return;
                e.preventDefault();
                e.returnValue = '';
                // if the tenant chooses to stay, clear the loader the layout showed for this navigation
                setTimeout(function () {
                    var l = document.getElementById('app-loader');
                    if (l) l.classList.add('is-hidden');
                }, 600);
                return '';
            });
        })();
    </script>
    @endif
    <script>
        // add/update by tanmay das 06-10-26: "Save" confirmation popup
        @if (session('agreement_saved'))
            $(function () {
                var items = @json(session('agreement_saved'));
                var list = document.createElement('ul');
                list.style.textAlign = 'left';
                items.forEach(function (t) { var li = document.createElement('li'); li.textContent = t; list.appendChild(li); });
                if (window.Swal) {
                    Swal.fire({ icon: 'success', title: 'Saved!', html: '<p class="mb-2">Your agreement details are saved and your landlord can see them.</p>' + list.outerHTML, confirmButtonText: 'OK' });
                } else {
                    alert('Saved! ' + items.join(' | '));
                }
            });
        @endif

        // add/update by tanmay das 06-10-26: Upload stays disabled until every inspection consent box is ticked
        $(document).on('change', '.js-inspection-consent', function () {
            var all = $('.js-inspection-consent').length === $('.js-inspection-consent:checked').length;
            $('.js-inspection-upload-btn').prop('disabled', !all);
        });

        // add/update by tanmay das 06-10-26: confirm before deleting an upload
        $(document).on('submit', '.js-delete-upload', function (e) {
            var form = this;
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();
            var label = form.dataset.label || 'file';
            var go = function () { form.dataset.confirmed = '1'; $(form).find('button').prop('disabled', true); form.submit(); };
            if (window.Swal) {
                Swal.fire({ icon: 'warning', title: 'Delete the ' + label + '?', text: 'The file will be removed. You can upload a new one afterwards.',
                    showCancelButton: true, confirmButtonText: 'Yes, delete', cancelButtonText: 'Cancel', confirmButtonColor: '#dc3545', reverseButtons: true })
                    .then(function (r) { if (r.isConfirmed) go(); });
            } else if (confirm('Delete the ' + label + '?')) { go(); }
        });

        $('#signedAgreementFile, #inspectionReportFile').on('change', function() {
            var name = this.files.length ? this.files[0].name : 'Choose file...';
            $(this).next('.custom-file-label').text(name);
        });
    </script>
@endpush
