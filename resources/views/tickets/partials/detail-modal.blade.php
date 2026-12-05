{{-- add/update by tanmay das 19-10-26: one ticket's details in a popup on tickets/index -- the same content as the old
     tickets/show page (issue type, status, created by/date, ticket #, closed date, description, document, admin reply).
     Expects $ticket. --}}
@php $tkOpen = $ticket->status === 'open'; @endphp
<div class="modal fade" id="ticketModal{{ $ticket->id }}" tabindex="-1" role="dialog" aria-labelledby="ticketModal{{ $ticket->id }}Title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ticketModal{{ $ticket->id }}Title">
                    <i class="fas fa-ticket-alt mr-1" aria-hidden="true"></i> Ticket #{{ $ticket->ticket_number }}
                    <span class="badge badge-{{ $tkOpen ? 'warning' : 'success' }} ml-1">{{ $tkOpen ? 'Open' : 'Closed' }}</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-sm table-kv mb-3">
                            <tbody>
                                <tr><th style="width:40%">Issue Type</th><td>{{ $ticket->issue_type }}</td></tr>
                                <tr><th>Status</th><td><span class="badge badge-{{ $tkOpen ? 'warning' : 'success' }}">{{ $tkOpen ? 'Open' : 'Closed' }}</span></td></tr>
                                <tr><th>Created By</th><td>{{ $ticket->user->name ?? '—' }}
                                    <span class="badge badge-{{ $ticket->user_role === 'landlord' ? 'info' : 'primary' }} ml-1">{{ ucfirst($ticket->user_role) }}</span></td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-sm table-kv mb-3">
                            <tbody>
                                <tr><th style="width:40%">Created</th><td>{{ $ticket->created_at->format('d M Y, h:i A') }}</td></tr>
                                <tr><th>Ticket #</th><td>{{ $ticket->ticket_number }}</td></tr>
                                @if($ticket->replied_at)
                                    <tr><th>Closed</th><td>{{ $ticket->replied_at->format('d M Y, h:i A') }}</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                <h6 class="font-weight-bold"><i class="fas fa-comment mr-1" aria-hidden="true"></i> Description</h6>
                <div class="border rounded p-3 mb-3" style="white-space: pre-line;">{{ $ticket->description }}</div>

                @if (\App\Support\StoredFile::exists($ticket->document_path))
                    <h6 class="font-weight-bold"><i class="fas fa-file mr-1" aria-hidden="true"></i> Supporting Document</h6>
                    <p class="mb-3">
                        <a href="{{ asset('public/' . $ticket->document_path) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-external-link-alt mr-1" aria-hidden="true"></i> View Document
                        </a>
                    </p>
                @endif

                @if($ticket->admin_reply)
                    <h6 class="font-weight-bold"><i class="fas fa-reply mr-1 text-success" aria-hidden="true"></i> Admin Reply</h6>
                    <div class="border rounded p-3" style="background-color: #d4edda;">
                        <div class="mb-2">
                            <span class="badge badge-success">Closed by Admin</span>
                            @if($ticket->replied_at)<small class="text-muted ml-2">{{ $ticket->replied_at->format('d M Y, h:i A') }}</small>@endif
                        </div>
                        <div style="white-space: pre-line;">{{ $ticket->admin_reply }}</div>
                    </div>
                @elseif($tkOpen)
                    <p class="text-muted mb-0"><i class="far fa-clock mr-1" aria-hidden="true"></i> Waiting for an admin to reply. You will be emailed when it is answered.</p>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
