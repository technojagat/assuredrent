@extends('layouts.admin')
@section('title','Complain about Landlord — '.($landlord->name ?? 'Landlord'))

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
        <a class="nav-link active" data-toggle="tab" href="#landlord-tab" role="tab">
          <i class="fas fa-user mr-1"></i> Landlord & Application
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link" data-toggle="tab" href="#property-tab" role="tab">
          <i class="fas fa-home mr-1"></i> Property Information
        </a>
      </li>
    </ul>

    <div class="tab-content">
      {{-- Landlord & Application --}}
      <div class="tab-pane fade show active" id="landlord-tab" role="tabpanel">
        <div class="row mb-3">
          <div class="col-md-6">
            <table class="table table-kv mb-0">
              <tbody>
                <tr><th>Landlord</th><td>{{ $landlord->name ?? '—' }}</td></tr>
                <tr><th>Email</th><td>{{ $landlord->email ?? '—' }}</td></tr>
                <tr><th>Mobile</th><td>{{ $landlord->mobile ?? '—' }}</td></tr>
              </tbody>
            </table>
          </div>
          <div class="col-md-6">
            <table class="table table-kv mb-0">
              <tbody>
                <tr><th>Property</th><td><span class="property-name">{{ $property->property_title ?? '—' }}</span></td></tr>
                <tr><th>Application #</th><td><span class="application-no">{{ $app->application_id ?? '—' }}</span></td></tr>
                <tr><th>Final Move-in</th><td>{{ optional($app->final_move_on_date)->format('d M Y') ?? '—' }}</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <hr>

        <form action="{{ route('tenant.complaints.store', $app) }}" method="post" enctype="multipart/form-data" class="js-lock-on-submit">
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
                  <div class="text-muted">PDF (max 10MB)</div>
                </div>
                <input type="file" name="document" id="document" class="upload-input" accept=".pdf">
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

      {{-- Property Information --}}
      <div class="tab-pane fade" id="property-tab" role="tabpanel">
        <div class="card shadow-sm mb-3">
          <div class="card-header">
            <i class="fas fa-home mr-1"></i> Property Information
          </div>
          <div class="card-body">
            <div class="row">
              {{-- LEFT --}}
              <div class="col-md-6">
                <table class="table mb-0">
                  <tbody>
                    <tr><th style="width:40%">Name of Property</th><td><span class="property-name">{{ $property->property_title ?? 'N/A' }}</span></td></tr>
                    @if($property->property_identifier)
                      <tr><th>Property ID</th><td>{{ $property->property_identifier }}</td></tr>
                    @endif
                    <tr><th>Property Type</th><td>{{ $property->property_type ?? 'N/A' }}</td></tr>
                    <tr><th>Monthly Rent</th><td>${{ number_format((float)($property->property_price ?? 0), 2) }}</td></tr>
                    <tr><th>Country</th><td>{{ $property->countryRelation->name ?? $property->property_country ?? 'N/A' }}</td></tr>
                    <tr><th>Province</th><td>{{ $property->provinceRelation->name ?? $property->property_state ?? 'N/A' }}</td></tr>
                    <tr><th>City</th><td>{{ $property->cityRelation->name ?? $property->property_city ?? 'N/A' }}</td></tr>
                  </tbody>
                </table>
              </div>
              {{-- RIGHT --}}
              <div class="col-md-6">
                <table class="table mb-0">
                  <tbody>
                    <tr><th style="width:40%">House No. and Street Name</th><td>{{ $property->property_address ?? 'N/A' }}</td></tr>
                    <tr><th>Postal Code</th><td>{{ $property->property_pin ?? 'N/A' }}</td></tr>
                    <tr><th>Bedrooms</th><td>{{ $property->no_of_bedrooms ?? 'N/A' }}</td></tr>
                    <tr><th>Washrooms</th><td>{{ $property->no_of_washrooms ?? 'N/A' }}</td></tr>
                    <tr><th>Washing Machine</th><td>{{ filled($property->washing_machine) ? ucfirst($property->washing_machine) : 'N/A' }}</td></tr>
                    <tr>
                      <th>Separate Entrance</th>
                      <td>
                        @php
                          $sep = $property->separate_entrance;
                          $sepText = (is_numeric($sep) || is_bool($sep)) ? ((int)$sep === 1 ? 'Yes' : 'No') : (filled($sep) ? $sep : 'N/A');
                        @endphp
                        {{ $sepText }}
                      </td>
                    </tr>
                    <tr><th>House Type</th><td>{{ $property->house_type ?? 'N/A' }}</td></tr>
                    <tr><th>Property Description</th><td>{!! nl2br(e($property->property_description ?? '')) ?: 'N/A' !!}</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
 <!--        <div class="alert alert-light border mb-0 small">
          For full property details and images, visit the property page.
        </div> -->
      </div>

    </div>
  </div>
</div>
@endsection

@push('styles')
<style>
.upload-drop{display:flex;align-items:center;justify-content:center;text-align:center;border:2px dashed #ced4da;border-radius:.5rem;padding:2rem;cursor:pointer;transition:border-color .15s ease,background-color .15s ease}
.upload-drop.dragover{border-color:#0d6efd;background:#f8fbff}
.upload-icon{font-size:2rem;display:block;margin-bottom:.5rem}
.upload-input{display:none}
.table-kv th{width:38%}
</style>
@endpush

@push('scripts')
<script>
(function(){
  const dz=document.getElementById('dropzone'); const input=document.getElementById('document'); const label=document.getElementById('file-name');
  function showName(f){ label.textContent=f ? f.name+' ('+Math.round(f.size/1024)+' KB)' : ''; }
  dz.addEventListener('dragover', e=>{ e.preventDefault(); dz.classList.add('dragover'); });
  dz.addEventListener('dragleave', ()=> dz.classList.remove('dragover'));
  dz.addEventListener('drop', e=>{
    e.preventDefault(); dz.classList.remove('dragover');
    if(e.dataTransfer.files && e.dataTransfer.files[0]){ input.files=e.dataTransfer.files; showName(input.files[0]); }
  });
  input.addEventListener('change', ()=> showName(input.files[0]));
})();
</script>
@endpush
