{{-- ID PROOFS --}}
<div class="card form-card shadow-sm mb-4">
  <div class="card-header card-spc-bg d-flex align-items-center justify-content-between">
    <h5 class="mb-0"><i class="fas fa-id-card mr-2"></i> Government ID (2) <span class="text-danger">*</span></h5>
    <small class="text-muted">Upload two valid photo IDs</small>
  </div>
  <div class="card-body">
    <div class="row">
      @foreach([1,2] as $n)
        @php
          $doc = $docs["ID_PROOF_{$n}"] ?? null;
          // Safe & preserves old input after validation errors
          $savedType = old("id_proof_{$n}_type", optional($doc)->doc_name);
        @endphp
        <div class="col-md-6 mb-3">
          <div class="upload-tile">
            <div class="upload-tile-head">
              {{-- add/update by tanmay das 01-09-26: labels come from TenantDocument::labelFor()
                   so this form and the read-only document lists can't drift apart --}}
              <span class="title">{{ \App\Models\TenantDocument::labelFor('ID_PROOF', $n) }}</span>
              @if($doc)
                <span class="badge badge-success ml-2">Uploaded</span>
              @else
                <span class="badge badge-light ml-2">Required</span>
              @endif
            </div>

            @if($doc)
              <div class=" mb-2">
                Last updated: {{ optional($doc->uploaded_at)->format('d M Y') }} ·
                @if(\App\Support\StoredFile::exists($doc->file_path ?? null))
                <a href="{{ $doc->url ?? (isset($doc->file_path) ? asset($doc->file_path) : '#') }}" target="_blank" class="badge badge-primary">View Document</a>
                @else
                <span class="text-danger">file not available, please upload it again</span>
                @endif
              </div>
            @endif

            {{-- NEW: ID Proof Type --}}
            <div class="form-group mb-2">
              <label class="mb-1 small text-muted">Select ID Type <span class="text-danger">*</span></label>
              <select name="id_proof_{{ $n }}_type" class="form-control" {{ $doc ? '' : 'required' }}>
                @php
                  $options = ['PASSPORT','NATIONAL ID','DRIVING LICENCE','OTHERS ID'];
                @endphp
                <option value="">-- Select --</option>
                @foreach($options as $opt)
                  <option value="{{ $opt }}" {{ $savedType === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                @endforeach
              </select>
            </div>

            {{-- add/update by tanmay das 01-09-26: an ID proof may also be a photo of the
                 document (JPG/PNG, max 1MB), matching the property-apply form. Every other
                 document on this step stays PDF-only at 2MB. --}}
            <label class="upload-drop">
              <i class="fas fa-cloud-upload-alt upload-icon"></i>
              <div class="upload-help">
                <strong>Click to upload</strong> or drag & drop
                <div class="text-muted">PDF (max 2MB) or JPG/PNG (max 1MB)</div>
              </div>
              <input
                type="file"
                name="id_proof_{{ $n }}"
                class="upload-input"
                accept=".pdf,.jpg,.jpeg,.png"
                data-image-max-bytes="1048576"
                {{ $doc ? '' : 'required' }}>
            </label>

            {{-- Date (commented out as requested) --}}
            {{-- <input type="date" name="id_proof_{{ $n }}_date" class="form-control mt-2"> --}}
          </div>
        </div>
      @endforeach
    </div>
  </div>
</div>

{{-- PAY SLIPS (Latest 3) --}}
<div class="card form-card shadow-sm mb-4">
  <div class="card-header card-spc-bg d-flex align-items-center justify-content-between">
    <h5 class="mb-0"><i class="fas fa-file-invoice-dollar mr-2"></i> Pay Slips (Latest 3) <span class="text-danger">*</span></h5>
    <small class="text-muted">Most recent 3 months</small>
  </div>
  <div class="card-body">
    <div class="row">
      {{-- add/update by tanmay das 03-08-26: match the labels shown on tenant/applications/{id}
           01-09-26: moved onto TenantDocument::labelFor(), the single source shared with the
           read-only document lists --}}
      @foreach([1,2,3] as $n)
        @php $doc = $docs["PAY_SLIP_{$n}"] ?? null; @endphp
        <div class="col-md-4 mb-3">
          <div class="upload-tile">
            <div class="upload-tile-head">
              <span class="title">{{ \App\Models\TenantDocument::labelFor('PAY_SLIP', $n) }}</span>
              @if($doc)
                <span class="badge badge-success ml-2">Uploaded</span>
              @else
                <span class="badge badge-light ml-2">Required</span>
              @endif
            </div>

            @if($doc)
              <div class="small text-muted mb-2">
                Last updated: {{ optional($doc->uploaded_at)->format('d M Y') }} ·
                @if(\App\Support\StoredFile::exists($doc->file_path ?? null))
                <a href="{{ $doc->url ?? (isset($doc->file_path) ? asset($doc->file_path) : '#') }}" target="_blank" class="badge badge-primary">View Document</a>
                @else
                <span class="text-danger">file not available, please upload it again</span>
                @endif
              </div>
            @endif

            <label class="upload-drop">
              <i class="fas fa-cloud-upload-alt upload-icon"></i>
              <div class="upload-help">
                <strong>Click to upload</strong> or drag & drop
                <div class="text-muted">PDF (max 2MB)</div>
              </div>
              <input
                type="file"
                name="pay_slip_{{ $n }}"
                class="upload-input"
                accept=".pdf"
                {{ $doc ? '' : 'required' }}>
            </label>

            {{-- Date (commented out) --}}
            {{-- <input type="date" name="pay_slip_{{ $n }}_date" class="form-control mt-2"> --}}
          </div>
        </div>
      @endforeach
    </div>
  </div>
</div>

{{-- CREDIT REPORT: moved to step 4 (tenant.application.step4) with the credit score -- add/update by tanmay das 25-09-26 --}}

{{-- BANK STATEMENTS (Latest 3 months) --}}
<div class="card form-card shadow-sm">
  <div class="card-header card-spc-bg d-flex align-items-center justify-content-between">
    <h5 class="mb-0"><i class="fas a-university mr-2"></i> Latest 3 Months Bank Statements <span class="text-danger">*</span></h5>
    <small class="text-muted">Most recent 3 statements</small>
  </div>
  <div class="card-body">
    <div class="row">
      {{-- add/update by tanmay das 03-08-26: match the labels shown on tenant/applications/{id}
           01-09-26: moved onto TenantDocument::labelFor() --}}
      @foreach([1,2,3] as $n)
        @php $doc = $docs["BANK_STATEMENT_{$n}"] ?? null; @endphp
        <div class="col-md-4 mb-3">
          <div class="upload-tile">
            <div class="upload-tile-head">
              <span class="title">{{ \App\Models\TenantDocument::labelFor('BANK_STATEMENT', $n) }}</span>
              @if($doc)
                <span class="badge badge-success ml-2">Uploaded</span>
              @else
                <span class="badge badge-light ml-2">Required</span>
              @endif
            </div>

            @if($doc)
              <div class="small text-muted mb-2">
                Last updated: {{ optional($doc->uploaded_at)->format('d M Y') }} ·
                @if(\App\Support\StoredFile::exists($doc->file_path ?? null))
                <a href="{{ $doc->url ?? (isset($doc->file_path) ? asset($doc->file_path) : '#') }}" target="_blank" class="badge badge-primary">View Document</a>
                @else
                <span class="text-danger">file not available, please upload it again</span>
                @endif
              </div>
            @endif

            <label class="upload-drop">
              <i class="fas fa-cloud-upload-alt upload-icon"></i>
              <div class="upload-help">
                <strong>Click to upload</strong> or drag & drop
                <div class="text-muted">PDF (max 2MB)</div>
              </div>
              <input
                type="file"
                name="bank_statement_{{ $n }}"
                class="upload-input"
                accept=".pdf"
                {{ $doc ? '' : 'required' }}>
            </label>

            {{-- Date (commented out) --}}
            {{-- <input type="date" name="bank_statement_{{ $n }}_date" class="form-control mt-2"> --}}
          </div>
        </div>
      @endforeach
    </div>
  </div>
</div>
