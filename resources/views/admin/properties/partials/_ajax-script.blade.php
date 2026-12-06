<script>
const baseUrl = "{{ url('/') }}";
const csrfToken = "{{ csrf_token() }}";

$(document).ready(function() {
    console.log('Admin AJAX script loaded');
    
    // ============================================
    // PROPERTY STATUS MANAGEMENT (Approve/Reject/Delete)
    // ============================================
    
    // Change Status (Approve)
    $(document).on('click', '.change-status', function() {
        var button = $(this);
        var propertyId = button.data('id');
        var status = button.data('status');
        
        Swal.fire({
            title: 'Are you sure?',
            text: "Do you want to " + status + " this property?",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: status === 'approved' ? '#28a745' : '#ffc107',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, ' + status + ' it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: baseUrl + '/admin/properties/' + propertyId + '/status',
                    type: 'POST',
                    data: {
                        _token: csrfToken,
                        status: status,
                        _method: 'PATCH'  // Add this line to override the method
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message || 'Status updated successfully',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    },
                    error: function(xhr) {
                        var message = 'Error updating status';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: message
                        });
                    }
                });
            }
        });
    });
    
    // Delete Property
    $(document).on('click', '.delete-property', function() {
        var button = $(this);
        var propertyId = button.data('id');
        
        Swal.fire({
            title: 'Are you sure?',
            text: "You won't be able to revert this!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: baseUrl + '/admin/properties/' + propertyId,
                    type: 'POST',
                    data: {
                        _token: csrfToken,
                        _method: 'DELETE'  // Add this line for delete
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: response.message || 'Property deleted successfully',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            button.closest('tr').fadeOut(500, function() {
                                $(this).remove();
                                if ($('tbody tr').length === 0) {
                                    location.reload();
                                }
                            });
                        });
                    },
                    error: function(xhr) {
                        var message = 'Error deleting property';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            message = xhr.responseJSON.message;
                        }
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: message
                        });
                    }
                });
            }
        });
    });
    
    // ============================================
    // REJECT FORM HANDLING
    // ============================================
    $('#rejectForm').on('submit', function(e) {
        e.preventDefault();
        
        var propertyId = $('#reject_property_id').val();
        var reason = $('#reject_reason').val();
        
        if (!reason.trim()) {
            Swal.fire({
                icon: 'warning',
                title: 'Warning!',
                text: 'Please provide a reason for rejection'
            });
            return;
        }
        
        $.ajax({
            url: baseUrl + '/admin/properties/' + propertyId + '/status',
            type: 'POST',
            data: {
                _token: csrfToken,
                status: 'rejected',
                reason: reason,
                _method: 'PATCH'  // Add this line for reject
            },
            success: function(response) {
                $('#rejectModal').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Rejected!',
                    text: response.message || 'Property rejected successfully',
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    location.reload();
                });
            },
            error: function(xhr) {
                var message = 'Error rejecting property';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: message
                });
            }
        });
    });
    
    // Reset reject form when modal is closed
    $('#rejectModal').on('hidden.bs.modal', function() {
        $('#reject_reason').val('');
    });
    
    // ============================================
    // POSTAL CODE FORMATTING (for any forms)
    // ============================================
    const pin = document.getElementById('property_pin');
    
    if (pin && typeof Inputmask !== 'undefined') {
        Inputmask({
            mask: "A9A 9A9",
            definitions: {
                'A': { validator: "[A-Za-z]", casing: "upper" }
            },
            placeholder: "_",
            clearIncomplete: true
        }).mask(pin);
        
        const caRegex = /^[A-Z]\d[A-Z]\s\d[A-Z]\d$/;
        
        pin.addEventListener('blur', function() {
            const val = (pin.value || "").trim().toUpperCase();
            const ok = caRegex.test(val);
            pin.classList.toggle('is-invalid', !ok);
            pin.classList.toggle('is-valid', ok);
        });
    }
});

// Function to set property ID in reject modal
function setRejectPropertyId(id) {
    $('#reject_property_id').val(id);
}
</script>

<!-- Include SweetAlert2 if not already included -->
@if(!isset($includeSwal) || $includeSwal)
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endif