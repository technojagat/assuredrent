@extends('layouts.admin')

@section('title', 'My Tickets')

@section('content')
@php
    // add/update by tanmay das 19-10-26: "Raise New Ticket" and "View" open popups on this page instead of the old
    // tickets/create and tickets/{id} pages (those URLs now redirect here and open the right popup).
    $rtErrors = $errors->getBag('raiseTicket');
    $openNew = !$hasOpenTicket && ($rtErrors->any() || request()->boolean('new'));
@endphp
<div class="card shadow-sm">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h4 class="mb-0">
            <i class="fas fa-ticket-alt mr-2"></i>
            My Support Tickets
        </h4>

        @if(!$hasOpenTicket)
            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#raiseTicketModal">
                <i class="fas fa-plus mr-1"></i> Raise New Ticket
            </button>
        @else
            <span class="badge badge-warning p-2">
                <i class="fas fa-exclamation-triangle mr-1"></i> You have an open ticket
            </span>
        @endif
    </div>

    <div class="card-body">
        @if($tickets->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Ticket #</th>
                            <th>Issue Type</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($tickets as $ticket)
                            <tr>
                                <td>
                                    <span class="font-weight-bold">{{ $ticket->ticket_number }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-info">{{ $ticket->issue_type }}</span>
                                </td>
                                <td>
                                    {{ Str::limit($ticket->description, 50) }}
                                </td>
                                <td>
                                    @if($ticket->status === 'open')
                                        <span class="badge badge-warning">Open</span>
                                    @else
                                        <span class="badge badge-success">Closed</span>
                                    @endif
                                </td>
                                <td>{{ $ticket->created_at->format('d M Y') }}</td>
                                <td class="text-right">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#ticketModal{{ $ticket->id }}">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $tickets->links('pagination::bootstrap-4') }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-ticket-alt fa-4x text-muted mb-3"></i>
                <h5>No tickets found</h5>
                <p class="text-muted">You haven't raised any support tickets yet.</p>
                @if(!$hasOpenTicket)
                    <button type="button" class="btn btn-primary mt-2" data-toggle="modal" data-target="#raiseTicketModal">
                        Raise a Ticket
                    </button>
                @endif
            </div>
        @endif
    </div>
</div>

{{-- add/update by tanmay das 19-10-26: one details popup per ticket (+ the ?open= one when it is on another page) --}}
@foreach($tickets as $ticket)
    @include('tickets.partials.detail-modal', ['ticket' => $ticket])
@endforeach
@if($openTicket)
    @include('tickets.partials.detail-modal', ['ticket' => $openTicket])
@endif

{{-- add/update by tanmay das 19-10-26: "Raise New Ticket" popup -- same fields and rules as the old tickets/create page.
     Validation errors come back in the "raiseTicket" bag and reopen it with the typed values. --}}
@if(!$hasOpenTicket)
<div class="modal fade" id="raiseTicketModal" tabindex="-1" role="dialog" aria-labelledby="raiseTicketModalTitle" aria-hidden="true"
     data-reopen="{{ $openNew ? '1' : '0' }}">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <form action="{{ route('tickets.store') }}" method="POST" enctype="multipart/form-data" id="raiseTicketForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="raiseTicketModalTitle"><i class="fas fa-ticket-alt mr-1" aria-hidden="true"></i> Raise a Support Ticket</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    @if($rtErrors->any())
                        <div class="alert alert-danger py-2">Please fix the highlighted fields.</div>
                    @endif

                    <div class="form-group">
                        <label for="rt-issue-type" class="font-weight-bold">Issue Type <span class="text-danger">*</span></label>
                        <select id="rt-issue-type" name="issue_type" class="form-control {{ $rtErrors->has('issue_type') ? 'is-invalid' : '' }}" required>
                            <option value="">Select issue type</option>
                            @foreach($issueTypes as $value => $label)
                                <option value="{{ $value }}" {{ old('issue_type') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @if($rtErrors->has('issue_type'))<div class="invalid-feedback">{{ $rtErrors->first('issue_type') }}</div>@endif
                    </div>

                    <div class="form-group">
                        <label for="rt-description" class="font-weight-bold">Description <span class="text-danger">*</span></label>
                        <textarea id="rt-description" name="description" rows="5" minlength="50" maxlength="500" required
                                  aria-describedby="rt-description-count"
                                  placeholder="Describe the issue in detail (50 to 500 characters)"
                                  class="form-control {{ $rtErrors->has('description') ? 'is-invalid' : '' }}">{{ old('description') }}</textarea>
                        <small id="rt-description-count" class="form-text text-muted">
                            <span id="rt-char-count">{{ mb_strlen((string) old('description')) }}</span> characters | Minimum 50, Maximum 500
                        </small>
                        @if($rtErrors->has('description'))<div class="invalid-feedback d-block">{{ $rtErrors->first('description') }}</div>@endif
                    </div>

                    <div class="form-group mb-0">
                        <label for="rt-document" class="font-weight-bold">Supporting Document <span class="text-muted font-weight-normal">(optional)</span></label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input {{ $rtErrors->has('document') ? 'is-invalid' : '' }}" id="rt-document"
                                   name="document" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="rt-document-help">
                            <label class="custom-file-label" for="rt-document" id="rt-document-name">Choose a file…</label>
                        </div>
                        <small id="rt-document-help" class="form-text text-muted">PDF, JPG or PNG, up to 10 MB. You can raise one ticket at a time.</small>
                        @if($rtErrors->has('document'))<div class="invalid-feedback d-block">{{ $rtErrors->first('document') }}</div>@endif
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="raiseTicketSubmit"><i class="fas fa-paper-plane mr-1" aria-hidden="true"></i> Submit Ticket</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
// add/update by tanmay das 19-10-26: character counter, file name, no double submit, and opening a popup from
// ?new=1 / a validation error (raise form) or ?open=<id> (ticket details)
(function () {
    var desc = document.getElementById('rt-description'), count = document.getElementById('rt-char-count');
    function paint() {
        if (!desc || !count) return;
        var len = desc.value.length;
        count.textContent = len;
        count.style.color = (len > 0 && len < 50) || len > 500 ? '#c62828' : '';
    }
    if (desc) { desc.addEventListener('input', paint); paint(); }

    var file = document.getElementById('rt-document'), name = document.getElementById('rt-document-name');
    if (file && name) file.addEventListener('change', function () {
        var f = file.files && file.files[0];
        name.textContent = f ? f.name + ' (' + Math.max(1, Math.round(f.size / 1024)) + ' KB)' : 'Choose a file…';
    });

    var form = document.getElementById('raiseTicketForm'), btn = document.getElementById('raiseTicketSubmit');
    if (form && btn) form.addEventListener('submit', function () {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1" aria-hidden="true"></i> Submitting...';
    });

    if (!window.jQuery || !jQuery.fn.modal) return;
    var raise = document.getElementById('raiseTicketModal');
    if (raise && raise.getAttribute('data-reopen') === '1') { jQuery(raise).modal('show'); return; }
    var open = new URLSearchParams(location.search).get('open');
    var el = open && /^\d+$/.test(open) && document.getElementById('ticketModal' + open);
    if (el) jQuery(el).modal('show');
})();
</script>
@endpush
