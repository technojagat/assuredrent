{{-- resources/views/landlord/onboarding/documents.blade.php --}}
@extends('layouts.admin')
@section('title', 'Upload Government ID')

@section('content')
<div class="card shadow-sm">
    <div class="card-header spc-cheader d-flex justify-content-between align-items-center flex-wrap">
        <h4 class="mb-0"><i class="fas fa-id-card mr-2"></i> Landlord Verification: Government ID Proof</h4>
        @if(($profile->status ?? 'Incomplete') !== 'Incomplete')
            <a href="{{ route('landlord.profile.show') }}" class="btn btn-sm btn-light">
                <i class="fas fa-arrow-left mr-1"></i> Back to My Profile
            </a>
        @endif
    </div>

    <div class="card-body">
        @if($profile->status === 'Rejected' && !empty($profile->admin_note))
            <div class="alert alert-danger">
                <strong><i class="fas fa-times-circle mr-1"></i> Registration Rejected:</strong>
                {{ $profile->admin_note }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 pl-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p class="text-muted mb-3">
            Please upload two valid pieces of government-issued photo identification to submit your landlord account for admin approval.
            Once your profile is approved and KYC is verified, you will be able to list properties (Property Tax Bill is uploaded per property at listing time).
        </p>

        <form method="POST"
              action="{{ route('landlord.onboarding.documents.store') }}"
              enctype="multipart/form-data"
              id="landlordDocsForm">
            @csrf
            <input type="hidden" name="submission_tz" id="landlordSubmissionTz" value="">

            <div class="card form-card shadow-sm mb-4">
                <div class="card-header card-spc-bg d-flex align-items-center justify-content-between">
                    <h5 class="mb-0"><i class="fas fa-id-card mr-2"></i> Government ID (2) <span class="text-danger">*</span></h5>
                    <small class="text-muted">Upload two valid photo IDs</small>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach([1, 2] as $n)
                            @php
                                $doc = $docs["ID_PROOF_{$n}"] ?? null;
                                $hasFile = $doc && $doc->file_exists;
                                $savedType = old("id_proof_{$n}_type", optional($doc)->doc_name);
                                $options = \App\Models\LandlordDocument::VALID_ID_TYPES;
                            @endphp
                            <div class="col-md-6 mb-3">
                                <div class="upload-tile">
                                    <div class="upload-tile-head d-flex justify-content-between align-items-center mb-2">
                                        <span class="title font-weight-bold">{{ \App\Models\LandlordDocument::labelFor('ID_PROOF', $n) }}</span>
                                        @if($hasFile)
                                            <span class="badge badge-success ml-2">Uploaded</span>
                                        @else
                                            <span class="badge badge-light ml-2">Required</span>
                                        @endif
                                    </div>

                                    @if($doc)
                                        <div class="mb-2 small">
                                            Last updated: {{ optional($doc->uploaded_at)->format('d M Y') ?: '—' }} ·
                                            @if($hasFile)
                                                <a href="{{ $doc->url }}" target="_blank" rel="noopener" class="badge badge-primary">View Document</a>
                                            @else
                                                <span class="text-danger">file not available, please upload it again</span>
                                            @endif
                                        </div>
                                    @endif

                                    <div class="form-group mb-2">
                                        <label class="mb-1 small text-muted" for="id_proof_{{ $n }}_type">Select ID Type <span class="text-danger">*</span></label>
                                        <select name="id_proof_{{ $n }}_type" id="id_proof_{{ $n }}_type" class="form-control" required>
                                            <option value="">-- Select --</option>
                                            @foreach($options as $opt)
                                                <option value="{{ $opt }}" {{ $savedType === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <label class="upload-drop">
                                        <i class="fas fa-cloud-upload-alt upload-icon"></i>
                                        <div class="upload-help">
                                            <strong>Click to upload</strong> or drag &amp; drop
                                            <div class="text-muted">PDF (max 2MB) or JPG/PNG (max 1MB)</div>
                                        </div>
                                        <input type="file"
                                               name="id_proof_{{ $n }}"
                                               id="id_proof_{{ $n }}"
                                               class="upload-input"
                                               accept=".pdf,.jpg,.jpeg,.png"
                                               {{ $hasFile ? '' : 'required' }}>
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary" id="landlordDocsSubmitBtn">
                    <i class="fas fa-paper-plane mr-1"></i> Submit Profile for Approval
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    try {
        var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (tz) document.getElementById('landlordSubmissionTz').value = tz;
    } catch (e) {}

    document.addEventListener('change', function (e) {
        if (!e.target.matches('.upload-input')) return;
        var file = e.target.files && e.target.files[0];
        if (!file) return;

        var isImage = /\.(jpe?g|png)$/i.test(file.name);
        var maxBytes = isImage ? 1048576 : 2097152;
        if (file.size > maxBytes) {
            e.target.value = '';
            Swal.fire({
                icon: 'error',
                title: 'File too large',
                text: isImage ? 'Image files (JPG/PNG) must be 1MB or smaller.' : 'PDF files must be 2MB or smaller.'
            });
            return;
        }

        var label = e.target.closest('.upload-drop');
        if (label) {
            var help = label.querySelector('.upload-help');
            if (help) {
                help.innerHTML = '<strong>' + file.name.replace(/</g, '&lt;') + '</strong><div class="text-muted">Ready to upload</div>';
            }
        }
    });

    var form = document.getElementById('landlordDocsForm');
    var submitBtn = document.getElementById('landlordDocsSubmitBtn');
    if (form && submitBtn) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();

            Swal.fire({
                title: 'Submit profile for approval?',
                text: 'Your Government ID documents will be sent to the AssuredRent Admin team for verification.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, submit',
                cancelButtonText: 'Review again',
                reverseButtons: true
            }).then(function (res) {
                if (res.isConfirmed) {
                    form.dataset.confirmed = '1';
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>Submitting…';
                    form.submit();
                }
            });
        });
    }
});
</script>
@endpush
