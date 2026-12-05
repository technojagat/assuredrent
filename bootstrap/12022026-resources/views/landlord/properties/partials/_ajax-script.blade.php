<script>
const baseUrl = "{{ url('/') }}";

// Load provinces
$('#property_country').on('change', function () {
    let countryId = $(this).val();
    $('#property_state').html('<option value="">Loading...</option>');
    $('#property_city').html('<option value="">-- Select City --</option>');

    if (!countryId) {
        $('#property_state').html('<option value="" disabled selected>-- Select Province --</option>');
        return;
    }

    $.get(`${baseUrl}/get-provinces/${countryId}`, function (data) {
        let options = '<option value="" disabled selected>-- Select Province --</option>';
        if (data && data.length > 0) {
            data.forEach(province => {
                // Add data-code attribute for province code lookup
                // Also add data-province-name for fallback matching
                options += `<option value="${province.id}" data-code="${province.code || ''}" data-province-name="${province.name || ''}">${province.name}</option>`;
            });
        } else {
            options += '<option value="">No provinces found</option>';
        }
        $('#property_state').html(options);
    }).fail(function() {
        $('#property_state').html('<option value="" disabled selected>Error loading provinces</option>');
    });
});

// Load cities
$('#property_state').on('change', function () {
    let stateId = $(this).val();
    $('#property_city').html('<option value="">Loading...</option>');

    if (!stateId) {
        $('#property_city').html('<option value="" disabled selected>-- Select City --</option>');
        return;
    }

    $.get(`${baseUrl}/get-cities/${stateId}`, function (data) {
        let options = '<option value="" disabled selected>-- Select City --</option>';
        if (data && data.length > 0) {
            data.forEach(city => {
                options += `<option value="${city.id}">${city.name}</option>`;
            });
        } else {
            options += '<option value="">No cities found</option>';
        }
        $('#property_city').html(options);
    }).fail(function() {
        $('#property_city').html('<option value="" disabled selected>Error loading cities</option>');
    });
});

// Pre-load provinces if Canada is selected on page load
$(document).ready(function() {
    const countrySelect = $('#property_country');
    if (countrySelect.val() === '1') {
        // Don't trigger change immediately, let the address autocomplete handle it
        // Instead, just ensure the province dropdown is populated
        $.get(`${baseUrl}/get-provinces/1`, function (data) {
            let options = '<option value="" disabled selected>-- Select Province --</option>';
            if (data && data.length > 0) {
                data.forEach(province => {
                    options += `<option value="${province.id}" data-code="${province.code || ''}" data-province-name="${province.name || ''}">${province.name}</option>`;
                });
            }
            $('#property_state').html(options);
        });
    }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const pin = document.getElementById('property_pin');
    
    if (pin) {
        // Apply the mask
        Inputmask({
            mask: "A9A 9A9",
            definitions: {
                'A': { validator: "[A-Za-z]", casing: "upper" }
            },
            placeholder: "_",
            clearIncomplete: true
        }).mask(pin);
        
        // Regex for validation
        const caRegex = /^[A-Z]\d[A-Z]\s\d[A-Z]\d$/;
        
        // Validate on blur
        pin.addEventListener('blur', function() {
            const val = (pin.value || "").trim();
            const ok = caRegex.test(val);
            pin.classList.toggle('is-invalid', !ok);
            pin.classList.toggle('is-valid', ok);
        });
    }
});
</script>
