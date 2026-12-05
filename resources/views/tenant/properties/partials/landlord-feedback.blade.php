{{-- add/update by tanmay das 19-10-26: tenant rates / files a complaint about the landlord in popups on the property
     page's Landlord tab, instead of the old tenant/applications/{app}/rate-landlord and .../complaints/create pages
     (same as the landlord side on landlord/applications/{id}). Only rendered for the tenant whose application for this
     property is Approved. Two parts: the buttons (section = 'buttons') go inside the Landlord tab; the popups
     (section = 'modals') go outside every tab pane, since a modal inside a hidden pane can't show.
     Expects: $section, $feedbackApp, $feedbackOpen, $feedbackOpensAt, $myLandlordRating, $myLandlordComplaint,
     $property, $landlordSafe. --}}
@php
    $fbLabels = [1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very Good', 5 => 'Excellent'];
    $fbSummary = [
        'Landlord'      => e($landlordSafe['name']),
        'Property'      => '<span class="property-name">' . e($property->property_title) . '</span>'
                           . ($property->property_identifier ? '<small class="text-muted d-block">' . e($property->property_identifier) . '</small>' : ''),
        'Application #' => '<span class="application-no">' . e($feedbackApp->application_id) . '</span>',
        'Final Move-in' => e(optional($feedbackApp->final_move_on_date)->format('d M Y') ?? '—'),
    ];
@endphp

@if ($section === 'buttons')
    <div class="landlord-feedback mt-3 pt-3 border-top">
        <h6 class="font-weight-bold mb-1"><i class="fas fa-star text-warning mr-1" aria-hidden="true"></i> Your Review of This Landlord</h6>
        @if ($myLandlordRating || $myLandlordComplaint || $feedbackOpen)
            <p class="small text-muted mb-2">Rate your landlord or report a problem for this rental. You can do each once.</p>
            <div class="d-flex flex-wrap" style="gap:.5rem;">
                @if ($myLandlordRating)
                    <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#rateLandlordModal">
                        <i class="fas fa-star mr-1" aria-hidden="true"></i> View Your Rating ({{ (int) $myLandlordRating->rating }}/5)
                    </button>
                @elseif ($feedbackOpen)
                    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#rateLandlordModal">
                        <i class="fas fa-star mr-1" aria-hidden="true"></i> Rate Landlord
                    </button>
                @endif
                @if ($myLandlordComplaint)
                    <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#complaintLandlordModal">
                        <i class="fas fa-file-alt mr-1" aria-hidden="true"></i> View Complaint ({{ ucfirst(strtolower((string) ($myLandlordComplaint->status ?: 'pending'))) }})
                    </button>
                @elseif ($feedbackOpen)
                    <button type="button" class="btn btn-sm btn-outline-danger" data-toggle="modal" data-target="#complaintLandlordModal">
                        <i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i> File Complaint
                    </button>
                @endif
            </div>
        @elseif ($feedbackOpensAt)
            <p class="small text-muted mb-0"><i class="far fa-clock mr-1" aria-hidden="true"></i>
                You can rate or file a complaint about this landlord from {{ $feedbackOpensAt->format('d M Y') }}
                ({{ \App\Support\Settings::feedbackWaitMonths() }} month(s) after your final move-in date).</p>
        @else
            <p class="small text-muted mb-0"><i class="far fa-clock mr-1" aria-hidden="true"></i>
                You can rate or file a complaint once your final move-in date is set and the waiting period has passed.</p>
        @endif
    </div>
@endif

@if ($section === 'modals')
    {{-- ===================== Rate Landlord ===================== --}}
    @if ($myLandlordRating || $feedbackOpen)
        @php
            $rlErrors = $errors->getBag('rateLandlord');
            $rlOld = (int) old('rating', 5);
            $rlOld = ($rlOld >= 1 && $rlOld <= 5) ? $rlOld : 5;
        @endphp
        <div class="modal fade fb-modal" id="rateLandlordModal" tabindex="-1" role="dialog" aria-labelledby="rateLandlordModalTitle"
             aria-hidden="true" data-reopen="{{ $rlErrors->any() ? '1' : '0' }}">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="rateLandlordModalTitle"><i class="fas fa-star text-warning mr-1" aria-hidden="true"></i>
                            {{ $myLandlordRating ? 'Your Rating' : 'Rate Landlord' }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    @if ($myLandlordRating)
                        @php $rlDate = $myLandlordRating->rated_at ?: $myLandlordRating->created_at; @endphp
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <h6 class="fb-title"><i class="fas fa-user-tie mr-1" aria-hidden="true"></i> Landlord Details</h6>
                                    <table class="table table-sm table-kv mb-0"><tbody>
                                        @foreach ($fbSummary as $k => $v)<tr><th style="width:40%">{{ $k }}</th><td>{!! $v !!}</td></tr>@endforeach
                                    </tbody></table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fb-title"><i class="fas fa-star-half-alt mr-1" aria-hidden="true"></i> Rating Details</h6>
                                    <table class="table table-sm table-kv mb-3"><tbody>
                                        <tr><th style="width:40%">Rated Date</th><td>{{ $rlDate ? \Illuminate\Support\Carbon::parse($rlDate)->format('d M Y') : '—' }}</td></tr>
                                        <tr><th>Rating</th><td>
                                            <span class="fb-static-stars" role="img" aria-label="{{ (int) $myLandlordRating->rating }} out of 5 stars">
                                                @for ($i = 1; $i <= 5; $i++)<i class="{{ $i <= (int) $myLandlordRating->rating ? 'fas' : 'far' }} fa-star" aria-hidden="true"></i>@endfor
                                            </span>
                                            <strong class="ml-1">{{ (int) $myLandlordRating->rating }}/5</strong>
                                            <small class="text-muted d-block">{{ $fbLabels[(int) $myLandlordRating->rating] ?? '' }}</small>
                                        </td></tr>
                                    </tbody></table>
                                    <div class="border rounded p-3 bg-light">
                                        <h6 class="mb-2"><i class="fas fa-comment mr-1" aria-hidden="true"></i> Comment</h6>
                                        <div style="white-space: pre-line;">{{ $myLandlordRating->comment ?: '—' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Close</button></div>
                    @else
                        <form action="{{ route('tenant.rate-landlord.store', $feedbackApp) }}" method="POST" class="fb-form">
                            @csrf
                            <input type="hidden" name="from" value="property">
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-5 mb-3 mb-md-0">
                                        <h6 class="fb-title"><i class="fas fa-user-tie mr-1" aria-hidden="true"></i> Landlord Details</h6>
                                        <table class="table table-sm table-kv mb-0"><tbody>
                                            @foreach ($fbSummary as $k => $v)<tr><th style="width:45%">{{ $k }}</th><td>{!! $v !!}</td></tr>@endforeach
                                        </tbody></table>
                                    </div>
                                    <div class="col-md-7">
                                        <fieldset class="form-group">
                                            <legend class="fb-title">Rating <span class="text-danger">*</span></legend>
                                            <div class="fb-stars" role="radiogroup" aria-label="Rate this landlord">
                                                @for ($i = 5; $i >= 1; $i--)
                                                    <input type="radio" id="rl-star{{ $i }}" name="rating" value="{{ $i }}" {{ $rlOld === $i ? 'checked' : '' }}>
                                                    <label for="rl-star{{ $i }}" aria-label="{{ $i }} star{{ $i > 1 ? 's' : '' }} - {{ $fbLabels[$i] }}"><i class="fas fa-star" aria-hidden="true"></i></label>
                                                @endfor
                                            </div>
                                            <small id="rl-rating-help" class="text-muted d-block mt-1" aria-live="polite">{{ $fbLabels[$rlOld] }} &mdash; {{ $rlOld }} star{{ $rlOld > 1 ? 's' : '' }} selected</small>
                                            @if ($rlErrors->has('rating'))<small class="text-danger d-block">{{ $rlErrors->first('rating') }}</small>@endif
                                        </fieldset>
                                        <div class="form-group mb-0">
                                            <label for="rl-comment" class="font-weight-bold">Comment <span class="text-muted font-weight-normal">(optional)</span></label>
                                            <textarea id="rl-comment" name="comment" rows="4" maxlength="2000" placeholder="How was renting from this landlord?"
                                                      class="form-control {{ $rlErrors->has('comment') ? 'is-invalid' : '' }}">{{ old('comment') }}</textarea>
                                            <small class="text-muted">Up to 2000 characters. The landlord is emailed when you submit, and a rating can't be changed afterwards.</small>
                                            @if ($rlErrors->has('comment'))<div class="invalid-feedback d-block">{{ $rlErrors->first('comment') }}</div>@endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1" aria-hidden="true"></i> Submit Rating</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ===================== File Complaint ===================== --}}
    @if ($myLandlordComplaint || $feedbackOpen)
        @php $clErrors = $errors->getBag('complaintLandlord'); @endphp
        <div class="modal fade fb-modal" id="complaintLandlordModal" tabindex="-1" role="dialog" aria-labelledby="complaintLandlordModalTitle"
             aria-hidden="true" data-reopen="{{ $clErrors->any() ? '1' : '0' }}">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="complaintLandlordModalTitle"><i class="fas fa-exclamation-triangle text-danger mr-1" aria-hidden="true"></i>
                            {{ $myLandlordComplaint ? 'Your Complaint' : 'File a Complaint' }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    @if ($myLandlordComplaint)
                        @php
                            $clStatus = strtolower((string) ($myLandlordComplaint->status ?: 'pending'));
                            $clBadge = $clStatus === 'approved' ? 'success' : ($clStatus === 'rejected' ? 'danger' : 'warning');
                            $clNote = [
                                'pending'  => 'An admin is reviewing this complaint. You will be emailed when it is approved or rejected.',
                                'approved' => 'Approved by an admin. It is now shown to other tenants who view this landlord\'s property.',
                                'rejected' => 'Rejected by an admin. It is not shown to other tenants.',
                            ][$clStatus] ?? '';
                            $clDate = $myLandlordComplaint->complaint_date ?: $myLandlordComplaint->created_at;
                        @endphp
                        <div class="modal-body">
                            <div class="row">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <h6 class="fb-title"><i class="fas fa-user-tie mr-1" aria-hidden="true"></i> Landlord Details</h6>
                                    <table class="table table-sm table-kv mb-0"><tbody>
                                        @foreach ($fbSummary as $k => $v)<tr><th style="width:40%">{{ $k }}</th><td>{!! $v !!}</td></tr>@endforeach
                                    </tbody></table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fb-title"><i class="fas fa-file-alt mr-1" aria-hidden="true"></i> Complaint Details</h6>
                                    <table class="table table-sm table-kv mb-3"><tbody>
                                        <tr><th style="width:40%">Complaint ID</th><td>{{ $myLandlordComplaint->complaint_id ?: '—' }}</td></tr>
                                        <tr><th>Filed On</th><td>{{ $clDate ? \Illuminate\Support\Carbon::parse($clDate)->format('d M Y') : '—' }}</td></tr>
                                        <tr><th>Status</th><td><span class="badge badge-{{ $clBadge }}">{{ ucfirst($clStatus) }}</span></td></tr>
                                        @if ($clStatus === 'rejected' && $myLandlordComplaint->reject_reason)
                                            <tr><th>Reject Reason</th><td style="white-space: pre-line;">{{ $myLandlordComplaint->reject_reason }}</td></tr>
                                        @endif
                                        <tr><th>Document</th><td>
                                            @if (\App\Support\StoredFile::exists($myLandlordComplaint->document_path))
                                                <a href="{{ asset('public/' . $myLandlordComplaint->document_path) }}" target="_blank" rel="noopener">
                                                    <i class="fas fa-file-pdf mr-1" aria-hidden="true"></i> View document</a>
                                            @else — @endif
                                        </td></tr>
                                    </tbody></table>
                                    @if ($clNote)<p class="small text-muted mb-2">{{ $clNote }}</p>@endif
                                    <div class="border rounded p-3 bg-light">
                                        <h6 class="mb-2"><i class="fas fa-comment mr-1" aria-hidden="true"></i> Remark</h6>
                                        <div style="white-space: pre-line;">{{ $myLandlordComplaint->remark ?: '—' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Close</button></div>
                    @else
                        <form action="{{ route('tenant.complaints.store', $feedbackApp) }}" method="POST" enctype="multipart/form-data" class="fb-form">
                            @csrf
                            <input type="hidden" name="from" value="property">
                            <div class="modal-body">
                                <div class="row">
                                    <div class="col-md-5 mb-3 mb-md-0">
                                        <h6 class="fb-title"><i class="fas fa-user-tie mr-1" aria-hidden="true"></i> Landlord Details</h6>
                                        <table class="table table-sm table-kv mb-0"><tbody>
                                            @foreach ($fbSummary as $k => $v)<tr><th style="width:45%">{{ $k }}</th><td>{!! $v !!}</td></tr>@endforeach
                                        </tbody></table>
                                    </div>
                                    <div class="col-md-7">
                                        <div class="form-group">
                                            <label for="cl-document" class="font-weight-bold">Supporting Document <span class="text-danger">*</span></label>
                                            <div class="custom-file">
                                                <input type="file" class="custom-file-input {{ $clErrors->has('document') ? 'is-invalid' : '' }}" id="cl-document"
                                                       name="document" accept=".pdf,application/pdf" required aria-describedby="cl-document-help">
                                                <label class="custom-file-label" for="cl-document" id="cl-document-name">Choose a PDF…</label>
                                            </div>
                                            <small id="cl-document-help" class="text-muted d-block mt-1">PDF only, up to 10 MB. Attach the evidence (e.g. messages, receipts, photos saved as PDF).</small>
                                            @if ($clErrors->has('document'))<div class="invalid-feedback d-block">{{ $clErrors->first('document') }}</div>@endif
                                        </div>
                                        <div class="form-group mb-0">
                                            <label for="cl-remark" class="font-weight-bold">Remark <span class="text-muted font-weight-normal">(optional)</span></label>
                                            <textarea id="cl-remark" name="remark" rows="5" maxlength="2000" placeholder="Describe the problem (up to 2000 characters)"
                                                      class="form-control {{ $clErrors->has('remark') ? 'is-invalid' : '' }}">{{ old('remark') }}</textarea>
                                            @if ($clErrors->has('remark'))<div class="invalid-feedback d-block">{{ $clErrors->first('remark') }}</div>@endif
                                        </div>
                                        <p class="small text-muted mt-2 mb-0"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>
                                            Your complaint stays <strong>Pending</strong> until an admin reviews it. Only approved complaints are shown to other tenants. You can file one complaint per rental.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger"><i class="fas fa-paper-plane mr-1" aria-hidden="true"></i> Submit Complaint</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @push('styles')
        <style>
            .fb-modal .fb-title { font-size: 1rem; font-weight: 700; margin-bottom: .5rem; }
            .fb-modal .fb-static-stars .fa-star { color: #f5b301; margin-right: 2px; }
            .fb-modal .fb-stars { display: inline-flex; flex-direction: row-reverse; gap: .4rem; }
            .fb-modal .fb-stars input { position: absolute !important; opacity: 0 !important; width: 1px; height: 1px; overflow: hidden; }
            .fb-modal .fb-stars label { cursor: pointer; font-size: 1.9rem; line-height: 1; color: #ced4da; margin: 0; transition: transform .08s ease, color .08s ease; }
            .fb-modal .fb-stars label:hover,
            .fb-modal .fb-stars label:hover ~ label,
            .fb-modal .fb-stars input:checked ~ label { color: #f5b301; }
            .fb-modal .fb-stars label:hover { transform: scale(1.08); }
            .fb-modal .fb-stars input:focus-visible + label { outline: 2px solid #13806b; outline-offset: 2px; border-radius: 4px; }
        </style>
    @endpush
    @push('scripts')
        <script>
            // star label, chosen file name, no double submit, reopen a popup after a validation error
            (function () {
                var labels = {1: 'Poor', 2: 'Fair', 3: 'Good', 4: 'Very Good', 5: 'Excellent'};
                var help = document.getElementById('rl-rating-help');
                document.addEventListener('change', function (e) {
                    if (e.target.name === 'rating' && e.target.closest('#rateLandlordModal') && help) {
                        var v = parseInt(e.target.value || '0', 10);
                        help.textContent = (labels[v] || '') + ' — ' + v + ' star' + (v > 1 ? 's' : '') + ' selected';
                    }
                    if (e.target.id === 'cl-document') {
                        var f = e.target.files && e.target.files[0];
                        document.getElementById('cl-document-name').textContent = f ? f.name + ' (' + Math.max(1, Math.round(f.size / 1024)) + ' KB)' : 'Choose a PDF…';
                    }
                });
                document.addEventListener('submit', function (e) {
                    if (!e.target.matches('.fb-modal .fb-form')) return;
                    var b = e.target.querySelector('button[type="submit"]');
                    if (b) { b.disabled = true; b.innerHTML = '<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Submitting...'; }
                });
                if (window.jQuery && jQuery.fn.modal) {
                    document.querySelectorAll('.fb-modal[data-reopen="1"]').forEach(function (m) { jQuery(m).modal('show'); });
                }
            })();
        </script>
    @endpush
@endif
