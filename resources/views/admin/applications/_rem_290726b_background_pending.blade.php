{{-- add/update by tanmay das 01-07-26 --}}
{{-- add/update by tanmay das 07-07-26 --}}
@extends('layouts.admin')

@section('title', 'Background Check — Pending List')

@push('styles')
<style>
    #markCheckedModal .modal-header.bg-success {
        background: #28a745 !important;
    }
    #markCheckedModal .modal-header,
    #markCheckedModal .modal-header .modal-title,
    #markCheckedModal .modal-header .close {
        color: #fff !important;
    }
    #markCheckedModal .modal-header .close {
        opacity: 1;
        text-shadow: none;
    }
</style>
@endpush

@section('content')
<div class="card shadow-sm">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
    <h4 class="mb-0">
      <i class="fas fa-user-shield mr-2"></i>
      Background Check
    </h4>

    {{-- add/update by tanmay das 07-07-26: hidden "tab" field keeps the currently open tab active after filtering --}}
    <form method="GET" action="{{ route('admin.background.pending.index') }}" class="form-inline ml-auto">
      <input type="hidden" name="tab" id="bc_filter_tab" value="{{ $activeTab }}">
      <input type="text" name="q" class="form-control mr-2" placeholder="Search tenant, landlord or application #" value="{{ request('q') }}">
      <button class="btn btn-primary btn-sm mr-2">Filter</button>
      <a href="{{ route('admin.background.pending.index') }}" class="btn btn-sm btn-outline-secondary">Clear</a>
    </form>
  </div>

  <div class="card-body p-0">
    <ul class="nav nav-tabs px-3 pt-3" id="bcStatusTab" role="tablist">
      <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'pending' ? 'active' : '' }}" id="bc-pending-tab" data-toggle="tab"
           href="#bcPendingPane" role="tab" aria-controls="bcPendingPane" aria-selected="{{ $activeTab === 'pending' ? 'true' : 'false' }}">
          Pending <span class="badge badge-warning ml-1">{{ $applications->total() }}</span>
        </a>
      </li>
      {{-- add/update by tanmay das 18-07-26 --}}
      <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'checked' ? 'active' : '' }}" id="bc-checked-tab" data-toggle="tab"
           href="#bcCheckedPane" role="tab" aria-controls="bcCheckedPane" aria-selected="{{ $activeTab === 'checked' ? 'true' : 'false' }}">
          Background Check completed <span class="badge badge-success ml-1">{{ $checkedApplications->total() }}</span>
        </a>
      </li>
    </ul>

    <div class="tab-content" id="bcStatusTabContent">

      {{-- Pending tab --}}
      <div class="tab-pane fade {{ $activeTab === 'pending' ? 'show active' : '' }}" id="bcPendingPane" role="tabpanel" aria-labelledby="bc-pending-tab">
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0">
            <thead class="thead-dark">
              <tr>
                <th>#</th>
                <th>Application #</th>
                <th>Tenant</th>
                <th>Landlord</th>
                <th>Payment Status</th>
                <th>Background Check Status</th>
                <th>Submitted</th>
                <th style="width: 120px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($applications as $i => $app)
                @php
                  $payment = $paymentsByApplication->get($app->id);
                @endphp
                <tr data-app-id="{{ $app->id }}">
                  <td>{{ $applications->firstItem() + $i }}</td>
                  <td>{{ $app->application_id }}</td>
                  <td>{{ optional($app->tenant)->name ?? '—' }}</td>
                  <td>{{ optional($app->property?->user)->name ?? '—' }}</td>
                  <td>
                    @if(($payment->status ?? '') === 'succeeded')
                      {{-- add/update by tanmay das 28-07-26: Paid badge now links to the payment invoice --}}
                      <a href="{{ route('admin.payments.invoice.show', $payment) }}" data-toggle="tooltip" data-placement="top" title="View Background Check Payment Invoice">
                        <span class="badge badge-success">Paid</span>
                      </a>
                    @elseif(($payment->status ?? '') === 'failed')
                      <span class="badge badge-danger">Failed</span>
                    @elseif($payment)
                      <span class="badge badge-secondary">{{ ucfirst($payment->status) }}</span>
                    @else
                      <span class="badge badge-light">—</span>
                    @endif
                  </td>
                  <td>
                    <span class="badge badge-warning">{{ ucfirst($app->landlord_background_check_status ?: 'pending') }}</span>
                  </td>
                  <td>{{ optional($app->submitted_at)->format('d M Y') }}</td>
                  <td class="table-actions">
                    <a href="{{ route('admin.background.index', $app) }}" class="btn btn-sm btn-info btn-compact"
                       data-toggle="tooltip" data-placement="top" title="View Background Check Status">
                      <i class="fas fa-eye"></i>
                    </a>
                    <button type="button" class="btn btn-sm btn-success btn-compact"
                            data-toggle="modal" data-target="#markCheckedModal"
                            onclick="setMarkCheckedApplicationId({{ $app->id }})"
                            title="Mark as Checked">
                      <i class="fas fa-check"></i>
                    </button>
                  </td>
                </tr>
              @empty
                <tr><td colspan="8" class="text-center">No pending background checks.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-footer d-flex justify-content-center">
          {{ $applications->links('pagination::bootstrap-4') }}
        </div>
      </div>

      {{-- Checked tab --}}
      <div class="tab-pane fade {{ $activeTab === 'checked' ? 'show active' : '' }}" id="bcCheckedPane" role="tabpanel" aria-labelledby="bc-checked-tab">
        <div class="table-responsive">
          <table class="table table-striped table-hover mb-0">
            <thead class="thead-dark">
              <tr>
                <th>#</th>
                <th>Application #</th>
                <th>Tenant</th>
                <th>Landlord</th>
                <th>Payment Status</th>
                <th>Background Check Status</th>
                <th>Checked On</th>
                <th style="width: 60px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($checkedApplications as $i => $app)
                @php
                  $payment = $paymentsByApplication->get($app->id);
                @endphp
                <tr data-app-id="{{ $app->id }}">
                  <td>{{ $checkedApplications->firstItem() + $i }}</td>
                  <td>{{ $app->application_id }}</td>
                  <td>{{ optional($app->tenant)->name ?? '—' }}</td>
                  <td>{{ optional($app->property?->user)->name ?? '—' }}</td>
                  <td>
                    @if(($payment->status ?? '') === 'succeeded')
                      {{-- add/update by tanmay das 28-07-26: Paid badge now links to the payment invoice --}}
                      <a href="{{ route('admin.payments.invoice.show', $payment) }}" data-toggle="tooltip" data-placement="top" title="View Background Check Payment Invoice">
                        <span class="badge badge-success">Paid</span>
                      </a>
                    @elseif(($payment->status ?? '') === 'failed')
                      <span class="badge badge-danger">Failed</span>
                    @elseif($payment)
                      <span class="badge badge-secondary">{{ ucfirst($payment->status) }}</span>
                    @else
                      <span class="badge badge-light">—</span>
                    @endif
                  </td>
                  <td>
                    <span class="badge badge-success">{{ ucfirst($app->landlord_background_check_status) }}</span>
                  </td>
                  <td>{{ optional($app->updated_at)->format('d M Y') }}</td>
                  <td class="table-actions">
                    {{-- add/update by tanmay das 07-07-26: opens the admin-only "Completed" summary page --}}
                    <a href="{{ route('admin.background.checked', $app) }}" class="btn btn-sm btn-info btn-compact"
                       data-toggle="tooltip" data-placement="top" title="View Background Check Status">
                      <i class="fas fa-eye"></i>
                    </a>
                  </td>
                </tr>
              @empty
                <tr><td colspan="8" class="text-center">No checked background checks yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="card-footer d-flex justify-content-center">
          {{ $checkedApplications->links('pagination::bootstrap-4') }}
        </div>
      </div>

    </div>
  </div>
