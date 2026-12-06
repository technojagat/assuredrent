{{-- add/update by tanmay das 15-09-26: one vehicle row on the Screening tab. Rendered for each saved vehicle and,
     with $index = '__INDEX__', inside the <template> the "Add another vehicle" button clones from. --}}
<tr class="vehicle-row">
    <td class="vehicle-srl text-center align-middle">
        <span class="vehicle-srl-no">{{ is_numeric($index) ? $index + 1 : '' }}</span>
    </td>
    <td>
        <label class="sr-only" for="vehicles_{{ $index }}_make">Vehicle make</label>
        <input type="text"
               class="form-control form-control-sm"
               id="vehicles_{{ $index }}_make"
               name="vehicles[{{ $index }}][make]"
               value="{{ $vehicle['make'] ?? '' }}"
               maxlength="50"
               placeholder="e.g. Toyota"
               data-vehicle-required
               @if($required) required @endif>
    </td>
    <td>
        <label class="sr-only" for="vehicles_{{ $index }}_model">Vehicle model</label>
        <input type="text"
               class="form-control form-control-sm"
               id="vehicles_{{ $index }}_model"
               name="vehicles[{{ $index }}][model]"
               value="{{ $vehicle['model'] ?? '' }}"
               maxlength="50"
               placeholder="e.g. Corolla"
               data-vehicle-required
               @if($required) required @endif>
    </td>
    <td>
        <label class="sr-only" for="vehicles_{{ $index }}_year">Vehicle year</label>
        <input type="number"
               class="form-control form-control-sm"
               id="vehicles_{{ $index }}_year"
               name="vehicles[{{ $index }}][year]"
               value="{{ $vehicle['year'] ?? '' }}"
               min="1900"
               max="{{ now()->year + 1 }}"
               step="1"
               inputmode="numeric"
               placeholder="{{ now()->year }}"
               data-vehicle-required
               @if($required) required @endif>
    </td>
    <td>
        <label class="sr-only" for="vehicles_{{ $index }}_license_plate">License plate</label>
        <input type="text"
               class="form-control form-control-sm text-uppercase"
               id="vehicles_{{ $index }}_license_plate"
               name="vehicles[{{ $index }}][license_plate]"
               value="{{ $vehicle['license_plate'] ?? '' }}"
               maxlength="15"
               pattern="[A-Za-z0-9 \-]+"
               title="Letters, numbers, spaces and hyphens only"
               placeholder="e.g. ABCD 123"
               data-vehicle-required
               @if($required) required @endif>
    </td>
    <td class="vehicle-actions text-center align-middle">
        <button type="button" class="btn btn-link text-danger p-0 vehicle-remove" aria-label="Remove this vehicle">
            <i class="fas fa-trash-alt" aria-hidden="true"></i>
        </button>
    </td>
</tr>
