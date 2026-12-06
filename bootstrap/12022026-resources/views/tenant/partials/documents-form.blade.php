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
              <span class="title">ID Proof {{ $n }}</span>
              @if($doc)
                <span class="badge badge-success ml-2">Uploaded</span>
              @else
                <span class="badge badge-light ml-2">Required</span>
              @endif
            </div>

            @if($doc)
              <div class=" mb-2">
                Last updated: {{ optional($doc->uploaded_at)->format('d M Y') }} ·
                <a href="{{ $doc->url ?? (isset($doc->file_path) ? asset($doc->file_path) : '#') }}" target="_blank" class="badge badge-primary">View Document</a>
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

            <label class="upload-drop">
              <i class="fas fa-cloud-upload-alt upload-icon"></i>
              <div class="upload-help">
                <strong>Click to upload</strong> or drag & drop
                <div class="text-muted">PDF (max 2MB)</div>
              </div>
              <input
                type="file"
                name="id_proof_{{ $n }}"
                class="upload-input"
                accept=".pdf"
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
      @foreach([1,2,3] as $n)
        @php $doc = $docs["PAY_SLIP_{$n}"] ?? null; @endphp
        <div class="col-md-4 mb-3">
          <div class="upload-tile">
            <div class="upload-tile-head">
              <span class="title">Pay Slip {{ $n }}</span>
              @if($doc)
                <span class="badge badge-success ml-2">Uploaded</span>
              @else
                <span class="badge badge-light ml-2">Required</span>
              @endif
            </div>

            @if($doc)
              <div class="small text-muted mb-2">
                Last updated: {{ optional($doc->uploaded_at)->format('d M Y') }} ·
                <a href="{{ $doc->url ?? (isset($doc->file_path) ? asset($doc->file_path) : '#') }}" target="_blank" class="badge badge-primary">View Document</a>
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

{{-- CREDIT REPORT --}}
<div class="card form-card shadow-sm mb-4">
  <div class="card-header card-spc-bg d-flex align-items-center justify-content-between">
    <h5 class="mb-0"><i class="fas fa-file-alt mr-2"></i> Latest Credit Report <span class="text-danger">*</span></h5>
    <small class="text-muted">Single latest report</small>
  </div>
  @php $cred = $docs['CREDIT_REPORT_'] ?? $docs['CREDIT_REPORT_1'] ?? null; @endphp
  <div class="card-body">
    <div class="row">
      <div class="col-md-6 mb-3">
        <div class="upload-tile">
          <div class="upload-tile-head">
            <span class="title">Credit Report</span>
            @if($cred)
              <span class="badge badge-success ml-2">Uploaded</span>
            @else
              <span class="badge badge-light ml-2">Required</span>
            @endif
          </div>

          @if($cred)
            <div class="small text-muted mb-2">
              Last updated: {{ optional($cred->uploaded_at)->format('d M Y') }} ·
              <a href="{{ $cred->url ?? (isset($cred->file_path) ? asset($cred->file_path) : '#') }}" target="_blank" class="badge badge-primary">View Document</a>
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
              name="credit_report"
              class="upload-input"
              accept=".pdf"
              {{ $cred ? '' : 'required' }}>
          </label>

          {{-- Date (commented out) --}}
          {{-- <input type="date" name="credit_report_date" class="form-control mt-2"> --}}
        </div>
      </div>
    </div>
  </div>
</div>

{{-- BANK STATEMENTS (Latest 3 months) --}}
<div class="card form-card shadow-sm">
  <div class="card-header card-spc-bg d-flex align-items-center justify-content-between">
    <h5 class="mb-0"><i class="fas a-university mr-2"></i> Latest 3 Months Bank Statements <span class="text-danger">*</span></h5>
    <small class="text-muted">Most recent 3 statements</small>
  </div>
  <div class="card-body">
    <div class="row">
      @foreach([1,2,3] as $n)
        @php $doc = $docs["BANK_STATEMENT_{$n}"] ?? null; @endphp
        <div class="col-md-4 mb-3">
          <div class="upload-tile">
            <div class="upload-tile-head">
              <span class="title">Bank Statement {{ $n }}</span>
              @if($doc)
                <span class="badge badge-success ml-2">Uploaded</span>
              @else
                <span class="badge badge-light ml-2">Required</span>
              @endif
            </div>

            @if($doc)
              <div class="small text-muted mb-2">
                Last updated: {{ optional($doc->uploaded_at)->format('d M Y') }} ·
                <a href="{{ $doc->url ?? (isset($doc->file_path) ? asset($doc->file_path) : '#') }}" target="_blank" class="badge badge-primary">View Document</a>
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