</div>

{{-- Mark as Checked Modal --}}
<div class="modal fade" id="markCheckedModal" tabindex="-1" role="dialog" aria-labelledby="markCheckedModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content shadow">
      <div class="modal-header bg-success text-white" style="padding: 10px !important;">
        <h5 class="modal-title text-white" id="markCheckedModalLabel">Mark Background Check as Checked</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="font-size: 1.5rem;">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        {{-- add/update by tanmay das 07-07-26 --}}
        <form id="markCheckedForm" enctype="multipart/form-data">
          @csrf
          <input type="hidden" name="application_id" id="mark_checked_application_id" value="">
          <div class="form-group">
            <label for="background_check_note">Background Check Note</label>
            <textarea name="note" id="background_check_note" class="form-control" rows="4"
                      placeholder="Add any notes about this background check (optional)..."></textarea>
          </div>
          {{-- add/update by tanmay das 18-07-26 --}}
          {{-- <div class="form-group">
            <label for="background_check_url">Reference URL</label>
            <input type="url" name="url" id="background_check_url" class="form-control"
                   placeholder="https://... (optional)">
          </div> --}}
          <div class="form-group">
            <label class="d-block">Attach Documents?</label>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="has_documents" id="has_documents_yes" value="1">
              <label class="form-check-label" for="has_documents_yes">Yes</label>
            </div>
            <div class="form-check form-check-inline">
              <input class="form-check-input" type="radio" name="has_documents" id="has_documents_no" value="0" checked>
              <label class="form-check-label" for="has_documents_no">No</label>
            </div>
          </div>
          <div class="form-group" id="background_check_documents_wrap" style="display:none;">
            <label for="background_check_documents">Attach Documents</label>
            <input type="file" name="documents[]" id="background_check_documents" class="form-control-file"
                   accept="image/*,.pdf" multiple>
            <small class="form-text text-muted">Images or PDF only, max 10MB per file (optional).</small>
          </div>
          <div class="d-flex">
            <button type="button" class="btn btn-outline-secondary flex-grow-1 mr-2" data-dismiss="modal">
              Cancel
            </button>
            <button type="submit" class="btn btn-success flex-grow-1">
              <i class="fas fa-check mr-1"></i> Mark as Checked
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
function setMarkCheckedApplicationId(id) {
    $('#mark_checked_application_id').val(id);
}

