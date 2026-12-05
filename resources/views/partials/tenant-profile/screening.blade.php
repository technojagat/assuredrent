{{--
    add/update by tanmay das 16-09-26: a tenant's Screening answers (tenant step 1, second tab) and vehicles, shared by
    every page that shows a tenant profile. The page supplies the card / tab around it.

    Expects:
      $profile   the TenantProfile, or null before step 1 is saved
      $vehicles  the tenant's TenantVehicle rows (collection)
--}}
@if($profile)
    <div class="row">
        <div class="col-lg-6 mb-3">
            <h6 class="text-muted mb-2">Screening Questions</h6>
            <div class="table-responsive">
                <table class="table table-kv mb-0">
                    <tbody>
                        @foreach(\App\Models\TenantProfile::SCREENING_QUESTIONS as $field => $question)
                            <tr><th>{{ $question['label'] }}</th>
                                <td>{{ $question['options'][$profile->screeningAnswer($field) ?? ''] ?? '—' }}</td></tr>
                        @endforeach
                        <tr><th>Anything Else to Disclose</th><td>{{ $profile->screening_disclosure ?: '—' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <h6 class="text-muted mb-2">Vehicles</h6>
            @if($profile->has_vehicle && $vehicles->isNotEmpty())
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:70px">Sl. No.</th>
                                <th>Make</th>
                                <th>Model</th>
                                <th>Year</th>
                                <th>License Plate</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($vehicles as $vehicle)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $vehicle->make }}</td>
                                    <td>{{ $vehicle->model }}</td>
                                    <td>{{ $vehicle->year }}</td>
                                    <td>{{ $vehicle->license_plate }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted mb-0">{{ $profile->has_vehicle === false ? 'No vehicle.' : 'No vehicles listed.' }}</p>
            @endif
        </div>
    </div>
@else
    <p class="text-muted mb-0">No screening information provided yet.</p>
@endif
