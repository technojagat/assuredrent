{{-- add/update by tanmay das 29-08-26: extracted from admin/applications/background_pending
     so the same "Mark as Checked" dialog can be opened from the background-check page too.
     Markup, form fields and the PATCH request are unchanged.

     Any page including this gets the modal plus its JS; open it from a button carrying
       data-toggle="modal" data-target="#markCheckedModal"
       onclick="setMarkCheckedApplicationId({{ $application->id }})"
--}}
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

    /* add/update by tanmay das 01-09-26: quick-add suggestion chips under the note field.
       Wraps rather than scrolls, so every suggestion stays reachable on a narrow screen. */
    #markCheckedModal .note-suggestions {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
    }
    #markCheckedModal .note-suggestion {
        border: 1px solid #ced4da;
        background: #f8f9fa;
        color: #495057;
        border-radius: 999px;
        padding: 3px 12px;
        font-size: 12px;
        line-height: 1.5;
        cursor: pointer;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }
    #markCheckedModal .note-suggestion:hover,
    #markCheckedModal .note-suggestion:focus {
        background: #e2f4e8;
        border-color: #28a745;
        color: #1e7e34;
        outline: none;
    }
    /* Visible keyboard focus -- hover colour alone is not enough for tab users. */
    #markCheckedModal .note-suggestion:focus {
        box-shadow: 0 0 0 .2rem rgba(40, 167, 69, .25);
    }
    /* Already in the note: shown as done rather than hidden, so the list never reflows. */
    #markCheckedModal .note-suggestion.is-added {
        background: #28a745;
        border-color: #28a745;
        color: #fff;
    }
</style>
@endpush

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

            {{-- add/update by tanmay das 01-09-26: quick-add suggestions. Clicking one appends
                 it to the note instead of replacing it, so several can be combined and anything
                 already typed is never lost. Listed here rather than in the controller because
                 they are fixed wording with no data behind them. --}}
            @php
                $noteSuggestions = [
                    'No adverse records found',
                    'No legal records found in the CanLII search',
                    'Records found — see attached documents',
                    'Identity verified against the KYC documents',
                    'No landlord–tenant board records found',
                    'Verified and approved for tenancy',
                ];
            @endphp
            <div class="note-suggestions" id="noteSuggestions" role="group" aria-label="Quick-add note suggestions">
              @foreach($noteSuggestions as $suggestion)
                <button type="button" class="note-suggestion" data-text="{{ $suggestion }}"
                        title="Click to add this to the note">
                  <i class="fas fa-plus mr-1" aria-hidden="true"></i>{{ $suggestion }}
                </button>
              @endforeach
            </div>
            <small class="form-text text-muted">Click a suggestion to add it to the note. You can still edit the text afterwards.</small>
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
                   accept=".pdf,.jpg,.jpeg,.png,.gif,.webp" multiple>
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

@push('scripts')
<script>
function setMarkCheckedApplicationId(id) {
    $('#mark_checked_application_id').val(id);
}

$(function () {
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
                    // add/update by tanmay das 29-08-26: #bc_filter_tab only exists on the
                    // pending list; anywhere else this is a plain reload of the same URL.
                    const url = new URL(window.location.href);
                    const $tab = $('#bc_filter_tab');
                    if ($tab.length) {
                        url.searchParams.set('tab', $tab.val() || 'pending');
                    }
                    window.location.href = url.toString();
                });
            },
            error: function (xhr) {
                const message = (xhr.responseJSON && xhr.responseJSON.message) || 'Error updating status';
                Swal.fire({ icon: 'error', title: 'Error!', text: message });
            }
        });
    });

    // add/update by tanmay das 01-09-26: quick-add suggestion chips.
    //
    // A chip APPENDS to the note rather than replacing it, so several can be combined and
    // anything the admin has already typed survives. Clicking a chip whose text is already in
    // the note removes it again, which is what makes the chip's "added" state honest and gives
    // an accidental click an obvious undo.
    var $note = $('#background_check_note');

    // Chips are marked from the note's actual content, never from click history -- the admin
    // can edit or delete the text by hand, and the chips have to follow that.
    function syncSuggestionState() {
        var current = ($note.val() || '').toLowerCase();
        $('#noteSuggestions .note-suggestion').each(function () {
            var text = ($(this).data('text') || '').toString().toLowerCase();
            $(this).toggleClass('is-added', text !== '' && current.indexOf(text) !== -1);
        });
    }

    function joinNote(current, addition) {
        current = (current || '').replace(/\s+$/, '');
        if (current === '') {
            return addition;
        }
        // Keep it reading as prose: start a new sentence unless one just ended.
        return current + (/[.!?,;:]$/.test(current) ? ' ' : '. ') + addition;
    }

    function removeFromNote(current, text) {
        var i = current.toLowerCase().indexOf(text.toLowerCase());
        if (i === -1) {
            return current;
        }
        var out = current.slice(0, i) + current.slice(i + text.length);
        // Tidy up the separator the insert left behind, and any leading one it exposed.
        return out.replace(/\s*\.\s*\./g, '.').replace(/^[\s.]+/, '').replace(/\s+$/, '');
    }

    $('#noteSuggestions').on('click', '.note-suggestion', function () {
        var text = ($(this).data('text') || '').toString();
        if (text === '') { return; }

        var current = $note.val() || '';
        var already = current.toLowerCase().indexOf(text.toLowerCase()) !== -1;

        $note.val(already ? removeFromNote(current, text) : joinNote(current, text));
        syncSuggestionState();

        // Leave the caret at the end so the admin can keep typing straight after.
        $note.focus();
        var el = $note[0];
        el.selectionStart = el.selectionEnd = el.value.length;
    });

    // Typing or deleting by hand has to update the chips too.
    $note.on('input', syncSuggestionState);

    // add/update by tanmay das 07-07-26
    $('#markCheckedModal').on('hidden.bs.modal', function () {
        $('#markCheckedForm')[0].reset();
        $('#background_check_documents_wrap').hide();
        // reset() clears the textarea but not the chips -- they would stay green otherwise.
        syncSuggestionState();
    });

    // add/update by tanmay das 18-07-26: show the file input only when "Yes" is picked
    $('input[name="has_documents"]').on('change', function () {
        $('#background_check_documents_wrap').toggle(this.value === '1');
    });
});
</script>
@endpush
