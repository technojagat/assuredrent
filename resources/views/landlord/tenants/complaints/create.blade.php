@extends('layouts.admin')
@section('title', 'Tenant Complaint — '.$tenant->name)

@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex align-items-center">
    <h4 class="mb-0"><i class="fas fa-exclamation-triangle mr-2"></i> Launch a Complaint</h4>
    <a href="{{ url()->previous() }}" class="btn btn-light btn-sm ml-auto">
      <i class="fas fa-arrow-left mr-1"></i> Back
    </a>
  </div>

  <div class="card-body">

    {{-- Tabs --}}
    <ul class="nav nav-tabs mb-3" role="tablist">
      <li class="nav-item">
        <a class="nav-link active" data-toggle="tab" href="#tenant-details" role="tab">
          <i class="fas fa-user mr-1"></i> Tenant Details
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" data-toggle="tab" href="#tenant-docs" role="tab">
          <i class="fas fa-folder-open mr-1"></i> Documents
        </a>
      </li>
    </ul>

    <div class="tab-content">
      {{-- Tenant Details tab --}}
      <div class="tab-pane fade show active" id="tenant-details" role="tabpanel">
        <div class="row mb-3">
          <div class="col-md-6">
            <table class="table table-kv mb-0">
              <tbody>
                <tr><th>Name</th><td>{{ $tenant->name }}</td></tr>
                <tr><th>Email</th><td>{{ $tenant->email }}</td></tr>
                <tr><th>Phone</th><td>{{ $tenant->mobile ?? '—' }}</td></tr>
              </tbody>
            </table>
          </div>
          <div class="col-md-6">
            <table class="table table-kv mb-0">
              <tbody>
                <tr><th>Property</th><td><span class="property-name">{{ $property->property_title ?? '—' }}</span></td></tr>
                <tr><th>Application #</th><td><span class="application-no">{{ $app->application_id }}</span></td></tr>
                <tr><th>Final Move-in</th><td>{{ optional($app->final_move_on_date)->format('d M Y') ?? '—' }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <hr>

        <form action="{{ route('landlord.tenants.complaints.store', $app) }}" method="post" enctype="multipart/form-data" class="js-lock-on-submit">
          @csrf

          {{-- Drag & drop (1 doc, required, 10MB max) --}}
          <div class="card form-card shadow-sm mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
              <h5 class="mb-0"><i class="fas fa-file-upload mr-2"></i> Legal Document <span class="text-danger">*</span></h5>
              <small class="text-muted">PDF • Max 10MB • Single file</small>
            </div>
            <div class="card-body">
              <label class="upload-drop" id="dropzone">
                <i class="fas fa-cloud-upload-alt upload-icon"></i>
                <div class="upload-help">
                  <strong>Click to upload</strong> or drag & drop
                  <div class="text-muted">PDF / JPG / PNG / WEBP (max 10MB)</div>
                </div>
                <input type="file" name="document" id="document" class="upload-input"
                       accept=".pdf">
              </label>
              <div class="small text-muted mt-2" id="file-name"></div>
              @error('document') <span class="text-danger d-block">{{ $message }}</span> @enderror
            </div>
          </div>

          {{-- Remark --}}
          <div class="form-group">
            <label class="font-weight-bold">Remark</label>
            <textarea class="form-control" name="remark" rows="5" placeholder="Describe your complaint (max 2000 words)">{{ old('remark') }}</textarea>
            @error('remark') <span class="text-danger d-block">{{ $message }}</span> @enderror
          </div>

          <button class="btn btn-primary">
            <i class="fas fa-paper-plane mr-1"></i> Submit Complaint
          </button>
        </form>
      </div>

      {{-- Documents tab --}}
      <div class="tab-pane fade" id="tenant-docs" role="tabpanel">
        @php
          // add/update by tanmay das 17-08-26: the province form labels captured when this
          // application was submitted, instead of the Ontario-only 'OREA 410'/'OREA 400'.
          // The map is keyed by label, so keep the two distinct or a document is lost.
          $__labels = optional($app)->formLabels() ?? \App\Models\Province::formLabelsFor(null);
          $__form1 = $__labels['form_1'];
          $__form2 = $__labels['form_2'];
          if ($__form1 === $__form2) { $__form1 .= ' (1)'; $__form2 .= ' (2)'; }

          // Use $files from controller if provided, else build same map
          $__files = isset($files) && is_array($files) ? $files : [
            'ID Proof 1'        => $app->id_proof_1 ?? null,
            'ID Proof 2'        => $app->id_proof_2 ?? null,
            $__form1            => $app->orea_410_form ?? null,
            $__form2            => $app->orea_400_form ?? null,
            'Pay Slip 1'        => $app->pay_slip_1 ?? null,
            'Pay Slip 2'        => $app->pay_slip_2 ?? null,
            'Pay Slip 3'        => $app->pay_slip_3 ?? null,
            'Credit Report'     => $app->credit_report ?? null,
            'Bank Statement 1'  => $app->bank_statement_1 ?? null,
            'Bank Statement 2'  => $app->bank_statement_2 ?? null,
            'Bank Statement 3'  => $app->bank_statement_3 ?? null,
          ];
          // add/update by tanmay das 17-08-26: provinces without a lease_form_2_label never ask
          // for a second form, so don't list it as a missing document
          if (! $__labels['form_2_enabled']) { unset($__files[$__form2]); }
          $__provided = collect($__files)->filter()->count();
        @endphp

        <div class="card form-card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-folder-open mr-2"></i> Submitted Documents</h5>
            <small class="text-muted">{{ $__provided }}/{{ count($__files) }} provided</small>
          </div>
          <div class="card-body">
            @if (View::exists('landlord.applications.partials.documents-grid'))
              @include('landlord.applications.partials.documents-grid', ['files' => $__files])
            @else
              <div class="row">
                @forelse($__files as $label => $path)
                  <div class="col-md-4 mb-3">
                    <div class="upload-tile h-100 d-flex flex-column">
                      <div class="upload-tile-head">
                        <span class="title">{{ $label }}</span>
                        @if($path)
                          <span class="badge badge-success ml-2">Provided</span>
                        @else
                          <span class="badge badge-light ml-2">Not provided</span>
                        @endif
                      </div>
                      <div class="flex-grow-1">
                        @if($path && \App\Support\StoredFile::exists($path))
                          <div class="small text-muted mb-2">File is on record.</div>
                          <a href="{{ asset('public/'.$path) }}" target="_blank" class="btn btn-sm btn-light">
                            <i class="fas fa-external-link-alt mr-1"></i> View file
                          </a>
                        @else
                          <div class="text-muted">—</div>
                        @endif
                      </div>
                    </div>
                  </div>
                @empty
                  <div class="col-12 text-muted">No documents found.</div>
                @endforelse
              </div>
            @endif
          </div>
        </div>
      </div>
    </div> {{-- /tab-content --}}
  </div>
</div>
@endsection

@push('styles')
<style>
.upload-drop {
  display:flex; align-items:center; justify-content:center; text-align:center;
  border:2px dashed #ced4da; border-radius:.5rem; padding:2rem; cursor:pointer;
  transition: border-color .15s ease, background-color .15s ease;
}
.upload-drop.dragover { border-color:#0d6efd; background:#f8fbff; }
.upload-icon { font-size:2rem; display:block; margin-bottom:.5rem; }
.upload-input { display:none; }

/* Simple document tile fallback */
.upload-tile { border:1px solid #e9ecef; border-radius:.5rem; padding:1rem; }
.upload-tile-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:.5rem; }
.upload-tile-head .title { font-weight:600; }
</style>
@endpush

@push('scripts')
<script>
(function(){
  const dz = document.getElementById('dropzone');
  const input = document.getElementById('document');
  const label = document.getElementById('file-name');

  function showName(file){
    label.textContent = file ? file.name + ' (' + Math.round(file.size/1024) + ' KB)' : '';
  }
  dz.addEventListener('dragover', e => { e.preventDefault(); dz.classList.add('dragover'); });
  dz.addEventListener('dragleave', () => dz.classList.remove('dragover'));
  dz.addEventListener('drop', e => {
    e.preventDefault(); dz.classList.remove('dragover');
    if (e.dataTransfer.files && e.dataTransfer.files[0]) {
      input.files = e.dataTransfer.files;
      showName(input.files[0]);
    }
  });
  input.addEventListener('change', () => showName(input.files[0]));
})();
</script>
@endpush
