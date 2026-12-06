{{-- add/update by tanmay das 15-09-26: Screening tab of tenant step 1. Questions come from
     TenantProfile::SCREENING_QUESTIONS; vehicles (question 6) are rows in tenant_vehicles. --}}
@push('styles')
<style>
    .screening-question {
        padding: 14px 0;
        border-bottom: 1px solid #dee2e6;
    }

    .screening-question:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }

    .screening-question-label {
        font-weight: 700;
        color: #495057;
        margin-bottom: 8px;
    }

    /* The per-cell .sr-only labels are position:absolute. Without a positioned scroll box they take their
       containing block from outside it, escape its clipping, and widen the whole page on phones. */
    #vehicle-details .table-responsive {
        position: relative;
    }

    #vehicle-table .vehicle-srl {
        width: 70px;
    }

    #vehicle-table .vehicle-actions {
        width: 56px;
    }
</style>
@endpush

@php $vehicleRowsToRender = array_values(old('vehicles', $vehicleRows) ?: [[]]); @endphp

<div class="form-section" id="screening-section">
    <h5><i class="fas fa-clipboard-check mr-2"></i>Screening Questions</h5>

    @foreach(\App\Models\TenantProfile::SCREENING_QUESTIONS as $field => $question)
        @php $answer = (string) old($field, $profile?->screeningAnswer($field)); @endphp
        <div class="screening-question" role="radiogroup" aria-labelledby="{{ $field }}_label">
            <div class="screening-question-label req" id="{{ $field }}_label">{{ $loop->iteration }}. {{ $question['label'] }}</div>

            @foreach($question['options'] as $value => $optionLabel)
                <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio"
                           class="custom-control-input"
                           id="{{ $field }}_{{ $value }}"
                           name="{{ $field }}"
                           value="{{ $value }}"
                           required
                           @if($field === 'has_vehicle') aria-controls="vehicle-details" @endif
                           @checked($answer === (string) $value)>
                    <label class="custom-control-label" for="{{ $field }}_{{ $value }}">{{ $optionLabel }}</label>
                </div>
            @endforeach

            @if($field === 'has_vehicle')
                <div id="vehicle-details" class="mt-3" @unless($answer === '1') hidden @endunless>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-2" id="vehicle-table">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col" class="vehicle-srl text-center">SRL No.</th>
                                    <th scope="col">Make <span class="text-danger">*</span></th>
                                    <th scope="col">Model <span class="text-danger">*</span></th>
                                    <th scope="col">Year <span class="text-danger">*</span></th>
                                    <th scope="col">License Plate <span class="text-danger">*</span></th>
                                    <th scope="col" class="vehicle-actions"><span class="sr-only">Remove</span></th>
                                </tr>
                            </thead>
                            <tbody id="vehicle-rows">
                                @foreach($vehicleRowsToRender as $index => $vehicle)
                                    @include('tenant.partials.screening-vehicle-row', ['index' => $index, 'vehicle' => $vehicle, 'required' => $answer === '1'])
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <button type="button" class="btn btn-outline-primary btn-sm" id="add-vehicle-btn">
                        <i class="fas fa-plus mr-1"></i> Add another vehicle
                    </button>
                    <small class="form-text text-muted">You can add up to {{ \App\Models\TenantProfile::MAX_VEHICLES }} vehicles.</small>

                    <template id="vehicle-row-template">
                        @include('tenant.partials.screening-vehicle-row', ['index' => '__INDEX__', 'vehicle' => [], 'required' => true])
                    </template>
                </div>
            @endif
        </div>
    @endforeach

    <div class="screening-question">
        <label class="screening-question-label d-block" for="screening_disclosure">
            {{ count(\App\Models\TenantProfile::SCREENING_QUESTIONS) + 1 }}. Is there anything else you'd like to disclose?
        </label>
        <textarea id="screening_disclosure"
                  name="screening_disclosure"
                  class="form-control"
                  rows="3"
                  maxlength="200"
                  placeholder="Optional"
                  aria-describedby="screening_disclosure_help">{{ old('screening_disclosure', $profile->screening_disclosure ?? '') }}</textarea>
        <small id="screening_disclosure_help" class="form-text text-muted">
            Optional, up to 200 characters (<span id="screening_disclosure_count">0</span>/200)
        </small>
    </div>
</div>

@push('scripts')
<script>
// add/update by tanmay das 15-09-26: Screening tab - vehicle rows and the disclosure counter.
document.addEventListener('DOMContentLoaded', function () {
    const maxVehicles = {{ \App\Models\TenantProfile::MAX_VEHICLES }};
    const details     = document.getElementById('vehicle-details');
    const rowsBody    = document.getElementById('vehicle-rows');
    const template    = document.getElementById('vehicle-row-template');
    const addBtn      = document.getElementById('add-vehicle-btn');

    if (details && rowsBody && template && addBtn) {
        const rows = () => rowsBody.querySelectorAll('.vehicle-row');
        const hasVehicle = () => {
            const selected = document.querySelector('input[name="has_vehicle"]:checked');
            return selected !== null && selected.value === '1';
        };

        // Vehicle inputs are required only while "Do you have a vehicle?" is Yes - a hidden required input
        // would silently block the browser's submit.
        const syncVehicles = () => {
            const isYes = hasVehicle();
            details.hidden = !isYes;
            rowsBody.querySelectorAll('[data-vehicle-required]').forEach(input => { input.required = isYes; });
        };

        // Keep SRL No., names and ids sequential after an add/remove, so the server receives vehicles[0..n].
        const renumber = () => {
            const allRows = rows();
            allRows.forEach((row, i) => {
                row.querySelector('.vehicle-srl-no').textContent = i + 1;
                row.querySelectorAll('[name^="vehicles["]').forEach(input => {
                    const label = row.querySelector('label[for="' + input.id + '"]');
                    input.name = input.name.replace(/^vehicles\[[^\]]*\]/, 'vehicles[' + i + ']');
                    input.id   = input.id.replace(/^vehicles_.+_(make|model|year|license_plate)$/, 'vehicles_' + i + '_$1');
                    if (label) label.htmlFor = input.id;
                });
                row.querySelector('.vehicle-remove').hidden = allRows.length === 1;
            });
            addBtn.disabled = allRows.length >= maxVehicles;
        };

        addBtn.addEventListener('click', function () {
            if (rows().length >= maxVehicles) return;
            rowsBody.appendChild(template.content.firstElementChild.cloneNode(true));
            renumber();
            syncVehicles();
            rowsBody.lastElementChild.querySelector('input').focus();
        });

        rowsBody.addEventListener('click', function (e) {
            const removeBtn = e.target.closest('.vehicle-remove');
            if (!removeBtn || rows().length === 1) return;
            removeBtn.closest('.vehicle-row').remove();
            renumber();
            addBtn.focus();
        });

        document.querySelectorAll('input[name="has_vehicle"]').forEach(radio => radio.addEventListener('change', syncVehicles));
        renumber();
        syncVehicles();
    }

    const disclosure      = document.getElementById('screening_disclosure');
    const disclosureCount = document.getElementById('screening_disclosure_count');
    if (disclosure && disclosureCount) {
        const updateDisclosureCount = () => { disclosureCount.textContent = disclosure.value.length; };
        disclosure.addEventListener('input', updateDisclosureCount);
        updateDisclosureCount();
    }
});
</script>
@endpush
