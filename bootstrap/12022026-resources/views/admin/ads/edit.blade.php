@extends('layouts.admin')
@section('title', 'Edit Ad')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0"><i class="fas fa-edit mr-2"></i> Edit Ad</h4>
        <a href="{{ route('admin.ads.index') }}" class="btn btn-light btn-sm ml-auto">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </div>

    <form method="POST" action="{{ route('admin.ads.update', $ad) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="alert alert-info">
                <strong>Required banner size:</strong> Width <b>1600px</b>, Height <b>600px</b>.
            </div>

            <div class="row">
                <!-- Sponsor Selection -->
                <div class="col-md-6 mb-3">
                    <label class="small text-muted req">Sponsor</label>
                    <select name="sponsor_id" class="form-control select2" required>
                        <option value="">-- Select Sponsor --</option>
                        @foreach($sponsors as $sponsor)
                        <option value="{{ $sponsor->id }}" {{ old('sponsor_id', $ad->sponsor_id) == $sponsor->id ? 'selected' : '' }}>
                            {{ $sponsor->name }} ({{ $sponsor->business_name }})
                        </option>
                        @endforeach
                    </select>
                    @error('sponsor_id')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="small text-muted">Invoice Number</label>
                    <input type="text" name="invoice_no" class="form-control" value="{{ old('invoice_no', $ad->invoice_no) }}">
                </div>

                <!-- Ad Details -->
                <div class="col-md-6 mb-3">
                    <label class="small text-muted">Title (Optional)</label>
                    <input type="text" name="title" class="form-control" value="{{ old('title', $ad->title) }}">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="small text-muted req">Amount (CAD$)</label>
                    <input type="number" step="0.01" min="0" name="amount" class="form-control" 
                           value="{{ old('amount', $ad->amount) }}" required>
                    @error('amount')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <!-- Date Range -->
                <div class="col-md-6 mb-3">
                    <label class="small text-muted req">From Date</label>
                    <input type="date" name="from_date" class="form-control" 
                           value="{{ old('from_date', $ad->from_date->format('Y-m-d')) }}" required>
                    @error('from_date')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label class="small text-muted req">To Date</label>
                    <input type="date" name="to_date" class="form-control" 
                           value="{{ old('to_date', $ad->to_date->format('Y-m-d')) }}" required>
                    @error('to_date')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <!-- Status -->
                <div class="col-md-6 mb-3">
                    <label class="small text-muted req">Status</label>
                    <select name="status" class="form-control" required>
                        <option value="active" {{ old('status', $ad->status) == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ old('status', $ad->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                    @error('status')<div class="text-danger small">{{ $message }}</div>@enderror
                </div>

                <!-- Current Image -->
                <div class="col-md-12 mb-3">
                    <label class="small text-muted">Current Banner</label>
                    <div class="mb-2">
                        <img src="{{ asset('public/'.$ad->image_path) }}" alt="" 
                             style="max-width:100%;border-radius:6px;border:1px solid #eee;">
                    </div>
                </div>

                <!-- New Image -->
                <div class="col-md-12 mb-3">
                    <label class="small text-muted">Replace Banner (Optional)</label>
                    <div class="dz-area border rounded p-4 text-center"
                         style="background:#f9fafb;border:2px dashed #d1d5db;cursor:pointer;"
                         onclick="document.getElementById('ad-image').click()"
                         ondragover="event.preventDefault(); this.classList.add('shadow-sm');"
                         ondragleave="this.classList.remove('shadow-sm');"
                         ondrop="handleDrop(event)">
                        <div class="mb-2"><i class="fas fa-cloud-upload-alt fa-2x"></i></div>
                        <div class="font-weight-bold mb-1">Drag & drop to upload</div>
                        <div class="text-muted small">or click to browse</div>
                        <div class="text-muted small mt-1">PNG/JPG/WEBP · Max 4MB · Exactly 1600×600</div>
                        <img id="preview-img" class="mt-3 d-none" style="max-width:100%; border-radius:6px; border:1px solid #eee;">
                    </div>
                    <input id="ad-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" 
                           class="d-none" onchange="previewImage(this)">
                    @error('image')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                </div>

                <!-- Description -->
                <div class="col-md-12 mb-3">
                    <label class="small text-muted">Description (Optional)</label>
                    <textarea name="description" class="form-control" rows="3">{{ old('description', $ad->description) }}</textarea>
                </div>

                <!-- Notes & Remarks -->
                <div class="col-md-6 mb-3">
                    <label class="small text-muted">Note</label>
                    <textarea name="note" class="form-control" rows="2">{{ old('note', $ad->note) }}</textarea>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="small text-muted">Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2">{{ old('remarks', $ad->remarks) }}</textarea>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save mr-1"></i> Update Ad
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = e => {
            const img = document.getElementById('preview-img');
            img.src = e.target.result;
            img.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    }
}

function handleDrop(ev) {
    ev.preventDefault();
    ev.currentTarget.classList.remove('shadow-sm');
    if (ev.dataTransfer && ev.dataTransfer.files && ev.dataTransfer.files.length) {
        const input = document.getElementById('ad-image');
        input.files = ev.dataTransfer.files;
        previewImage(input);
    }
}

// Validate dates
$(document).ready(function() {
    $('form').on('submit', function(e) {
        const fromDate = new Date($('[name="from_date"]').val());
        const toDate = new Date($('[name="to_date"]').val());
        
        if (fromDate > toDate) {
            e.preventDefault();
            Swal.fire('Error', 'To Date must be after From Date', 'error');
        }
    });
});
</script>
@endpush