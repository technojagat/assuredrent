<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content shadow">
      <div class="modal-header bg-danger text-white" style="padding: 10px !important;">
        <h5 class="modal-title text-white" id="rejectModalLabel">Reject Property</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close" style="font-size: 1.5rem;">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <form id="rejectForm">
          @csrf
          <input type="hidden" name="property_id" id="reject_property_id" value="">
          <div class="form-group">
            <label for="reject_reason">Reason for Rejection <span class="text-danger">*</span></label>
            <textarea name="reason" id="reject_reason" class="form-control" rows="4" required placeholder="Please provide a reason for rejection..."></textarea>
          </div>
          <button type="submit" class="btn btn-danger w-100">Submit Rejection</button>
        </form>
      </div>
    </div>
  </div>
</div>