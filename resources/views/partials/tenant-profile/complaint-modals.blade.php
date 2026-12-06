{{-- add/update by tanmay das 24-10-26: read-only details popup for each complaint listed by
     partials/tenant-profile/complaints -- laid out like the landlord's "Your Complaint" popup: one 4-column table
     (Complaint ID / Filed On / Filed By | Property / Application # / Document), a Remark row when given, and the tinted
     Admin Response block. Include it OUTSIDE the page's tab panes. Expects $tenantComplaints. --}}
@once
    @push('styles')
        <style>
            .cp-one-table { table-layout: fixed; border: 1px solid #e2e8f0; }
            .cp-one-table thead th { background: #eef2f7 !important; color: #1C2E4A; font-size: 1rem; font-weight: 700;
                border-bottom: 1px solid #e2e8f0; padding: .6rem .75rem; }
            .cp-one-table tbody th { width: 18%; background: #f7f9fc; color: #475569; font-weight: 600; }
            .cp-one-table tbody td { width: 32%; color: #0f172a; font-weight: 500; overflow-wrap: anywhere; }
            .cp-one-table th, .cp-one-table td { padding: .6rem .75rem; vertical-align: middle; }
            .cp-one-table .cp-split { border-left: 2px solid #cbd5e1; }
            .tc-detail-modal .cp-admin-response { margin-top: 1rem; border: 1px solid; border-left-width: 4px; border-radius: .5rem; padding: .65rem .75rem .5rem; }
            .tc-detail-modal .cp-admin-title { font-size: 1rem; font-weight: 700; margin-bottom: .4rem; }
            .tc-detail-modal .cp-admin-table { background: transparent; }
            .tc-detail-modal .cp-admin-table thead th { background: transparent !important; border-top: 0; border-bottom: 1px solid rgba(15, 23, 42, .12);
                font-size: 13px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .04em; padding: .35rem .6rem; }
            .tc-detail-modal .cp-admin-table td { border-top: 0; padding: .55rem .6rem; color: #0f172a; font-weight: 500; vertical-align: top; }
            .tc-detail-modal .cp-admin-rejected { background: #fdf2f2; border-color: #f5c2c2; border-left-color: #c62828; }
            .tc-detail-modal .cp-admin-rejected .cp-admin-title { color: #a61b1b; }
            .tc-detail-modal .cp-admin-approved { background: #eefaf3; border-color: #bfe6cf; border-left-color: #1b8a4c; }
            .tc-detail-modal .cp-admin-approved .cp-admin-title { color: #146c3b; }
            .tc-detail-modal .cp-admin-pending { background: #fff8e6; border-color: #f3dc9b; border-left-color: #b7791f; }
            .tc-detail-modal .cp-admin-pending .cp-admin-title { color: #8a5a12; }
            .tc-detail-modal .cp-admin-wait { margin-left: .5rem; font-size: 13px; color: #8a5a12; font-weight: 600; }
        </style>
    @endpush
@endonce
@foreach ($tenantComplaints as $tc)
    @php
        $tcStatus = strtolower((string) ($tc->status ?: 'pending'));
        $tcBadge = $tcStatus === 'approved' ? 'success' : ($tcStatus === 'rejected' ? 'danger' : 'warning');
        $tcDate = $tc->complaint_date ?: $tc->created_at;
        $tcMine = (int) $tc->landlord_id === (int) auth()->id();
        $tcDecidedOn = $tcStatus !== 'pending' ? $tc->updated_at : null;
        $tcLeft = [
            'Complaint ID' => e($tc->complaint_id ?: '#' . $tc->id),
            'Filed On' => $tcDate ? \Illuminate\Support\Carbon::parse($tcDate)->format('d M Y') : '—',
            'Filed By' => e(optional($tc->landlord)->name ?? '—') . ($tcMine ? ' <span class="text-success small">(you)</span>' : ''),
        ];
        $tcRight = [
            'Property' => $tc->property
                ? '<span class="property-name">' . e($tc->property->property_title) . '</span>'
                  . ($tc->property->property_identifier ? '<small class="d-block text-muted">' . e($tc->property->property_identifier) . '</small>' : '')
                : '—',
            'Application #' => $tc->application?->application_id
                ? '<span class="application-no">' . e($tc->application->application_id) . '</span>' : '—',
            // new tab, not data-doc-preview: that viewer is itself a modal, and Bootstrap 4 can't stack two
            'Document' => \App\Support\StoredFile::exists($tc->document_path)
                ? '<a href="' . e(asset('public/' . $tc->document_path)) . '" target="_blank" rel="noopener"'
                  . ' class="btn btn-sm btn-outline-info" aria-label="View complaint document (opens in a new tab)">'
                  . '<i class="fas fa-eye mr-1" aria-hidden="true"></i> View</a>'
                : ($tc->document_path ? '<span class="text-muted">File not available</span>' : '—'),
        ];
        $tcRows = max(count($tcLeft), count($tcRight));
        $tcL = array_pad(array_map(null, array_keys($tcLeft), array_values($tcLeft)), $tcRows, [null, null]);
        $tcR = array_pad(array_map(null, array_keys($tcRight), array_values($tcRight)), $tcRows, [null, null]);
    @endphp
    <div class="modal fade tc-detail-modal" id="tenantComplaintModal{{ $tc->id }}" tabindex="-1" role="dialog"
         aria-labelledby="tenantComplaintModalTitle{{ $tc->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tenantComplaintModalTitle{{ $tc->id }}">
                        <i class="fas fa-exclamation-triangle text-danger mr-1" aria-hidden="true"></i>
                        Complaint Details
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-sm cp-one-table mb-0">
                            <thead>
                                <tr>
                                    <th scope="colgroup" colspan="2"><i class="fas fa-file-alt mr-1" aria-hidden="true"></i> Complaint</th>
                                    <th scope="colgroup" colspan="2" class="cp-split"><i class="fas fa-home mr-1" aria-hidden="true"></i> Tenancy</th>
                                </tr>
                            </thead>
                            <tbody>
                                @for ($r = 0; $r < $tcRows; $r++)
                                    <tr>
                                        @if ($tcL[$r][0] !== null)
                                            <th scope="row">{{ $tcL[$r][0] }}</th><td>{!! $tcL[$r][1] !!}</td>
                                        @else
                                            <th></th><td></td>
                                        @endif
                                        @if ($tcR[$r][0] !== null)
                                            <th scope="row" class="cp-split">{{ $tcR[$r][0] }}</th><td>{!! $tcR[$r][1] !!}</td>
                                        @else
                                            <th class="cp-split"></th><td></td>
                                        @endif
                                    </tr>
                                @endfor
                                @if (trim((string) $tc->remark) !== '')
                                    <tr>
                                        <th scope="row">Remark</th>
                                        <td colspan="3" style="white-space: pre-line;">{{ $tc->remark }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                    <section class="cp-admin-response cp-admin-{{ $tcStatus }}" aria-labelledby="tcAdminResponseTitle{{ $tc->id }}">
                        <h6 class="cp-admin-title" id="tcAdminResponseTitle{{ $tc->id }}">
                            <i class="fas fa-user-shield mr-1" aria-hidden="true"></i> Admin Response
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-sm cp-admin-table mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col" style="width:22%">Status</th>
                                        @if ($tcStatus === 'rejected')
                                            <th scope="col">Reject Reason</th>
                                        @endif
                                        @if ($tcDecidedOn)
                                            <th scope="col" style="width:22%">{{ $tcStatus === 'rejected' ? 'Rejected On' : 'Approved On' }}</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <span class="badge badge-{{ $tcBadge }}">{{ ucfirst($tcStatus) }}</span>
                                            @if ($tcStatus === 'pending')<span class="cp-admin-wait">Awaiting admin review</span>@endif
                                        </td>
                                        @if ($tcStatus === 'rejected')
                                            <td style="white-space: pre-line;">{{ $tc->reject_reason ?: '—' }}</td>
                                        @endif
                                        @if ($tcDecidedOn)
                                            <td>{{ \Illuminate\Support\Carbon::parse($tcDecidedOn)->format('d M Y') }}</td>
                                        @endif
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
@endforeach