$(function () {
    $('[data-toggle="tooltip"]').tooltip();

    // add/update by tanmay das 07-07-26: keep the hidden "tab" field in sync so the
    // search filter re-opens whichever tab (Pending/Checked) the admin was on.
    $('#bcStatusTab a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
        const tab = $(e.target).attr('id') === 'bc-checked-tab' ? 'checked' : 'pending';
        $('#bc_filter_tab').val(tab);
    });

    // add/update by tanmay das 07-07-26
    $('#markCheckedForm').on('submit', function (e) {
        e.preventDefault();

        const applicationId = $('#mark_checked_application_id').val();

        // FormData so the file inputs go along; Laravel needs method-spoofing
        // (real verb must be POST) for PHP to populate $_FILES on multipart uploads.
        const formData = new FormData(this);
        formData.append('status', 'checked');
        formData.append('_method', 'PATCH');

        $.ajax({
            url: '{{ url('admin/applications') }}/' + applicationId + '/background-check/status',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (response) {
                $('#markCheckedModal').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Updated!',
                    text: response.message || 'Status updated successfully',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    // add/update by tanmay das 18-07-26: removing the row locally only
                    // fixed the Pending table — the Checked tab and both tab counts
                    // still needed a real reload to reflect the change. Preserve the
                    // active tab (and any search filter) across that reload.
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', $('#bc_filter_tab').val() || 'pending');
                    window.location.href = url.toString();
                });
            },
            error: function (xhr) {
                const message = (xhr.responseJSON && xhr.responseJSON.message) || 'Error updating status';
                Swal.fire({ icon: 'error', title: 'Error!', text: message });
            }
        });
    });

    // add/update by tanmay das 07-07-26
    $('#markCheckedModal').on('hidden.bs.modal', function () {
        $('#markCheckedForm')[0].reset();
        $('#background_check_documents_wrap').hide();
    });

    // add/update by tanmay das 18-07-26: show the file input only when "Yes" is picked
    $('input[name="has_documents"]').on('change', function () {
        $('#background_check_documents_wrap').toggle(this.value === '1');
    });
});
</script>
@endpush
