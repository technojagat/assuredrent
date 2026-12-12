@extends('layouts.admin')
@section('title','Required Documents')

{{-- add/update by tanmay das 01-08-26 --}}
@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-clipboard-check mr-2"></i> Required Documents</h4>
  </div>

  <div class="card-body">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

    {{-- add/update by tanmay das 17-08-26: leasing-form uploads post back to this page, so its
         validation errors need somewhere to surface. --}}
    @if($errors->any())
      <div class="alert alert-danger">
        <ul class="mb-0 pl-3">
          @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
      </div>
    @endif

    <p class="text-muted mb-3">
      These checklists appear as a "Required Documents" popup to landlords before they create a property,
      and to tenants before they apply to one. Each item must be checked off before the form can be submitted.
    </p>

    {{-- add/update by tanmay das 03-08-26: two-level nav -- outer tabs group by role
         (Tenant / Landlord), inner list-group menu picks which checklist within that role.
         Same tab-pane targets/ids as before, just re-nested, so the sortable/delete JS below
         (selector-based, not tab-structure-dependent) keeps working unchanged. --}}
    <ul class="nav nav-tabs" id="reqDocsRoleTabs" role="tablist">
      <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#role-tenant" role="tab">Tenant</a></li>
      <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#role-landlord" role="tab">Landlord</a></li>
      {{-- add/update by tanmay das 17-08-26 --}}
      <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#role-lease-forms" role="tab">Leasing Forms</a></li>
      {{-- add/update by tanmay das 06-10-26 --}}
      <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#role-inspection-form" role="tab">Move-in Inspection Form</a></li>
    </ul>

    <div class="tab-content pt-3">
      {{-- ================= TENANT ================= --}}
      <div class="tab-pane fade show active" id="role-tenant" role="tabpanel">
        <div class="row">
          <div class="col-md-3 mb-3 mb-md-0">
            <div class="list-group" id="tenantSubTabs" role="tablist">
              <a class="list-group-item list-group-item-action active" data-toggle="list" href="#tab-tenant" role="tab">
                <i class="fas fa-list-check mr-2"></i> Application Checklist
              </a>
              <a class="list-group-item list-group-item-action" data-toggle="list" href="#tab-tenant-consent" role="tab">
                <i class="fas fa-file-signature mr-2"></i> Application Consent
              </a>
              <a class="list-group-item list-group-item-action" data-toggle="list" href="#tab-tenant-kyc" role="tab">
                <i class="fas fa-id-card mr-2"></i> KYC Verification Acknowledgement
              </a>
              {{-- add/update by tanmay das 06-10-26 --}}
              <a class="list-group-item list-group-item-action" data-toggle="list" href="#tab-tenant-inspection" role="tab">
                <i class="fas fa-clipboard-check mr-2"></i> Inspection Report Consent
              </a>
            </div>
          </div>

          <div class="col-md-9">
            <div class="tab-content">
              {{-- Tenant checklist --}}
              <div class="tab-pane fade show active" id="tab-tenant" role="tabpanel">
                <div class="d-flex justify-content-end mb-2">
                  <a href="{{ route('admin.required-documents.create', ['context' => 'tenant_application']) }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Add Item
                  </a>
                </div>

                <p class="text-muted small mb-2">Drag <i class="fas fa-grip-vertical"></i> to reorder (top appears first).</p>

                <ul id="sortable-tenant_application" class="list-group required-doc-sortable">
                  @forelse($tenantDocs as $doc)
                    @include('admin.required_documents._item', ['doc' => $doc])
                  @empty
                    <li class="list-group-item text-muted text-center">No checklist items yet.</li>
                  @endforelse
                </ul>
              </div>

              {{-- Tenant consent (inline checkboxes on the apply form, not the popup modal) --}}
              <div class="tab-pane fade" id="tab-tenant-consent" role="tabpanel">
                <p class="text-muted small mb-2">
                  Shown as inline checkboxes on the tenant apply form (e.g. "Consent for credit/background checks") —
                  not in the Required Documents popup. Each must be checked to submit an application.
                </p>
                <div class="d-flex justify-content-end mb-2">
                  <a href="{{ route('admin.required-documents.create', ['context' => 'tenant_application_consent']) }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Add Item
                  </a>
                </div>

                <p class="text-muted small mb-2">Drag <i class="fas fa-grip-vertical"></i> to reorder (top appears first).</p>

                <ul id="sortable-tenant_application_consent" class="list-group required-doc-sortable">
                  @forelse($tenantConsents as $doc)
                    @include('admin.required_documents._item', ['doc' => $doc])
                  @empty
                    <li class="list-group-item text-muted text-center">No consent items yet.</li>
                  @endforelse
                </ul>
              </div>

              {{-- Tenant KYC acknowledgement (modal shown before the tenant starts/retries Didit KYC verification) --}}
              <div class="tab-pane fade" id="tab-tenant-kyc" role="tabpanel">
                <p class="text-muted small mb-2">
                  Shown as a non-dismissible "Accept Terms &amp; Conditions" popup before a tenant starts (or retries
                  after rejection) Didit identity verification. The tenant must check every item and click Accept
                  before verification begins &mdash; enforced both in the popup and server-side. The acceptance is
                  recorded once per tenant profile.
                </p>
                <div class="d-flex justify-content-end mb-2">
                  <a href="{{ route('admin.required-documents.create', ['context' => 'tenant_kyc_verification']) }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Add Item
                  </a>
                </div>

                <p class="text-muted small mb-2">Drag <i class="fas fa-grip-vertical"></i> to reorder (top appears first).</p>

                <ul id="sortable-tenant_kyc_verification" class="list-group required-doc-sortable">
                  @forelse($kycDocs as $doc)
                    @include('admin.required_documents._item', ['doc' => $doc])
                  @empty
                    <li class="list-group-item text-muted text-center">No acknowledgement items yet.</li>
                  @endforelse
                </ul>
              </div>

              {{-- add/update by tanmay das 06-10-26: consent the tenant ticks before uploading the move-in inspection report --}}
              <div class="tab-pane fade" id="tab-tenant-inspection" role="tabpanel">
                <p class="text-muted small mb-2">
                  Shown as checkboxes in the tenant's "Upload Inspection Report" popup (Agreement tab of their application).
                  The tenant must tick every active item before the upload is accepted &mdash; enforced in the popup and
                  server-side. The exact wording accepted is saved against the application with each upload, so later edits
                  here don't change what a tenant already agreed to.
                </p>
                <div class="d-flex justify-content-end mb-2">
                  <a href="{{ route('admin.required-documents.create', ['context' => 'tenant_inspection_report']) }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Add Item
                  </a>
                </div>

                <p class="text-muted small mb-2">Drag <i class="fas fa-grip-vertical"></i> to reorder (top appears first).</p>

                <ul id="sortable-tenant_inspection_report" class="list-group required-doc-sortable">
                  @forelse($inspectionConsentDocs as $doc)
                    @include('admin.required_documents._item', ['doc' => $doc])
                  @empty
                    <li class="list-group-item text-muted text-center">No consent items yet &mdash; tenants can upload without ticking anything.</li>
                  @endforelse
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- ================= LANDLORD ================= --}}
      <div class="tab-pane fade" id="role-landlord" role="tabpanel">
        <div class="row">
          <div class="col-md-3 mb-3 mb-md-0">
            <div class="list-group" id="landlordSubTabs" role="tablist">
              <a class="list-group-item list-group-item-action active" data-toggle="list" href="#tab-landlord" role="tab">
                <i class="fas fa-home mr-2"></i> Property Checklist
              </a>
              <a class="list-group-item list-group-item-action" data-toggle="list" href="#tab-bg-check" role="tab">
                <i class="fas fa-shield-alt mr-2"></i> Background Check Acknowledgement
              </a>
              <a class="list-group-item list-group-item-action" data-toggle="list" href="#tab-iv-check" role="tab">
                <i class="fas fa-file-invoice-dollar mr-2"></i> Income Verification Acknowledgement
              </a>
              {{-- add/update by tanmay das 11-12-26 --}}
              <a class="list-group-item list-group-item-action" data-toggle="list" href="#tab-crc-check" role="tab">
                <i class="fas fa-fingerprint mr-2"></i> Criminal Record Check Acknowledgement
              </a>
              {{-- add/update by tanmay das 29-09-26 --}}
              <a class="list-group-item list-group-item-action" data-toggle="list" href="#tab-contact-request" role="tab">
                <i class="fas fa-address-card mr-2"></i> Contact Info Request Consent
              </a>
              {{-- add/update by tanmay das 30-11-26 --}}
              <a class="list-group-item list-group-item-action" data-toggle="list" href="#tab-landlord-kyc" role="tab">
                <i class="fas fa-id-card mr-2"></i> KYC Verification Acknowledgement
              </a>
            </div>
          </div>

          <div class="col-md-9">
            <div class="tab-content">
              {{-- Landlord checklist --}}
              <div class="tab-pane fade show active" id="tab-landlord" role="tabpanel">
                <div class="d-flex justify-content-end mb-2">
                  <a href="{{ route('admin.required-documents.create', ['context' => 'landlord_property']) }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Add Item
                  </a>
                </div>

                <p class="text-muted small mb-2">Drag <i class="fas fa-grip-vertical"></i> to reorder (top appears first).</p>

                <ul id="sortable-landlord_property" class="list-group required-doc-sortable">
                  @forelse($landlordDocs as $doc)
                    @include('admin.required_documents._item', ['doc' => $doc])
                  @empty
                    <li class="list-group-item text-muted text-center">No checklist items yet.</li>
                  @endforelse
                </ul>
              </div>

              {{-- Landlord background-check acknowledgement (modal shown before the landlord can open the tenant background-check flow for an application) --}}
              <div class="tab-pane fade" id="tab-bg-check" role="tabpanel">
                <p class="text-muted small mb-2">
                  Shown as a non-dismissible "Accept Terms &amp; Conditions" popup the first time a landlord opens the
                  tenant background-check flow for an application. The landlord must check every item and click Accept
                  before they can proceed &mdash; enforced both in the popup and server-side. The acceptance is recorded
                  once per application.
                </p>
                <div class="d-flex justify-content-end mb-2">
                  <a href="{{ route('admin.required-documents.create', ['context' => 'landlord_background_check']) }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Add Item
                  </a>
                </div>

                <p class="text-muted small mb-2">Drag <i class="fas fa-grip-vertical"></i> to reorder (top appears first).</p>

                <ul id="sortable-landlord_background_check" class="list-group required-doc-sortable">
                  @forelse($backgroundCheckDocs as $doc)
                    @include('admin.required_documents._item', ['doc' => $doc])
                  @empty
                    <li class="list-group-item text-muted text-center">No acknowledgement items yet.</li>
                  @endforelse
                </ul>
              </div>

              {{-- Landlord income-verification acknowledgement (modal shown on the dashboard before the landlord can request tenant income verification for an application) --}}
              <div class="tab-pane fade" id="tab-iv-check" role="tabpanel">
                <p class="text-muted small mb-2">
                  Shown as a non-dismissible "Accept Terms &amp; Conditions" popup the first time a landlord requests tenant
                  income verification for an application (dashboard only, while no verification is pending/in progress). The
                  landlord must check every item and click Accept before the request goes out &mdash; enforced both in the
                  popup and server-side. The acceptance is recorded once per application.
                </p>
                <div class="d-flex justify-content-end mb-2">
                  <a href="{{ route('admin.required-documents.create', ['context' => 'landlord_income_verification']) }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Add Item
                  </a>
                </div>

                <p class="text-muted small mb-2">Drag <i class="fas fa-grip-vertical"></i> to reorder (top appears first).</p>

                <ul id="sortable-landlord_income_verification" class="list-group required-doc-sortable">
                  @forelse($incomeVerificationDocs as $doc)
                    @include('admin.required_documents._item', ['doc' => $doc])
                  @empty
                    <li class="list-group-item text-muted text-center">No acknowledgement items yet.</li>
                  @endforelse
                </ul>
              </div>

              {{-- add/update by tanmay das 11-12-26: consent shown before a landlord pays for a Canadian Criminal Record Check --}}
              <div class="tab-pane fade" id="tab-crc-check" role="tabpanel">
                <p class="text-muted small mb-2">
                  Shown as an "Accept Terms &amp; Conditions" popup when a landlord clicks the
                  <strong>Canadian Criminal Record Check</strong> button on a tenant card (Applicants page), before the
                  check level and payment step. The landlord must check every item and click Accept &mdash; enforced both
                  in the popup and server-side. The acceptance is recorded once per application.
                </p>
                <div class="d-flex justify-content-end mb-2">
                  <a href="{{ route('admin.required-documents.create', ['context' => 'landlord_criminal_record_check']) }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Add Item
                  </a>
                </div>

                <p class="text-muted small mb-2">Drag <i class="fas fa-grip-vertical"></i> to reorder (top appears first).</p>

                <ul id="sortable-landlord_criminal_record_check" class="list-group required-doc-sortable">
                  @forelse($criminalCheckDocs as $doc)
                    @include('admin.required_documents._item', ['doc' => $doc])
                  @empty
                    <li class="list-group-item text-muted text-center">No acknowledgement items yet.</li>
                  @endforelse
                </ul>
              </div>

              {{-- add/update by tanmay das 29-09-26: consent shown when the landlord clicks "Request for Contact info"
                   on the applicants page. Accepting emails the landlord (with these points) and the tenant. --}}
              <div class="tab-pane fade" id="tab-contact-request" role="tabpanel">
                <p class="text-muted small mb-2">
                  Shown as an "Accept Terms &amp; Conditions" popup when a landlord clicks <strong>Request for Contact info</strong>
                  on a tenant card (Applicants page). The landlord must check every item and click Accept &mdash; enforced both
                  in the popup and server-side. On acceptance the landlord gets a confirmation email listing these points, and
                  the tenant is emailed the application number, property name and landlord name. Sent once per application.
                </p>
                <div class="d-flex justify-content-end mb-2">
                  <a href="{{ route('admin.required-documents.create', ['context' => 'landlord_contact_request']) }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Add Item
                  </a>
                </div>

                <p class="text-muted small mb-2">Drag <i class="fas fa-grip-vertical"></i> to reorder (top appears first).</p>

                <ul id="sortable-landlord_contact_request" class="list-group required-doc-sortable">
                  @forelse($contactRequestDocs as $doc)
                    @include('admin.required_documents._item', ['doc' => $doc])
                  @empty
                    <li class="list-group-item text-muted text-center">No consent items yet.</li>
                  @endforelse
                </ul>
              </div>

              {{-- add/update by tanmay das 30-11-26: Landlord KYC acknowledgement --}}
              <div class="tab-pane fade" id="tab-landlord-kyc" role="tabpanel">
                <p class="text-muted small mb-2">
                  Shown as an "Accept Terms &amp; Conditions" popup before a landlord starts (or retries after rejection)
                  Didit identity verification. The landlord must check every item and click Accept before verification begins
                  &mdash; enforced both in the popup and server-side.
                </p>
                <div class="d-flex justify-content-end mb-2">
                  <a href="{{ route('admin.required-documents.create', ['context' => 'landlord_kyc_verification']) }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus-circle mr-1"></i> Add Item
                  </a>
                </div>

                <p class="text-muted small mb-2">Drag <i class="fas fa-grip-vertical"></i> to reorder (top appears first).</p>

                <ul id="sortable-landlord_kyc_verification" class="list-group required-doc-sortable">
                  @forelse($landlordKycDocs as $doc)
                    @include('admin.required_documents._item', ['doc' => $doc])
                  @empty
                    <li class="list-group-item text-muted text-center">No acknowledgement items yet.</li>
                  @endforelse
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- ================= MOVE-IN INSPECTION FORM ================= --}}
      {{-- add/update by tanmay das 06-10-26: own tab (was a block on Leasing Forms) --}}
      <div class="tab-pane fade" id="role-inspection-form" role="tabpanel">
        {{-- add/update by tanmay das 06-10-26: ONE generic move-in inspection form (not per province).
             Attached to the email the tenant gets when a landlord finalizes them on the applicants page. --}}
        @php
          $inspectionPath = \App\Support\Settings::get('MOVE_IN_INSPECTION_FILE');
          $inspectionUrl  = \App\Models\Province::leaseFormUrl($inspectionPath);
          $inspectionOnDisk = \App\Models\Province::leaseFormExists($inspectionPath);
        @endphp
        @php $inspectionErrors = $errors->getBag('inspection'); @endphp
        @if($inspectionErrors->any())
          <div class="alert alert-danger py-2" role="alert">
            <ul class="mb-0 pl-3">
              @foreach($inspectionErrors->all() as $message)<li>{{ $message }}</li>@endforeach
            </ul>
          </div>
        @endif
        <p class="text-muted small mb-3">
          One form for every province. It is <strong>attached to the email a tenant receives when a landlord finalizes them</strong>,
          together with the landlord&rsquo;s agreement. PDF only, up to 10&nbsp;MB; uploading replaces the current file.
        </p>
        <div class="table-responsive">
          <table class="table table-bordered align-middle mb-0">
            <thead>
              <tr>
                <th style="min-width:240px;">Current File</th>
                <th style="width:300px; min-width:260px;">Upload / Replace</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>
                  @if($inspectionUrl)
                    @if($inspectionOnDisk)
                    <a href="{{ $inspectionUrl }}" target="_blank" rel="noopener" title="Open in a new tab">
                      <i class="fas fa-file-pdf mr-1"></i> {{ basename($inspectionPath) }}
                    </a>
                    @else
                      <span class="text-muted"><i class="fas fa-file-pdf mr-1"></i> {{ basename($inspectionPath) }}</span>
                    @endif
                    @if($inspectionOnDisk)
                      <button type="button" class="btn btn-link btn-sm text-danger p-0 ml-2 delete-lease-form"
                              data-url="{{ route('admin.lease-forms.inspection.destroy') }}"
                              data-label="move-in inspection"
                              title="Remove the move-in inspection form"
                              aria-label="Remove the move-in inspection form">
                        <i class="fas fa-trash-alt"></i>
                      </button>
                    @else
                      <span class="badge badge-warning ml-2" title="The saved path does not point at a file on the server">File missing on server</span>
                    @endif
                  @else
                    <span class="text-muted">Not uploaded &mdash; tenants will get the agreement only.</span>
                  @endif
                </td>
                <td>
                  <form action="{{ route('admin.lease-forms.inspection.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="input-group input-group-sm">
                      <div class="custom-file">
                        <input type="file" name="file" class="custom-file-input lease-form-input"
                               id="moveInInspectionFile" accept=".pdf" required>
                        <label class="custom-file-label" for="moveInInspectionFile">Choose file…</label>
                      </div>
                      <div class="input-group-append">
                        <button type="submit" class="btn btn-primary" title="Upload the move-in inspection form">
                          <i class="fas fa-upload"></i>
                        </button>
                      </div>
                    </div>
                  </form>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

      </div>

      {{-- ================= LEASING FORMS ================= --}}
      {{-- add/update by tanmay das 17-08-26: the blank tenancy-lease form templates per province,
           TWO slots each -- one per form, matching lease_form_1_label / lease_form_2_label. Files
           are stored in public/leasing_forms and the paths are saved on provinces.lease_form_1_file
           / lease_form_2_file. A property is matched to its province by the free-text
           properties.property_state, so the province NAME below is what the matching keys off. --}}
      <div class="tab-pane fade" id="role-lease-forms" role="tabpanel">
        <p class="text-muted small mb-3">
          The blank tenancy-lease forms for each province or territory &mdash; one file per form slot,
          PDF only, up to 10&nbsp;MB. Uploading replaces the file currently in that slot and deletes
          the old one. The labels are editable here too &mdash; <strong>each one saves as soon as you
          leave the box</strong>, there's no separate save step. Note that
          <strong>leaving Form&nbsp;2's label empty means the province doesn't collect a second form</strong>:
          the tenant apply page then hides that upload and stops requiring it, so filling it in or
          clearing it changes what tenants are asked for. Applications already submitted keep the
          wording they were shown.
        </p>


        <div class="table-responsive">
          <table class="table table-striped table-hover align-middle">
            <thead>
              <tr>
                <th style="width:60px;">Sl. No.</th>
                <th style="min-width:230px;">Province / Territory</th>
                <th style="width:60px;">Code</th>
                {{-- min-widths so the columns keep their shape when .table-responsive scrolls on mobile --}}
                <th style="min-width:250px;">Form &amp; Label</th>
                <th style="min-width:240px;">Current File</th>
                <th style="width:300px; min-width:260px;">Upload / Replace</th>
              </tr>
            </thead>
            <tbody>
              @forelse($provinces as $i => $province)
                @foreach([1, 2] as $slot)
                  @php
                    $storedPath = $province->{'lease_form_'.$slot.'_file'};
                    $fileUrl = \App\Models\Province::leaseFormUrl($storedPath);
                    $fileOnDisk = \App\Models\Province::leaseFormExists($storedPath);
                  @endphp
                  <tr>
                    @if($slot === 1)
                      {{-- rowspan so the province is named once and its two slots sit under it.
                           Each label input saves itself over AJAX when it changes -- no form
                           element is involved, which also sidesteps the fact that one <form>
                           can't wrap two rowspan-paired rows. --}}
                      <td rowspan="2">{{ $i + 1 }}</td>
                      <td rowspan="2">
                        <div class="mb-2">{{ $province->name }}</div>
                        <label class="text-muted small mb-1" for="cardLabel{{ $province->id }}">Card heading</label>
                        <input type="text" class="form-control form-control-sm lease-label-field"
                               id="cardLabel{{ $province->id }}"
                               data-url="{{ route('admin.lease-forms.labels', $province) }}"
                               data-label-field="lease_form_card_label"
                               data-province="{{ $province->name }}"
                               data-original="{{ $province->lease_form_card_label }}"
                               maxlength="191"
                               value="{{ $province->lease_form_card_label }}"
                               placeholder="Tenancy Forms">
                      </td>
                      <td rowspan="2"><span class="badge badge-dark">{{ $province->code }}</span></td>
                    @endif
                    <td>
                      <label class="text-muted small mb-1" for="formLabel{{ $province->id }}_{{ $slot }}">Form {{ $slot }}</label>
                      <input type="text" class="form-control form-control-sm lease-label-field"
                             id="formLabel{{ $province->id }}_{{ $slot }}"
                             data-url="{{ route('admin.lease-forms.labels', $province) }}"
                             data-label-field="lease_form_{{ $slot }}_label"
                             data-province="{{ $province->name }}"
                             data-original="{{ $province->{'lease_form_'.$slot.'_label'} }}"
                             @if($slot === 2) data-gate="1" @endif
                             maxlength="191"
                             value="{{ $province->{'lease_form_'.$slot.'_label'} }}"
                             placeholder="{{ $slot === 1 ? 'Agreement to Lease' : 'Leave empty — not collected' }}">
                      @if($slot === 2)
                        <small class="form-text text-muted">Empty = tenants aren't asked for a second form.</small>
                      @endif
                    </td>
                    <td>
                      @if($fileUrl)
                        @if($fileOnDisk)
                        <a href="{{ $fileUrl }}" target="_blank" rel="noopener" title="Open in a new tab">
                          <i class="fas fa-file-pdf mr-1"></i> {{ basename($storedPath) }}
                        </a>
                        @else
                          <span class="text-muted"><i class="fas fa-file-pdf mr-1"></i> {{ basename($storedPath) }}</span>
                        @endif
                        @if($fileOnDisk)
                          <button type="button" class="btn btn-link btn-sm text-danger p-0 ml-2 delete-lease-form"
                                  data-url="{{ route('admin.lease-forms.destroy', [$province, $slot]) }}"
                                  data-label="{{ $province->name }} form {{ $slot }}"
                                  title="Remove this leasing form"
                                  aria-label="Remove the {{ $province->name }} form {{ $slot }} leasing form">
                            <i class="fas fa-trash-alt"></i>
                          </button>
                        @else
                          <span class="badge badge-warning ml-2" title="The saved path does not point at a file on the server">
                            File missing on server
                          </span>
                        @endif
                      @else
                        <span class="text-muted">Not uploaded</span>
                      @endif
                    </td>
                    <td>
                      <form action="{{ route('admin.lease-forms.update', [$province, $slot]) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="input-group input-group-sm">
                          <div class="custom-file">
                            <input type="file" name="file" class="custom-file-input lease-form-input"
                                   id="leaseForm{{ $province->id }}_{{ $slot }}" accept=".pdf" required>
                            <label class="custom-file-label" for="leaseForm{{ $province->id }}_{{ $slot }}">Choose file…</label>
                          </div>
                          <div class="input-group-append">
                            <button type="submit" class="btn btn-primary" title="Upload {{ $province->name }} form {{ $slot }}">
                              <i class="fas fa-upload"></i>
                            </button>
                          </div>
                        </div>
                      </form>
                    </td>
                  </tr>
                @endforeach
              @empty
                <tr><td colspan="6" class="text-muted text-center">No provinces found.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  $(function () {
    $('.required-doc-sortable').sortable({
      handle: '.js-drag-handle',
      update: function () {
        const order = $(this).children('[data-id]').map(function () {
          return $(this).data('id');
        }).get();

        $.post("{{ route('admin.required-documents.reorder') }}", {
          _token: "{{ csrf_token() }}",
          order: order
        });
      }
    });

    $(document).on('click', '.delete-required-doc', function () {
      const url = $(this).data('url');
      const $item = $(this).closest('[data-id]');

      Swal.fire({
        title: 'Delete this checklist item?',
        text: 'Landlords/tenants who already acknowledged it keep their historical record — this only removes it from future checklists.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, delete!',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          $.ajax({
            url: url,
            method: 'POST',
            data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
            success: function () {
              $item.fadeOut(200, function () { $(this).remove(); });
            },
            error: function () {
              Swal.fire('Error', 'Failed to delete item.', 'error');
            }
          });
        }
      });
    });

    // add/update by tanmay das 17-08-26: leasing-form tab -------------------------------------

    // Reopen the tab the upload redirected back to (#role-lease-forms), and on a validation
    // error too -- the errors alert is above the tabs, but the form that failed is inside one.
    const targetTab = window.location.hash
      || ('{{ $errors->getBag("inspection")->any() ? "#role-inspection-form" : ($errors->any() ? "#role-lease-forms" : "") }}'); // add/update by tanmay das 06-10-26
    if (targetTab) {
      $('#reqDocsRoleTabs a[href="' + targetTab + '"]').tab('show');
    }

    // Shared by the label saves and the delete-in-place below.
    const leaseToast = Swal.mixin({
      toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, timerProgressBar: true
    });

    // Show the chosen filename on the Bootstrap 4 custom file input.
    $(document).on('change', '.lease-form-input', function () {
      const name = this.files && this.files.length ? this.files[0].name : 'Choose file…';
      $(this).next('.custom-file-label').text(name);
    });

    // Each label input saves itself when it changes (blur or Enter). Only the field that changed
    // is posted -- the controller writes just the keys it receives, so the other two are left
    // alone. data-original holds the last saved value: it's what an unchanged field is compared
    // against to skip a pointless request, and what a failed save reverts to, so the box on
    // screen never disagrees with the database.
    $(document).on('change', '.lease-label-field', function () {
      const $input = $(this);
      const value = $input.val();

      if (value === String($input.data('original') ?? '')) {
        return;
      }

      const payload = { _token: '{{ csrf_token() }}' };
      payload[$input.data('labelField')] = value;

      $input.prop('disabled', true).removeClass('is-valid is-invalid');

      $.post($input.data('url'), payload)
        .done(function (res) {
          $input.data('original', value).addClass('is-valid');
          setTimeout(function () { $input.removeClass('is-valid'); }, 2000);

          // Form 2's label is the switch for whether tenants are asked for a second form, so say
          // which state this just put the province in rather than only "saved".
          if ($input.data('gate')) {
            leaseToast.fire({
              icon: res.form_2_enabled ? 'success' : 'info',
              title: $input.data('province') + (res.form_2_enabled
                ? ': tenants will now be asked for a second form.'
                : ': tenants will no longer be asked for a second form.')
            });
          } else {
            leaseToast.fire({ icon: 'success', title: res.message || 'Label saved.' });
          }
        })
        .fail(function (xhr) {
          $input.val($input.data('original')).addClass('is-invalid');
          Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to save the label.', 'error');
        })
        .always(function () {
          $input.prop('disabled', false);
        });
    });

    // Removing a form updates its cell in place once confirmed -- no page reload, so the tab
    // stays open, the other rows keep their state and any label edits in progress aren't lost.
    // The cell is the only thing that changes: the slot's file link and this button go, and it
    // falls back to the same "Not uploaded" the server would have rendered.
    $(document).on('click', '.delete-lease-form', function () {
      const $btn = $(this);
      const $cell = $btn.closest('td');
      const label = $btn.data('label');

      Swal.fire({
        title: 'Remove the ' + label + ' leasing form?',
        text: 'The file is deleted from the server and that slot will have no downloadable form until a new one is uploaded.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, remove!',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (! result.isConfirmed) {
          return;
        }

        $btn.prop('disabled', true);

        $.ajax({
          url: $btn.data('url'),
          method: 'POST',
          data: { _token: '{{ csrf_token() }}', _method: 'DELETE' },
          success: function (res) {
            $cell.fadeOut(150, function () {
              $cell.html('<span class="text-muted">Not uploaded</span>').fadeIn(150);
            });
            leaseToast.fire({ icon: 'success', title: (res && res.message) || (label + ' removed.') });
          },
          error: function (xhr) {
            $btn.prop('disabled', false);
            Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to remove the leasing form.', 'error');
          }
        });
      });
    });
  });
</script>
@endpush

@push('styles')
<style>
    /* add/update by tanmay das 19-10-26: selected checklist in the Tenant / Landlord sub-menus uses the theme
       teal (same as the Filter / primary buttons) instead of Bootstrap's blue */
    #tenantSubTabs .list-group-item.active,
    #landlordSubTabs .list-group-item.active {
        background-color: var(--brand-teal);
        border-color: var(--brand-teal);
        color: #fff;
    }
</style>
@endpush
