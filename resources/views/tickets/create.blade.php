@extends('layouts.admin')

@section('title', 'Raise a Support Ticket')

@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center">
        <h4 class="mb-0">
            <i class="fas fa-ticket-alt mr-2"></i>
            Raise a Support Ticket
        </h4>
        <a href="{{ route('tickets.index') }}" class="btn btn-light btn-sm ml-auto">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </div>
    
    <div class="card-body">
        <form action="{{ route('tickets.store') }}" method="POST" enctype="multipart/form-data" class="js-lock-on-submit">
            @csrf
            
            {{-- Issue Type --}}
            <div class="form-group">
                <label class="font-weight-bold">Issue Type <span class="text-danger">*</span></label>
                <select name="issue_type" class="form-control @error('issue_type') is-invalid @enderror" required>
                    <option value="">Select Issue Type</option>
                    @foreach($issueTypes as $value => $label)
                        <option value="{{ $value }}" {{ old('issue_type') == $value ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('issue_type')
                    <span class="invalid-feedback d-block">{{ $message }}</span>
                @enderror
            </div>
            
            {{-- Description --}}
            <div class="form-group">
                <label class="font-weight-bold">Description <span class="text-danger">*</span></label>
                <textarea name="description" 
                    class="form-control @error('description') is-invalid @enderror" 
                    rows="4" 
                    placeholder="Please describe your issue (minimum 50 characters, maximum 500 characters)"
                    required>{{ old('description') }}</textarea>
                <small class="text-muted">
                    <span id="charCount">0</span> characters | Minimum 50, Maximum 500
                </small>
                @error('description')
                    <span class="invalid-feedback d-block">{{ $message }}</span>
                @enderror
            </div>
            
            {{-- Document Upload --}}
            <div class="card form-card shadow-sm mb-3">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">
                        <i class="fas fa-file-upload mr-2"></i> 
                        Supporting Document 
                   <!--      <span class="text-muted">(Optional)</span> -->
                    </h5>
                    <small class="text-muted">PDF/JPG/PNG • Max 10MB • Single file</small>
                </div>
                <div class="card-body">
                    <label class="upload-drop" id="dropzone">
                        <i class="fas fa-cloud-upload-alt upload-icon"></i>
                        <div class="upload-help">
                            <strong>Click to upload</strong> or drag & drop
                            <div class="text-muted">PDF, JPG, PNG (max 10MB)</div>
                        </div>
                        <input type="file" name="document" id="document" class="upload-input" accept=".pdf,.jpg,.jpeg,.png">
                    </label>
                    <div class="small text-muted mt-2" id="file-name"></div>
                    @error('document') 
                        <span class="text-danger d-block">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-paper-plane mr-1"></i> Submit Ticket
            </button>
        </form>
    </div>
</div>
@endsection

@push('styles')
<style>
.upload-drop {
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    border: 2px dashed #ced4da;
    border-radius: .5rem;
    padding: 2rem;
    cursor: pointer;
    transition: border-color .15s ease, background-color .15s ease;
}
.upload-drop.dragover {
    border-color: #0d6efd;
    background: #f8fbff;
}
.upload-icon {
    font-size: 2rem;
    display: block;
    margin-bottom: .5rem;
}
.upload-input {
    display: none;
}
</style>
@endpush

@push('scripts')
<script>
(function() {
    const dz = document.getElementById('dropzone');
    const input = document.getElementById('document');
    const label = document.getElementById('file-name');
    
    function showName(file) {
        if (file) {
            label.textContent = file.name + ' (' + Math.round(file.size/1024) + ' KB)';
        } else {
            label.textContent = '';
        }
    }
    
    dz.addEventListener('dragover', function(e) {
        e.preventDefault();
        dz.classList.add('dragover');
    });
    
    dz.addEventListener('dragleave', function() {
        dz.classList.remove('dragover');
    });
    
    dz.addEventListener('drop', function(e) {
        e.preventDefault();
        dz.classList.remove('dragover');
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
            input.files = e.dataTransfer.files;
            showName(input.files[0]);
        }
    });
    
    input.addEventListener('change', function() {
        showName(input.files[0]);
    });
    
    // Character counter
    const textarea = document.querySelector('textarea[name="description"]');
    const charCount = document.getElementById('charCount');
    
    if (textarea && charCount) {
        function updateCharCount() {
            const len = textarea.value.length;
            charCount.textContent = len;
            
            if (len < 50) {
                charCount.style.color = 'red';
            } else if (len > 500) {
                charCount.style.color = 'red';
            } else {
                charCount.style.color = 'inherit';
            }
        }
        
        textarea.addEventListener('input', updateCharCount);
        updateCharCount();
    }
})();
</script>
@endpush