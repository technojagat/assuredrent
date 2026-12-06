{{-- add/update by tanmay das 19-10-26: complaint details + Approve / Reject in a popup on the complaints list, instead
     of the separate admin/complaints/{tenant|landlord}/show page. Shared by both lists.
     Expects: $complaint (tenant, landlord, property, application loaded), $type ('tenant' = against a tenant, filed by
     the landlord | 'landlord' = against a landlord, filed by the tenant), $returnTab (the list tab to come back to).
     Approve / Reject open inline steps inside this popup -- Bootstrap 4 can't stack a second modal on top of it. --}}
@php
    $cmpStatus = strtolower((string) ($complaint->status ?: 'pending'));
    $cmpBadge = $cmpStatus === 'approved' ? 'success' : ($cmpStatus === 'rejected' ? 'danger' : 'warning');
    $cmpRaw = $complaint->complaint_date ?? $complaint->created_at;
    $cmpDate = $cmpRaw ? \Illuminate\Support\Carbon::parse($cmpRaw)->format('d M Y') : '—';
    $cmpId = 'complaintModal' . $complaint->id;
    $cmpAgainst = $type === 'tenant' ? 'Tenant' : 'Landlord';
    $cmpFiledBy = $type === 'tenant' ? 'Landlord' : 'Tenant';
    $cmpTenant = $complaint->tenant;
    $cmpLandlord = $complaint->landlord;
@endphp
<div class="modal fade complaint-modal" id="{{ $cmpId }}" tabindex="-1" role="dialog" aria-labelledby="{{ $cmpId }}Title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $cmpId }}Title">
                    <i class="fas fa-file-alt mr-1" aria-hidden="true"></i> Complaint against {{ $cmpAgainst }}
                    <span class="badge badge-dark ml-1"><i class="fas fa-hashtag" aria-hidden="true"></i> {{ $complaint->complaint_id ?: '—' }}</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>

            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3 mb-md-0">
                        <h6 class="cmp-section-title"><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i> Complaint</h6>
                        <table class="table table-sm table-kv mb-3">
                            <tbody>
                                <tr><th style="width:38%">Filed On</th><td>{{ $cmpDate }}</td></tr>
                                <tr><th>Status</th><td><span class="badge badge-{{ $cmpBadge }}">{{ ucfirst($cmpStatus) }}</span></td></tr>
                                @if ($cmpStatus === 'rejected' && $complaint->reject_reason)
                                    <tr><th>Reject Reason</th><td style="white-space: pre-line;">{{ $complaint->reject_reason }}</td></tr>
                                @endif
                                <tr><th>Document</th><td>
                                    @if (\App\Support\StoredFile::exists($complaint->document_path))
                                        <a href="{{ asset('public/' . $complaint->document_path) }}" target="_blank" rel="noopener">
                                            <i class="fas fa-file-pdf mr-1" aria-hidden="true"></i> View document
                                        </a>
                                    @else
                                        —
                                    @endif
                                </td></tr>
                            </tbody>
                        </table>
                        <div class="border rounded p-3 bg-light">
                            <h6 class="mb-2"><i class="fas fa-comment mr-1" aria-hidden="true"></i> Remark</h6>
                            <div style="white-space: pre-line;">{{ $complaint->remark ?: '—' }}</div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <h6 class="cmp-section-title"><i class="fas fa-users mr-1" aria-hidden="true"></i> Parties</h6>
                        <table class="table table-sm table-kv mb-0">
                            <tbody>
                                <tr><th style="width:38%">Filed By</th><td>{{ $cmpFiledBy }}</td></tr>
                                <tr><th>Tenant</th><td>{{ $cmpTenant->name ?? '—' }}
                                    @if (!empty($cmpTenant->tenant_id))<small class="text-muted d-block">{{ $cmpTenant->tenant_id }}</small>@endif</td></tr>
                                <tr><th>Landlord</th><td>{{ $cmpLandlord->name ?? '—' }}
                                    @if (!empty($cmpLandlord->landlord_id))<small class="text-muted d-block">{{ $cmpLandlord->landlord_id }}</small>@endif</td></tr>
                                <tr><th>Application</th><td>
                                    @if ($complaint->application)<span class="application-no">{{ $complaint->application->application_id }}</span>@else — @endif</td></tr>
                                <tr><th>Property</th><td>
                                    @if ($complaint->property)<span class="property-name">{{ $complaint->property->property_title ?? $complaint->property->title ?? '—' }}</span>
                                        {{-- add/update by tanmay das 19-10-26: property ID under the name, like the tenant/landlord IDs --}}
                                        @if (!empty($complaint->property->property_identifier))<small class="text-muted d-block">{{ $complaint->property->property_identifier }}</small>@endif
                                    @else — @endif</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($cmpStatus === 'pending')
                    {{-- inline steps, shown by the footer buttons --}}
                    <div class="cmp-step mt-3" data-step="approve" hidden>
                        <form method="POST" action="{{ route('admin.complaints.' . $type . '.approve', $complaint) }}" class="cmp-form">
                            @csrf
                            <input type="hidden" name="return_tab" value="{{ $returnTab }}">
                            <div class="alert alert-success mb-0 d-flex flex-wrap align-items-center cmp-confirm">
                                <span class="mr-auto"><i class="fas fa-check-circle mr-1" aria-hidden="true"></i>
                                    Approve this complaint? It becomes visible to other users, and the {{ strtolower($cmpFiledBy) }} who filed it is emailed.</span>
                                <span class="mt-2 mt-md-0">
                                    <button type="button" class="btn btn-light btn-sm cmp-cancel">Cancel</button>
                                    <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check mr-1" aria-hidden="true"></i> Yes, approve</button>
                                </span>
                            </div>
                        </form>
                    </div>
                    <div class="cmp-step mt-3" data-step="reject" hidden>
                        <form method="POST" action="{{ route('admin.complaints.' . $type . '.reject', $complaint) }}" class="cmp-form">
                            @csrf
                            <input type="hidden" name="return_tab" value="{{ $returnTab }}">
                            <div class="border border-danger rounded p-3">
                                <label for="{{ $cmpId }}Reason" class="font-weight-bold">Reject Reason <span class="text-muted font-weight-normal">(optional)</span></label>
                                <textarea id="{{ $cmpId }}Reason" class="form-control" name="reject_reason" rows="3" maxlength="2000"
                                          placeholder="Shown to the {{ strtolower($cmpFiledBy) }} in the email and on their complaint"></textarea>
                                <div class="text-right mt-2">
                                    <button type="button" class="btn btn-light btn-sm cmp-cancel">Cancel</button>
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-times mr-1" aria-hidden="true"></i> Reject complaint</button>
                                </div>
                            </div>
                        </form>
                    </div>
                @endif
            </div>

            <div class="modal-footer">
                @if ($cmpStatus === 'pending')
                    <button type="button" class="btn btn-success cmp-show" data-show="approve"><i class="fas fa-check mr-1" aria-hidden="true"></i> Approve</button>
                    <button type="button" class="btn btn-danger cmp-show" data-show="reject"><i class="fas fa-times mr-1" aria-hidden="true"></i> Reject</button>
                    <button type="button" class="btn btn-light ml-auto" data-dismiss="modal">Close</button>
                @else
                    <span class="text-muted mr-auto">This complaint has been {{ $cmpStatus }}.</span>
                    <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
                @endif
            </div>
        </div>
    </div>
</div>

@once
    @push('styles')
        <style>
            .complaint-modal .cmp-section-title { font-size: 1rem; font-weight: 700; margin-bottom: .5rem; }
        </style>
    @endpush
    @push('scripts')
        <script>
            // add/update by tanmay das 19-10-26: Approve / Reject steps inside the complaint popup, opening a popup
            // from ?open=<id> (old detail URLs redirect here), and no double submit
            (function () {
                function showStep(modal, step) {
                    modal.querySelectorAll('.cmp-step').forEach(function (el) { el.hidden = el.getAttribute('data-step') !== step; });
                    modal.querySelectorAll('.cmp-show').forEach(function (b) { b.hidden = !!step; });
                    var target = step && modal.querySelector('.cmp-step[data-step="' + step + '"]');
                    if (target) { var f = target.querySelector('textarea, button[type="submit"]'); if (f) f.focus(); }
                }
                document.addEventListener('click', function (e) {
                    var show = e.target.closest('.complaint-modal .cmp-show');
                    if (show) { showStep(show.closest('.complaint-modal'), show.getAttribute('data-show')); return; }
                    var cancel = e.target.closest('.complaint-modal .cmp-cancel');
                    if (cancel) showStep(cancel.closest('.complaint-modal'), null);
                });
                document.addEventListener('submit', function (e) {
                    if (!e.target.matches('.complaint-modal .cmp-form')) return;
                    var btn = e.target.querySelector('button[type="submit"]');
                    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Saving...'; }
                });
                if (window.jQuery) {
                    // closing the popup resets it to the details view
                    jQuery(document).on('hidden.bs.modal', '.complaint-modal', function () { showStep(this, null); });
                    var open = new URLSearchParams(location.search).get('open');
                    var el = open && /^\d+$/.test(open) && document.getElementById('complaintModal' + open);
                    if (el) jQuery(el).modal('show');
                }
            })();
        </script>
    @endpush
@endonce
